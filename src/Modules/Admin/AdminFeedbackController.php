<?php

declare(strict_types=1);

/**
 * Контроллер просмотра и обработки сообщений обратной связи в админке
 * Файл: src/Modules/Admin/AdminFeedbackController.php
 */

namespace App\Modules\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;

final class AdminFeedbackController
{
    public function __construct(
        private readonly Auth $auth,
        private readonly Database $db,
        private readonly View $view
    ) {}

    public function index(): string
    {
        $this->requireAuth();

        $allMessages = $this->db->fetchAll(
            'SELECT * FROM {feedback} ORDER BY `is_read` ASC, `created_at` DESC, `id` DESC'
        );

        $totalCount = count($allMessages);
        $unreadCount = count(array_filter($allMessages, static fn(array $m): bool => empty($m['is_read'])));

        $perPage = 20;
        $totalPages = max(1, (int)ceil($totalCount / $perPage));

        $page = max(1, (int)($_GET['page'] ?? 1));
        if ($page >= $totalPages + 1) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;
        $messages = array_slice($allMessages, $offset, $perPage);

        return $this->view->render('admin/feedback', [
            'title'       => 'Обратная связь',
            'messages'    => $messages,
            'totalCount'  => $totalCount,
            'unreadCount' => $unreadCount,
            'page'        => $page,
            'totalPages'  => $totalPages,
            'csrf'        => $this->auth->csrfToken(),
        ], 'admin/layout');
    }

    public function markRead(): void
    {
        $this->requireAuth();
        $this->checkCsrf();

        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $this->db->execute('UPDATE {feedback} SET `is_read` = 1 WHERE `id` = ?', [$id]);
        }

        header('Location: /admin/feedback');
        exit;
    }

    public function delete(): void
    {
        $this->requireAuth();
        $this->checkCsrf();

        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $this->db->execute('DELETE FROM {feedback} WHERE `id` = ?', [$id]);
        }

        header('Location: /admin/feedback');
        exit;
    }

    private function requireAuth(): void
    {
        if (!$this->auth->check()) {
            header('Location: /admin/login');
            exit;
        }
    }

    private function checkCsrf(): void
    {
        if (!$this->auth->verifyCsrf($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Ошибка безопасности (CSRF).');
        }
    }
}
