<?php

declare(strict_types=1);

namespace App\Modules\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use App\Modules\Pages\PageRepository;

final class AdminPagesController
{
    public function __construct(
        private readonly Auth $auth,
        private readonly PageRepository $pages,
        private readonly View $view,
        private readonly Database $db
    ) {}

    public function loginForm(): string
    {
        if ($this->auth->check()) {
            $this->redirect('/admin');
        }
        return $this->view->render('admin/login', [
            'title' => 'Вход в панель управления',
            'csrf'  => $this->auth->csrfToken(),
            'error' => null,
        ], 'admin/layout');
    }

    public function login(): string
    {
        if (!$this->auth->verifyCsrf($_POST['csrf'] ?? null)) {
            return 'Ошибка безопасности (CSRF). Обновите страницу.';
        }

        $login = trim((string) ($_POST['login'] ?? ''));
        $pass  = (string) ($_POST['password'] ?? '');

        if ($this->auth->attempt($login, $pass)) {
            $this->redirect('/admin');
        }

        return $this->view->render('admin/login', [
            'title' => 'Вход в панель управления',
            'csrf'  => $this->auth->csrfToken(),
            'error' => 'Неверный логин или пароль',
        ], 'admin/layout');
    }

    public function logout(): void
    {
        $this->auth->logout();
        $this->redirect('/admin/login');
    }

    public function dashboard(): string
    {
        $this->requireAuth();

        $homeWidgets = [];
        try {
            $homeWidgets = $this->db->fetchAll('SELECT * FROM {home_widgets} ORDER BY `sort_order` ASC, `id` ASC');
        } catch (\Throwable) {
        }

        $zoneBlocks = [
            'header_top'     => [],
            'before_content' => [],
            'sidebar'        => [],
            'after_content'  => [],
            'footer_top'     => [],
        ];
        try {
            $rows = $this->db->fetchAll('SELECT `id`, `title`, `slug`, `position`, `visibility`, `is_active`, `sort_order` FROM {blocks} ORDER BY `sort_order` ASC, `id` ASC');
            foreach ($rows as $r) {
                $pos = (string)($r['position'] ?? '');
                if (isset($zoneBlocks[$pos])) {
                    $zoneBlocks[$pos][] = $r;
                }
            }
        } catch (\Throwable) {
        }

        return $this->view->render('admin/dashboard', [
            'title'       => 'Главная страница сайта',
            'homePage'    => $this->pages->findBySlug('home'),
            'homeWidgets' => $homeWidgets,
            'zoneBlocks'  => $zoneBlocks,
            'savedHome'   => isset($_GET['home_saved']),
            'csrf'        => $this->auth->csrfToken(),
        ], 'admin/layout');
    }

    public function index(): string
    {
        $this->requireAuth();

        return $this->view->render('admin/pages_list', [
            'title' => 'Статические страницы',
            'pages' => $this->pages->getAll(),
            'csrf'  => $this->auth->csrfToken(),
        ], 'admin/layout');
    }

    public function saveHomeWidgets(): void
    {
        $this->requireAuth();
        $this->checkCsrf();

        $widgets = is_array($_POST['widgets'] ?? null) ? $_POST['widgets'] : [];
        foreach ($widgets as $id => $row) {
            $title = trim((string)($row['title'] ?? ''));
            $limit = max(1, min(50, (int)($row['items_limit'] ?? 5)));
            $order = (int)($row['sort_order'] ?? 0);
            $active = isset($row['is_active']) ? 1 : 0;

            if ($title !== '') {
                $this->db->execute(
                    'UPDATE {home_widgets} SET `title` = ?, `items_limit` = ?, `sort_order` = ?, `is_active` = ? WHERE `id` = ?',
                    [$title, $limit, $order, $active, (int)$id]
                );
            }
        }

        $this->redirect('/admin?home_saved=1');
    }

    public function createForm(): string
    {
        $this->requireAuth();
        return $this->view->render('admin/page_form', [
            'title' => 'Новая страница',
            'page'  => null,
            'csrf'  => $this->auth->csrfToken(),
            'error' => null,
        ], 'admin/layout');
    }

    public function store(): string
    {
        $this->requireAuth();
        $this->checkCsrf();

        $data = $this->extractFormData();
        if ($data['title'] === '') {
            return $this->view->render('admin/page_form', [
                'title' => 'Новая страница',
                'page'  => null,
                'csrf'  => $this->auth->csrfToken(),
                'error' => 'Заполните заголовок страницы',
            ], 'admin/layout');
        }

        $this->pages->create($data);
        $this->redirect('/admin/pages');
    }

    public function editForm(string $id): ?string
    {
        $this->requireAuth();
        $page = $this->pages->findById((int) $id);
        if (!$page) {
            return null;
        }

        return $this->view->render('admin/page_form', [
            'title' => 'Редактирование: ' . $page->title,
            'page'  => $page,
            'csrf'  => $this->auth->csrfToken(),
            'error' => null,
        ], 'admin/layout');
    }

    public function update(string $id): ?string
    {
        $this->requireAuth();
        $this->checkCsrf();

        $page = $this->pages->findById((int) $id);
        if (!$page) {
            return null;
        }

        $data = $this->extractFormData();
        $this->pages->update($page->id, $data);
        $this->redirect($page->slug === 'home' ? '/admin' : '/admin/pages');
    }

    public function delete(string $id): void
    {
        $this->requireAuth();
        $this->checkCsrf();
        $this->pages->delete((int) $id);
        $this->redirect('/admin/pages');
    }

    public function manual(): string
    {
        $this->requireAuth();
        return $this->view->render('admin/manual', [
            'title' => 'Руководство и регламент u38 CMS',
        ], 'admin/layout');
    }

    private function extractFormData(): array
    {
        $title = trim((string) ($_POST['title'] ?? ''));
        $slug  = trim((string) ($_POST['slug'] ?? ''));
        if ($slug === '') {
            $slug = $this->slugify($title);
        }

        return [
            'title'       => $title,
            'slug'        => $slug,
            'description' => trim((string) ($_POST['description'] ?? '')),
            'content'     => (string) ($_POST['content'] ?? ''),
            'in_menu'     => isset($_POST['in_menu']) ? 1 : 0,
            'is_active'   => isset($_POST['is_active']) ? 1 : 0,
            'sort_order'  => (int) ($_POST['sort_order'] ?? 0),
        ];
    }

    private function slugify(string $text): string
    {
        $map = [
            'а'=>'a','б'=>'b','в'=>'v','г'=>'g','д'=>'d','е'=>'e','ё'=>'yo','ж'=>'zh','з'=>'z','и'=>'i','й'=>'y',
            'к'=>'k','л'=>'l','м'=>'m','н'=>'n','о'=>'o','п'=>'p','р'=>'r','с'=>'s','т'=>'t','у'=>'u','ф'=>'f',
            'х'=>'kh','ц'=>'ts','ч'=>'ch','ш'=>'sh','щ'=>'shch','ы'=>'y','э'=>'e','ю'=>'yu','я'=>'ya','ь'=>'','ъ'=>''
        ];
        $text = strtr(mb_strtolower($text), $map);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
        return trim($text, '-') ?: 'page-' . time();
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
            exit('Ошибка безопасности (CSRF). Вернитесь назад и обновите форму.');
        }
    }

    private function redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }
}
