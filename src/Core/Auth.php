<?php

declare(strict_types=1);

/**
 * u38 CMS — Управление сессиями, ролями (admin/author/user), rate limiting, 2FA и CSRF-защитой
 *
 * @package App\Core
 * @file    src/Core/Auth.php
 */

namespace App\Core;

use App\Services\AuditService;
use App\Services\TotpService;

final class Auth
{
    private const MAX_ATTEMPTS = 5;
    private const LOCKOUT_MINUTES = 15;

    public function __construct(
        private readonly array $config,
        private readonly Database $db,
        private readonly TotpService $totp,
        private readonly AuditService $audit
    ) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start([
                'cookie_httponly' => true,
                'cookie_samesite' => 'Lax',
            ]);
        }
    }

    /**
     * Проверяет доступ в панель управления (только admin и author)
     */
    public function check(): bool
    {
        return !empty($_SESSION['u38_admin_logged'])
            && in_array($this->role(), ['admin', 'author'], true);
    }

    /**
     * Проверяет, авторизован ли любой пользователь сайта (включая обычного user)
     */
    public function checkUser(): bool
    {
        return !empty($_SESSION['u38_user_id']);
    }

    public function isAdmin(): bool
    {
        return $this->check() && ($this->role() === 'admin');
    }

    public function isAuthor(): bool
    {
        return $this->check() && ($this->role() === 'author');
    }

    public function role(): string
    {
        return (string)($_SESSION['u38_user_role'] ?? 'user');
    }

    public function userId(): ?int
    {
        return isset($_SESSION['u38_user_id']) ? (int)$_SESSION['u38_user_id'] : null;
    }

    public function username(): string
    {
        return (string)($_SESSION['u38_username'] ?? 'admin');
    }

    /**
     * Проверяет, не заблокирован ли текущий IP по лимиту неудачных попыток входа
     */
    public function isRateLimited(): bool
    {
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        if ($ip === '') {
            return false;
        }

        $row = $this->db->fetchOne(
            'SELECT COUNT(*) AS cnt FROM {login_attempts}
             WHERE `ip_address` = :ip AND `attempted_at` >= DATE_SUB(NOW(), INTERVAL :mins MINUTE)',
            ['ip' => $ip, 'mins' => self::LOCKOUT_MINUTES]
        );

        return ((int)($row['cnt'] ?? 0)) >= self::MAX_ATTEMPTS;
    }

    /**
     * Первый шаг входа (логин + пароль).
     * Возвращает: 'ok' | '2fa_required' | 'rate_limited' | 'invalid'
     */
    public function attemptStep1(string $login, string $password): string
    {
        if ($this->isRateLimited()) {
            return 'rate_limited';
        }

        $login = trim($login);
        $user = $this->db->fetchOne(
            'SELECT * FROM {users} WHERE `username` = :u LIMIT 1',
            ['u' => $login]
        );

        // Резервный вход по config.php с автоматическим переносом суперадмина в u38_users
        if ($user === null) {
            $cfgAdmin = $this->config['admin'] ?? [];
            if ($login === ($cfgAdmin['login'] ?? '') && password_verify($password, $cfgAdmin['password_hash'] ?? '')) {
                $this->db->execute(
                    'INSERT IGNORE INTO {users} (`username`, `password_hash`, `role`, `is_active`)
                     VALUES (:u, :h, :r, 1)',
                    [
                        'u' => $login,
                        'h' => (string)$cfgAdmin['password_hash'],
                        'r' => 'admin',
                    ]
                );
                $user = $this->db->fetchOne('SELECT * FROM {users} WHERE `username` = :u LIMIT 1', ['u' => $login]);
            }
        }

        if ($user === null || (int)$user['is_active'] !== 1 || !password_verify($password, (string)$user['password_hash'])) {
            $this->recordFailedAttempt($login);
            $this->audit->log(null, $login !== '' ? $login : 'guest', 'login_failed', 'Неверный логин или пароль');
            return 'invalid';
        }

        $this->clearAttempts();

        if ((int)$user['totp_enabled'] === 1 && !empty($user['totp_secret'])) {
            $_SESSION['u38_2fa_pending_user'] = [
                'id'       => (int)$user['id'],
                'username' => (string)$user['username'],
                'role'     => (string)$user['role'],
                'secret'   => (string)$user['totp_secret'],
            ];
            return '2fa_required';
        }

        $this->completeLogin((int)$user['id'], (string)$user['username'], (string)$user['role']);
        return 'ok';
    }

    /**
     * Второй шаг входа: проверка 6-значного кода 2FA (TOTP)
     */
    public function verify2fa(string $code): bool
    {
        $pending = $_SESSION['u38_2fa_pending_user'] ?? null;
        if (!is_array($pending)) {
            return false;
        }

        if (!$this->totp->verifyCode((string)$pending['secret'], $code)) {
            $this->audit->log((int)$pending['id'], (string)$pending['username'], '2fa_failed', 'Неверный код 2FA');
            return false;
        }

        unset($_SESSION['u38_2fa_pending_user']);
        $this->completeLogin((int)$pending['id'], (string)$pending['username'], (string)$pending['role']);
        return true;
    }

    public function hasPending2fa(): bool
    {
        return !empty($_SESSION['u38_2fa_pending_user']);
    }

    /**
     * Обратная совместимость со старым методом attempt()
     */
    public function attempt(string $login, string $password): bool
    {
        return $this->attemptStep1($login, $password) === 'ok';
    }

    private function completeLogin(int $userId, string $username, string $role): void
    {
        session_regenerate_id(true);
        $_SESSION['u38_admin_logged'] = in_array($role, ['admin', 'author'], true);
        $_SESSION['u38_user_id'] = $userId;
        $_SESSION['u38_username'] = $username;
        $_SESSION['u38_user_role'] = $role;

        $this->db->execute('UPDATE {users} SET `last_login_at` = NOW() WHERE `id` = :id', ['id' => $userId]);
        $this->audit->log($userId, $username, 'login_success', 'Успешный вход (' . $role . ')');
    }

    private function recordFailedAttempt(string $username): void
    {
        $ip = mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
        $this->db->execute(
            'INSERT INTO {login_attempts} (`ip_address`, `username`) VALUES (:ip, :u)',
            ['ip' => $ip, 'u' => mb_substr($username, 0, 60)]
        );
    }

    private function clearAttempts(): void
    {
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        if ($ip !== '') {
            $this->db->execute('DELETE FROM {login_attempts} WHERE `ip_address` = :ip', ['ip' => $ip]);
        }
    }

    public function logout(): void
    {
        if ($this->checkUser()) {
            $this->audit->log($this->userId(), $this->username(), 'logout', 'Выход из системы');
        }
        $_SESSION = [];
        session_destroy();
    }

    public function csrfToken(): string
    {
        if (empty($_SESSION['u38_csrf'])) {
            $_SESSION['u38_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['u38_csrf'];
    }

    public function verifyCsrf(?string $token): bool
    {
        return is_string($token) && isset($_SESSION['u38_csrf']) && hash_equals($_SESSION['u38_csrf'], $token);
    }
}
