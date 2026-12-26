<?php

declare(strict_types=1);

/**
 * Контроллер управления пользователями, ролями, 2FA и настройкой регистрации
 * Файл: src/Modules/Admin/AdminUsersController.php
 */

namespace App\Modules\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use App\Services\AuditService;
use App\Services\TotpService;

final class AdminUsersController
{
    public function __construct(
        private readonly Auth $auth,
        private readonly Database $db,
        private readonly View $view,
        private readonly TotpService $totp,
        private readonly AuditService $audit,
        private readonly array $config,
        private readonly string $configPath
    ) {}

    public function index(): string
    {
        $this->requireAdmin();

        $users = $this->db->fetchAll(
            'SELECT `id`, `username`, `email`, `role`, `totp_enabled`, `is_active`, `last_login_at`, `created_at`
             FROM {users}
             ORDER BY `id` ASC'
        );

        $currentId = $this->auth->userId();
        $me = null;
        foreach ($users as $u) {
            if ((int)$u['id'] === $currentId) {
                $me = $u;
                break;
            }
        }

        // Если текущий админ ещё не включил 2FA, генерируем/держим в сессии временный секрет для привязки
        $pendingSecret = null;
        $qrUri = null;
        if ($me !== null && (int)$me['totp_enabled'] === 0) {
            if (empty($_SESSION['u38_setup_totp_secret'])) {
                $_SESSION['u38_setup_totp_secret'] = $this->totp->generateSecret();
            }
            $pendingSecret = (string)$_SESSION['u38_setup_totp_secret'];
            $siteName = (string)($this->config['site_name'] ?? 'u38 CMS');
            $qrUri = $this->totp->getProvisioningUri($siteName, (string)$me['username'], $pendingSecret);
        }

        return $this->view->render('admin/users', [
            'title'         => 'Пользователи и безопасность',
            'users'         => $users,
            'me'            => $me,
            'pendingSecret' => $pendingSecret,
            'qrUri'         => $qrUri,
            'allowRegister' => !empty($this->config['allow_registration']),
            'flash'         => $_GET['msg'] ?? null,
            'error'         => $_GET['err'] ?? null,
            'csrf'          => $this->auth->csrfToken(),
        ], 'admin/layout');
    }

