<?php
declare(strict_types=1);

namespace App\Modules\Blog;

use App\Core\Auth;
use App\Core\EventDispatcher;
use App\Core\View;
use App\Modules\Pages\PageRepository;
use App\Services\CommentService;
use App\Services\SchemaService;
use stdClass;

final class BlogController
{
    public function __construct(
        private readonly BlogRepository $blog,
        private readonly PageRepository $pages,
        private readonly View $view,
        private readonly EventDispatcher $events,
        private readonly Auth $auth,
        private readonly CommentService $comments,
        private readonly SchemaService $schema
    ) {}

    public function index(): string
    {
        $rawDate = trim((string)($_GET['date'] ?? ''));
        $filterDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate) ? $rawDate : null;

        $years = $this->blog->getAvailableYears(); $reqYear = isset($_GET['year']) ? (int)$_GET['year'] : 0; $curYear = ($filterDate === null && !empty($years))
            ? (in_array($reqYear, $years, true) ? $reqYear : $years[0])
            : null;

        $pageTitle = 'Новости и статьи';
        $pageDesc  = 'Новости, объявления и полезные материалы сайта';
        
        

        if ($filterDate !== null) {
            $fmt = date('d.m.Y', strtotime($filterDate));
            $pageTitle = 'Публикации за ' . $fmt;
            $pageDesc  = 'Архив новостей сайта за ' . $fmt;
        } elseif ($curYear !== null) {
            $pageTitle = 'Новости за ' . $curYear . ' год';
            $pageDesc  = 'Архив новостей сайта за ' . $curYear . ' год';
        }

        $this->schema->setBreadcrumbs([['name' => 'Новости', 'url' => '/blog']]);
        $this->schema->addWebPage($pageTitle, $pageDesc, 'CollectionPage', '/blog');

        return $this->view->render('blog/list', [
            'title'           => $pageTitle,
            'description'     => $pageDesc,
            'categories'      => $this->blog->getAllCategories(),
            'currentCategory' => null,
            'years'           => $years,
            'currentYear'     => $curYear,
                                    'posts'           => $this->blog->getPublishedPosts(null, $filterDate, $curYear),
            'menu'            => $this->pages->getMenuPages(),
        ]);
    }

    public function category(string $category): ?string
    {
        $cat = $this->blog->findCategoryBySlug($category);
        if (!$cat) {
            return $this->show('*', $category);
        }
        $catUrl = '/blog/' . $cat->slug;
        $this->schema->setBreadcrumbs([['name' => 'Новости', 'url' => '/blog'], ['name' => $cat->title, 'url' => $catUrl]]);
        $this->schema->addWebPage($cat->title, $cat->description, 'CollectionPage', $catUrl);

        return $this->view->render('blog/list', [
            'title' => $cat->title, 'description' => $cat->description,
            'categories' => $this->blog->getAllCategories(), 'currentCategory' => $cat,
            'years' => [], 'currentYear' => null,             'posts' => $this->blog->getPublishedPosts($cat->id), 'menu' => $this->pages->getMenuPages(),
        ]);
    }

    public function show(string $category, string $slug): ?string
    {
        $post = $this->blog->findPublishedPost($category, $slug);
        if (!$post) {
            return null;
        }
        $this->blog->incrementViews($post->id);
        $commentsTree = $this->comments->getApprovedTree('blog', $post->id);

        $postUrl = '/blog/' . $post->slug;
        $crumbs = [['name' => 'Новости', 'url' => '/blog']];
        if ($post->categorySlug !== '') {
            $crumbs[] = ['name' => (string)$post->categoryTitle, 'url' => '/blog/' . $post->categorySlug];
        }
        $crumbs[] = ['name' => (string)$post->title, 'url' => $postUrl];
        $this->schema->setBreadcrumbs($crumbs);
        $this->schema->addWebPage((string)$post->title, (string)$post->description, 'WebPage', $postUrl);
        $this->schema->addBlogPosting(
            ['slug' => $post->slug, 'title' => $post->title, 'description' => $post->description, 'excerpt' => $post->excerpt ?? '', 'content' => $post->content ?? '', 'cover' => $post->cover ?? '', 'published_at' => $post->publishedAt ?? 'now', 'updated_at' => $post->updatedAt ?? ($post->publishedAt ?? 'now')],
            ['slug' => $post->categorySlug, 'title' => $post->categoryTitle],
            !empty($post->authorName) ? ['display_name' => $post->authorName] : null,
            [],
            $this->countComments($commentsTree)
        );

        $event = new stdClass();
        $event->post = $post;
        $event->extraHtml = '';
        $this->events->dispatch('blog.post_before_render', $event);
        $commentFlash = $_SESSION['comment_flash'] ?? null;
        unset($_SESSION['comment_flash']);

        return $this->view->render('blog/show', [
            'title' => $post->title, 'description' => $post->description, 'post' => $post,
            'menu' => $this->pages->getMenuPages(), 'extraHtml' => $event->extraHtml,
            'commentsTree' => $commentsTree, 'commentFlash' => $commentFlash, 'csrf' => $this->auth->csrfToken(),
        ]);
    }

    private function countComments(array $tree): int
    {
        $total = 0;
        foreach ($tree as $node) {
            $total++;
            if (!empty($node['children']) && is_array($node['children'])) {
                $total += $this->countComments($node['children']);
            }
        }
        return $total;
    }
}
