<?php

declare(strict_types=1);

/**
 * Контроллер просмотра и очистки журнала аудита безопасности
 * Путь: src/Modules/Admin/AdminAuditController.php
 */

namespace App\Modules\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;

final class AdminAuditController
{
    public function __construct(
        private readonly Auth $auth,
        private readonly Database $db,
        private readonly View $view
    ) {}

    public function index(): string
    {
        if (!$this->auth->check()) {
            header('Location: /admin/login');
            exit;
        }

        $logs = [];
        try {
            $logs = $this->db->fetchAll(
                'SELECT * FROM {audit_log} ORDER BY `created_at` DESC, `id` DESC LIMIT 200'
            );
        } catch (\Throwable) {
        }

        return $this->view->render('admin/audit', [
            'title'   => 'Журнал аудита',
            'logs'    => $logs,
            'cleared' => isset($_GET['cleared']),
            'csrf'    => $this->auth->csrfToken(),
        ], 'admin/layout');
    }

    public function clear(): void
    {
        if (!$this->auth->check()) {
            header('Location: /admin/login');
            exit;
        }

        if (!$this->auth->verifyCsrf($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Ошибка безопасности (CSRF).');
        }

        try {
            $this->db->execute('DELETE FROM {audit_log}');
        } catch (\Throwable) {
        }

        header('Location: /admin/audit?cleared=1');
        exit;
    }
}
