<?php

declare(strict_types=1);

/**
 * Контроллер управления 301/302-редиректами в панели администратора
 * Файл: src/Modules/Admin/AdminRedirectController.php
 */

namespace App\Modules\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;

final class AdminRedirectController
{
    public function __construct(
        private readonly Auth $auth,
        private readonly Database $db,
        private readonly View $view
    ) {}

    public function index(): string
    {
        $this->requireAuth();

        $redirects = $this->db->fetchAll(
            'SELECT * FROM {redirects} ORDER BY `id` DESC'
        );

        return $this->view->render('admin/redirects', [
            'title'     => 'Редиректы 301/302',
            'redirects' => $redirects,
            'error'     => $_GET['error'] ?? null,
            'csrf'      => $this->auth->csrfToken(),
        ], 'admin/layout');
    }

    public function store(): never
    {
        $this->requireAuth();
        if (!$this->auth->verifyCsrf($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Ошибка безопасности (CSRF).');
        }

        $rawSource = trim((string)($_POST['source_path'] ?? ''));
        $targetUrl = trim((string)($_POST['target_url'] ?? ''));
        $code = (int)($_POST['status_code'] ?? 301);
        if (!in_array($code, [301, 302], true)) {
            $code = 301;
        }

        $parsedPath = parse_url($rawSource, PHP_URL_PATH) ?: $rawSource;
        $sourcePath = '/' . trim((string)$parsedPath, '/');

        if ($rawSource === '' || $sourcePath === '/' || $targetUrl === '') {
            header('Location: /admin/redirects?error=' . urlencode('Укажите корректный исходный путь (не корень /) и целевой URL.'));
            exit;
        }

        if (str_starts_with($sourcePath, '/admin')) {
            header('Location: /admin/redirects?error=' . urlencode('Нельзя создавать редиректы для раздела /admin.'));
            exit;
        }

        try {
            $this->db->execute(
                'INSERT INTO {redirects} (`source_path`, `target_url`, `status_code`, `is_active`)
                 VALUES (:src, :target, :code, 1)',
                [
                    'src'    => mb_substr($sourcePath, 0, 255),
                    'target' => mb_substr($targetUrl, 0, 500),
                    'code'   => $code,
                ]
            );
        } catch (\Throwable) {
            header('Location: /admin/redirects?error=' . urlencode('Редирект для этого исходного пути уже существует.'));
            exit;
        }

        header('Location: /admin/redirects');
        exit;
    }

    public function toggle(): never
    {
        $this->requireAuth();
        if (!$this->auth->verifyCsrf($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Ошибка безопасности (CSRF).');
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $this->db->execute(
                'UPDATE {redirects} SET `is_active` = IF(`is_active` = 1, 0, 1) WHERE `id` = :id',
                ['id' => $id]
            );
        }

        header('Location: /admin/redirects');
        exit;
    }

    public function delete(): never
    {
        $this->requireAuth();
        if (!$this->auth->verifyCsrf($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Ошибка безопасности (CSRF).');
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $this->db->execute('DELETE FROM {redirects} WHERE `id` = :id', ['id' => $id]);
        }

        header('Location: /admin/redirects');
        exit;
    }

    private function requireAuth(): void
    {
        if (!$this->auth->check()) {
            header('Location: /admin/login');
            exit;
        }
    }
}