    public function store(): never
    {
        $this->requireAdmin();
        $this->checkCsrf();

        $username = trim((string)($_POST['username'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $role = (string)($_POST['role'] ?? 'user');

        if (!in_array($role, ['admin', 'author', 'user'], true)) {
            $role = 'user';
        }

        if (!preg_match('/^[a-zA-Z0-9_-]{3,40}$/', $username) || mb_strlen($password) < 8) {
            $this->redirect('/admin/users?err=' . urlencode('Логин (3–40 лат. символов) и пароль от 8 символов обязательны.'));
        }

        $exists = $this->db->fetchOne('SELECT `id` FROM {users} WHERE `username` = :u', ['u' => $username]);
        if ($exists !== null) {
            $this->redirect('/admin/users?err=' . urlencode('Пользователь с таким логином уже существует.'));
        }

        $this->db->execute(
            'INSERT INTO {users} (`username`, `email`, `password_hash`, `role`, `is_active`)
             VALUES (:u, :e, :h, :r, 1)',
            [
                'u' => $username,
                'e' => mb_substr($email, 0, 150),
                'h' => password_hash($password, PASSWORD_DEFAULT),
                'r' => $role,
            ]
        );

        $this->audit->log($this->auth->userId(), $this->auth->username(), 'user_created', "Создан пользователь {$username} ({$role})");
        $this->redirect('/admin/users?msg=' . urlencode('Пользователь создан.'));
    }

    public function updateRole(): never
    {
        $this->requireAdmin();
        $this->checkCsrf();

        $id = (int)($_POST['id'] ?? 0);
        $role = (string)($_POST['role'] ?? 'user');
        if ($id > 0 && $id !== $this->auth->userId() && in_array($role, ['admin', 'author', 'user'], true)) {
            $this->db->execute('UPDATE {users} SET `role` = :r WHERE `id` = :id', ['r' => $role, 'id' => $id]);
            $this->audit->log($this->auth->userId(), $this->auth->username(), 'user_role_changed', "ID #{$id} -> роль {$role}");
        }

        $this->redirect('/admin/users?msg=' . urlencode('Роль обновлена.'));
    }

    public function toggleActive(): never
    {
        $this->requireAdmin();
        $this->checkCsrf();

        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0 && $id !== $this->auth->userId()) {
            $this->db->execute('UPDATE {users} SET `is_active` = IF(`is_active` = 1, 0, 1) WHERE `id` = :id', ['id' => $id]);
            $this->audit->log($this->auth->userId(), $this->auth->username(), 'user_toggled', "Изменён статус активности пользователя #{$id}");
        }

        $this->redirect('/admin/users');
    }

    public function enable2fa(): never
    {
        $this->requireAdmin();
        $this->checkCsrf();

        $secret = (string)($_SESSION['u38_setup_totp_secret'] ?? '');
        $code = trim((string)($_POST['totp_code'] ?? ''));
        $uid = $this->auth->userId();

        if ($uid === null || $secret === '' || !$this->totp->verifyCode($secret, $code)) {
            $this->redirect('/admin/users?err=' . urlencode('Неверный 6-значный код подтверждения 2FA.'));
        }

        $this->db->execute(
            'UPDATE {users} SET `totp_secret` = :s, `totp_enabled` = 1 WHERE `id` = :id',
            ['s' => $secret, 'id' => $uid]
        );
        unset($_SESSION['u38_setup_totp_secret']);

        $this->audit->log($uid, $this->auth->username(), '2fa_enabled', 'Включена двухфакторная аутентификация');
        $this->redirect('/admin/users?msg=' . urlencode('Двухфакторная аутентификация (2FA) успешно включена!'));
    }

    public function disable2fa(): never
    {
        $this->requireAdmin();
        $this->checkCsrf();

        $targetId = (int)($_POST['id'] ?? 0);
        if ($targetId > 0) {
            $this->db->execute(
                'UPDATE {users} SET `totp_secret` = NULL, `totp_enabled` = 0 WHERE `id` = :id',
                ['id' => $targetId]
            );
            $this->audit->log($this->auth->userId(), $this->auth->username(), '2fa_disabled', "Отключена 2FA для пользователя #{$targetId}");
        }

        $this->redirect('/admin/users?msg=' . urlencode('2FA отключена.'));
    }

    public function toggleRegistration(): never
    {
        $this->requireAdmin();
        $this->checkCsrf();

        $newVal = empty($this->config['allow_registration']);
        $updated = $this->config;
        $updated['allow_registration'] = $newVal;

        $export = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($updated, true) . ";\n";
        file_put_contents($this->configPath, $export, LOCK_EX);

        $stateText = $newVal ? 'включена' : 'отключена';
        $this->audit->log($this->auth->userId(), $this->auth->username(), 'registration_toggled', "Публичная регистрация {$stateText}");
        $this->redirect('/admin/users?msg=' . urlencode("Публичная регистрация {$stateText}."));
    }

    public function delete(): never
    {
        $this->requireAdmin();
        $this->checkCsrf();

        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0 && $id !== $this->auth->userId()) {
            $this->db->execute('DELETE FROM {users} WHERE `id` = :id', ['id' => $id]);
            $this->audit->log($this->auth->userId(), $this->auth->username(), 'user_deleted', "Удалён пользователь #{$id}");
        }

        $this->redirect('/admin/users?msg=' . urlencode('Пользователь удалён.'));
    }

    private function requireAdmin(): void
    {
        if (!$this->auth->check()) {
            $this->redirect('/admin/login');
        }
        if (!$this->auth->isAdmin()) {
            http_response_code(403);
            exit('Доступ разрешён только администраторам.');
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
}

