<?php

declare(strict_types=1);

/**
 * Контроллер управления комментариями и модерации спама в админ-панели.
 * Файл: src/Modules/Admin/AdminCommentController.php
 */

namespace App\Modules\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use App\Services\CommentService;

final class AdminCommentController
{
    private CommentService $comments;

    public function __construct(
        private readonly Auth $auth,
        private readonly Database $db,
        private readonly View $view
    ) {
        $this->comments = new CommentService($this->db);
    }

    public function index(): string
    {
        $this->requireAdmin();

        $status = (string)($_GET['status'] ?? 'all');
        if (!in_array($status, ['all', 'pending', 'approved', 'spam'], true)) {
            $status = 'all';
        }

        $type = (string)($_GET['type'] ?? 'all');
             if (!in_array($type, ['all', 'blog', 'reference', 'photo', 'file', 'page'], true)) {
            $type = 'all';
        }

        $counts = $this->comments->getCountsByStatus($type);
        $totalItems = (int)($counts[$status] ?? 0);
        $perPage = 20;
        $totalPages = max(1, (int)ceil($totalItems / $perPage));

        $page = max(1, (int)($_GET['page'] ?? 1));
        if ($page >= $totalPages + 1) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $items = $this->comments->getAdminList($status, $perPage, $offset, $type);
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        return $this->view->render('admin/comments', [
            'title'      => 'Комментарии',
            'status'     => $status,
            'type'       => $type,
            'items'      => $items,
            'counts'     => $counts,
            'page'       => $page,
            'totalPages' => $totalPages,
            'csrf'       => $this->auth->csrfToken(),
            'flash'      => $flash,
        ], 'admin/layout');
    }
    public function status(): void
    {
        $this->requireAdmin();
        if (!$this->auth->verifyCsrf($_POST['csrf'] ?? null)) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Ошибка безопасности (CSRF).'];
            header('Location: /admin/comments');
            exit;
        }

        $id = (int)($_POST['id'] ?? 0);
        $newStatus = (string)($_POST['status'] ?? '');
        $returnStatus = (string)($_POST['return_status'] ?? 'all');

        if ($id >= 1 && $this->comments->updateStatus($id, $newStatus)) {
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Статус комментария обновлён.'];
        }

        header('Location: /admin/comments?status=' . urlencode($returnStatus));
        exit;
    }

    public function delete(): void
    {
        $this->requireAdmin();
        if (!$this->auth->verifyCsrf($_POST['csrf'] ?? null)) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Ошибка безопасности (CSRF).'];
            header('Location: /admin/comments');
            exit;
        }

        $id = (int)($_POST['id'] ?? 0);
        $returnStatus = (string)($_POST['return_status'] ?? 'all');

        if ($id >= 1 && $this->comments->delete($id)) {
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Комментарий удалён.'];
        }

        header('Location: /admin/comments?status=' . urlencode($returnStatus));
        exit;
    }

    public function bulkDelete(): void
    {
        $this->requireAdmin();
        if (!$this->auth->verifyCsrf($_POST['csrf'] ?? null)) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Ошибка безопасности (CSRF).'];
            header('Location: /admin/comments');
            exit;
        }

        $returnStatus = (string)($_POST['return_status'] ?? 'all');
        $action = (string)($_POST['bulk_action'] ?? '');

        if (!empty($_POST['delete_all_spam']) || $action === 'delete_all_spam') {
            $deletedCount = $this->comments->deleteAllSpam();
            $_SESSION['flash'] = $deletedCount >= 1
                ? ['type' => 'success', 'message' => "Весь спам очищен (удалено записей: {$deletedCount})."]
                : ['type' => 'info', 'message' => 'Спам-комментарии для удаления не найдены.'];

            header('Location: /admin/comments?status=' . urlencode($returnStatus));
            exit;
        }

        $ids = $_POST['ids'] ?? [];
        if (!is_array($ids)) {
            $ids = [];
        }

        if ($action === 'approve') {
            $count = $this->comments->updateStatusMany($ids, 'approved');
            $_SESSION['flash'] = $count >= 1
                ? ['type' => 'success', 'message' => "Одобрено комментариев: {$count}."]
                : ['type' => 'warning', 'message' => 'Не выбрано ни одного комментария.'];
        } elseif ($action === 'spam') {
            $count = $this->comments->updateStatusMany($ids, 'spam');
            $_SESSION['flash'] = $count >= 1
                ? ['type' => 'success', 'message' => "Отправлено в спам: {$count}."]
                : ['type' => 'warning', 'message' => 'Не выбрано ни одного комментария.'];
        } else {
            $count = $this->comments->deleteMany($ids);
            $_SESSION['flash'] = $count >= 1
                ? ['type' => 'success', 'message' => "Удалено комментариев: {$count}."]
                : ['type' => 'warning', 'message' => 'Не выбрано ни одного комментария.'];
        }

        header('Location: /admin/comments?status=' . urlencode($returnStatus));
        exit;
    }

    public function banIp(): void
    {
        $this->requireAdmin();
        if (!$this->auth->verifyCsrf($_POST['csrf'] ?? null)) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Ошибка безопасности (CSRF).'];
            header('Location: /admin/comments');
            exit;
        }

        $id = (int)($_POST['id'] ?? 0);
        $ip = trim((string)($_POST['ip'] ?? ''));
        $returnStatus = (string)($_POST['return_status'] ?? 'all');

        if ($ip === '') {
            $_SESSION['flash'] = ['type' => 'warning', 'message' => 'IP-адрес у этого комментария не определён.'];
            header('Location: /admin/comments?status=' . urlencode($returnStatus));
            exit;
        }

        $configPath = dirname(__DIR__, 3) . '/config/config.php';
        if (is_file($configPath)) {
            $cfg = require $configPath;
            if (is_array($cfg)) {
                $ips = $cfg['antispam']['ips'] ?? [];
                if (!is_array($ips)) {
                    $ips = [];
                }
                if (!in_array($ip, $ips, true)) {
                    $ips[] = $ip;
                }
                $cfg['antispam']['words'] = $cfg['antispam']['words'] ?? [];
                $cfg['antispam']['ips'] = array_values($ips);

                $exported = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($cfg, true) . ";\n";
                file_put_contents($configPath, $exported, LOCK_EX);
            }
        }

        if ($id >= 1) {
            $this->comments->updateStatus($id, 'spam');
        }

        $_SESSION['flash'] = ['type' => 'success', 'message' => "IP {$ip} добавлен в чёрный список, комментарий отправлен в спам."];
        header('Location: /admin/comments?status=' . urlencode($returnStatus));
        exit;
    }

    private function requireAdmin(): void
    {
        if (!$this->auth->check()) {
            header('Location: /admin/login');
            exit;
        }
    }
}
