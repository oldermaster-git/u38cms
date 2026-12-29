<?php

declare(strict_types=1);

/**
 * Контроллер управления статьями, категориями и тегами блога в админке
 * Файл: src/Modules/Admin/AdminBlogController.php
 */

namespace App\Modules\Admin;

use App\Core\Auth;
use App\Core\View;
use App\Modules\Blog\BlogRepository;
final class AdminBlogController
{
    public function __construct(
        private readonly Auth $auth,
        private readonly BlogRepository $blog,
        private readonly View $view
    ) {}

    public function posts(): string
    {
        $this->requireAuth();

        $allPosts = $this->blog->getAllPostsAdmin();
        $totalItems = count($allPosts);
        $perPage = 20;
        $totalPages = max(1, (int)ceil($totalItems / $perPage));

        $page = max(1, (int)($_GET['page'] ?? 1));
        if ($page >= $totalPages + 1) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;
        $posts = array_slice($allPosts, $offset, $perPage);

        return $this->view->render('admin/blog_posts', [
            'title'      => 'Статьи блога',
            'posts'      => $posts,
            'page'       => $page,
            'totalPages' => $totalPages,
            'csrf'       => $this->auth->csrfToken(),
        ], 'admin/layout');
    }

    public function createPostForm(): string
    {
        $this->requireAuth();
        return $this->view->render('admin/blog_post_form', [
            'title'      => 'Новая статья',
            'post'       => null,
            'categories' => $this->ensureDefaultCategory(),
            'csrf'       => $this->auth->csrfToken(),
            'error'      => null,
        ], 'admin/layout');
    }

    public function storePost(): string
    {
        $this->requireAuth();
        $this->checkCsrf();

        $data = $this->extractPostData();
        if ($data['title'] === '') {
            return $this->view->render('admin/blog_post_form', [
                'title'      => 'Новая статья',
                'post'       => null,
                'categories' => $this->ensureDefaultCategory(),
                'csrf'       => $this->auth->csrfToken(),
                'error'      => 'Укажите заголовок статьи',
            ], 'admin/layout');
        }

        $postId = $this->blog->createPost($data);

        $this->redirect('/admin/blog');
    }

    public function editPostForm(string $id): ?string
    {
        $this->requireAuth();
        $post = $this->blog->findPostById((int) $id);
        if (!$post) {
            return null;
        }

        return $this->view->render('admin/blog_post_form', [
            'title'      => 'Редактирование статьи',
            'post'       => $post,
            'categories' => $this->ensureDefaultCategory(),
            'csrf'       => $this->auth->csrfToken(),
            'error'      => null,
        ], 'admin/layout');
    }

    public function updatePost(string $id): ?string
    {
        $this->requireAuth();
        $this->checkCsrf();

        $post = $this->blog->findPostById((int) $id);
        if (!$post) {
            return null;
        }

        $this->blog->updatePost($post->id, $this->extractPostData());
        $this->redirect('/admin/blog');
    }

    public function deletePost(string $id): void
    {
        $this->requireAuth();
        $this->checkCsrf();
        $this->blog->deletePost((int) $id);
        $this->redirect('/admin/blog');
    }

    public function categories(): string
    {
        $this->requireAuth();
        return $this->view->render('admin/blog_categories', [
            'title'      => 'Категории блога',
            'categories' => $this->ensureDefaultCategory(),
            'editCat'    => null,
            'csrf'       => $this->auth->csrfToken(),
        ], 'admin/layout');
    }

    public function editCategoryForm(string $id): ?string
    {
        $this->requireAuth();
        $editCat = $this->blog->findCategoryById((int) $id);
        if (!$editCat) {
            return null;
        }

        return $this->view->render('admin/blog_categories', [
            'title'      => 'Редактирование категории',
            'categories' => $this->ensureDefaultCategory(),
            'editCat'    => $editCat,
            'csrf'       => $this->auth->csrfToken(),
        ], 'admin/layout');
    }

    public function saveCategory(): void
    {
        $this->requireAuth();
        $this->checkCsrf();

        $id    = (int) ($_POST['id'] ?? 0);
        $title = mb_substr(trim((string) ($_POST['title'] ?? '')), 0, 250);
        $rawSlug = trim((string) ($_POST['slug'] ?? ''));
        $slug  = $this->slugify($rawSlug !== '' ? $rawSlug : $title);

        if ($title !== '') {
            $data = [
                'title'       => $title,
                'slug'        => $slug,
                'description' => mb_substr(trim((string) ($_POST['description'] ?? '')), 0, 250),
                'sort_order'  => (int) ($_POST['sort_order'] ?? 0),
            ];
            if ($id > 0) {
                $this->blog->updateCategory($id, $data);
            } else {
                $this->blog->createCategory($data);
            }
        }

        $this->redirect('/admin/blog/categories');
    }

    public function deleteCategory(string $id): void
    {
        $this->requireAuth();
        $this->checkCsrf();
        $this->blog->deleteCategory((int) $id);
        $this->redirect('/admin/blog/categories');
    }

    private function ensureDefaultCategory(): array
    {
        $cats = $this->blog->getAllCategories();
        if (empty($cats)) {
            $this->blog->createCategory([
                'title'       => 'Общее',
                'slug'        => 'general',
                'description' => 'Общие публикации',
                'sort_order'  => 10,
            ]);
            $cats = $this->blog->getAllCategories();
        }
        return $cats;
    }

    private function extractPostData(): array
    {
        $title   = mb_substr(trim((string) ($_POST['title'] ?? '')), 0, 250);
        $rawSlug = trim((string) ($_POST['slug'] ?? ''));
        $slug    = $this->slugify($rawSlug !== '' ? $rawSlug : $title);

        $pubRaw = trim((string) ($_POST['published_at'] ?? ''));
        $pubAt  = $pubRaw !== '' ? str_replace('T', ' ', $pubRaw) . ':00' : date('Y-m-d H:i:s');

        return [
            'category_id'  => ((int) ($_POST['category_id'] ?? 0)) ?: ($this->ensureDefaultCategory()[0]->id ?? 0),
            'title'        => $title,
            'slug'         => $slug,
            'description'  => mb_substr(trim((string) ($_POST['description'] ?? '')), 0, 250),
            'excerpt'      => (string) ($_POST['excerpt'] ?? ''),
            'content'      => (string) ($_POST['content'] ?? ''),
            'cover'        => mb_substr(trim((string) ($_POST['cover'] ?? '')), 0, 250),
            'is_active'    => isset($_POST['is_active']) ? 1 : 0,
            'published_at' => substr($pubAt, 0, 19),
        ];
    }

    private function slugify(string $text, int $maxLength = 70): string
    {
        $map = [
            'а'=>'a','б'=>'b','в'=>'v','г'=>'g','д'=>'d','е'=>'e','ё'=>'yo','ж'=>'zh','з'=>'z','и'=>'i','й'=>'y',
            'к'=>'k','л'=>'l','м'=>'m','н'=>'n','о'=>'o','п'=>'p','р'=>'r','с'=>'s','т'=>'t','у'=>'u','ф'=>'f',
            'х'=>'kh','ц'=>'ts','ч'=>'ch','ш'=>'sh','щ'=>'shch','ы'=>'y','э'=>'e','ю'=>'yu','я'=>'ya','ь'=>'','ъ'=>''
        ];
        $text = strtr(mb_strtolower($text), $map);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
        $text = trim($text, '-');

        if (strlen($text) > $maxLength) {
            $cut = substr($text, 0, $maxLength);
            $lastDash = strrpos($cut, '-');
            if ($lastDash !== false && $lastDash > 15) {
                $cut = substr($cut, 0, $lastDash);
            }
            $text = trim($cut, '-');
        }

        return $text !== '' ? $text : 'post-' . time();
    }

    private function requireAuth(): void
    {
        if (!$this->auth->check()) {
            $this->redirect('/admin/login');
        }
    }

    private function checkCsrf(): void
    {
        if (!$this->auth->verifyCsrf($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Ошибка безопасности (CSRF).');
        }
    }

    private function redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }

    public function chairmen(): string
    {
        $this->requireAuth();
        $file = dirname(__DIR__, 3) . '/storage/chairmen.json';
        $items = is_file($file) ? (json_decode((string)file_get_contents($file), true) ?: []) : [];
        return $this->view->render('admin/blog_chairmen', [
            'title' => 'Периоды правления председателей',
            'items' => $items,
            'saved' => isset($_GET['saved']),
            'csrf'  => $this->auth->csrfToken(),
        ], 'admin/layout');
    }

    public function saveChairmen(): void
    {
        $this->requireAuth();
        $this->checkCsrf();
        $names = $_POST['name'] ?? [];
        $froms = $_POST['from'] ?? [];
        $tos   = $_POST['to'] ?? [];
        $res = [];
        $used = [];
        foreach ($names as $i => $raw) {
            $name = trim((string)$raw);
            $from = trim((string)($froms[$i] ?? ''));
            $to   = trim((string)($tos[$i] ?? ''));
            if ($name === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) continue;
            if ($to !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) $to = '';
            $base = $this->slugify($name, 40);
            $slug = $base;
            $n = 2;
            while (isset($used[$slug])) $slug = $base . '-' . $n++;
            $used[$slug] = true;
            $res[] = ['slug' => $slug, 'name' => $name, 'from' => $from, 'to' => $to];
        }
        $dir = dirname(__DIR__, 3) . '/storage';
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        file_put_contents($dir . '/chairmen.json', json_encode($res, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        $this->redirect('/admin/blog/chairmen?saved=1');
    }
}
