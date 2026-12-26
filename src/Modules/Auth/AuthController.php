<?php

declare(strict_types=1);

/**
 * Контроллер входа (с 2FA и rate limiting) и публичной регистрации
 * Файл: src/Modules/Auth/AuthController.php
 */

namespace App\Modules\Auth;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use App\Services\AuditService;

final class AuthController
{
    public function __construct(
        private readonly Auth $auth,
        private readonly Database $db,
        private readonly View $view,
        private readonly AuditService $audit,
        private readonly array $config
    ) {}

    public function loginForm(): string
    {
        if ($this->auth->checkUser()) {
            $this->redirectAfterLogin();
        }

        return $this->view->render('admin/login', [
            'title'         => 'Вход на сайт',
            'step2fa'       => $this->auth->hasPending2fa(),
            'error'         => null,
            'csrf'          => $this->auth->csrfToken(),
            'allowRegister' => $this->isRegistrationAllowed(),
        ], null);
    }

    public function login(): string
    {
        if ($this->auth->checkUser()) {
            $this->redirectAfterLogin();
        }

        if (!$this->auth->verifyCsrf($_POST['csrf'] ?? null)) {
            return $this->renderLogin('Ошибка безопасности (CSRF). Обновите страницу.');
        }

        // Второй шаг: проверка кода 2FA
        if ($this->auth->hasPending2fa() && isset($_POST['totp_code'])) {
            $code = trim((string)$_POST['totp_code']);
            if ($this->auth->verify2fa($code)) {
                $this->redirectAfterLogin();
            }
            return $this->renderLogin('Неверный 6-значный код из приложения аутентификации.', true);
        }

        $login = trim((string)($_POST['login'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        $result = $this->auth->attemptStep1($login, $password);

        if ($result === 'ok') {
            $this->redirectAfterLogin();
        }

        if ($result === '2fa_required') {
            return $this->renderLogin(null, true);
        }

        if ($result === 'rate_limited') {
            return $this->renderLogin('Слишком много неудачных попыток входа. Повторите через 15 минут.');
        }

        return $this->renderLogin('Неверный логин или пароль, либо учётная запись отключена.');
    }

    public function cancel2fa(): never
    {
        unset($_SESSION['u38_2fa_pending_user']);
        header('Location: /login');
        exit;
    }

    public function logout(): never
    {
        $wasStaff = $this->auth->check();
        $this->auth->logout();
        header('Location: ' . ($wasStaff ? '/admin/login' : '/'));
        exit;
    }

    public function registerForm(): ?string
    {
        if (!$this->isRegistrationAllowed()) {
            return null;
        }

        return $this->view->render('auth/register', [
            'title'   => 'Регистрация на сайте',
            'error'   => null,
            'success' => false,
            'csrf'    => $this->auth->csrfToken(),
        ]);
    }

    public function register(): ?string
    {
        if (!$this->isRegistrationAllowed()) {
            return null;
        }

        if (!$this->auth->verifyCsrf($_POST['csrf'] ?? null)) {
            return $this->renderRegister('Ошибка безопасности (CSRF). Обновите страницу.');
        }

        $regTime = (int)($_POST['u38_reg_time'] ?? 0);
        if ($regTime <= 0 || (time() - $regTime) < 2) {
            return $this->renderRegister('Слишком быстрая отправка формы. Попробуйте ещё раз.');
        }

        $username = trim((string)($_POST['username'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $passwordConfirm = (string)($_POST['password_confirm'] ?? '');

        if (!preg_match('/^[a-zA-Z0-9_-]{3,40}$/', $username)) {
            return $this->renderRegister('Логин должен содержать от 3 до 40 символов (латиница, цифры, _ или -).');
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->renderRegister('Укажите корректный Email.');
        }

        if (mb_strlen($password) < 8) {
            return $this->renderRegister('Пароль должен быть не короче 8 символов.');
        }

        if ($password !== $passwordConfirm) {
            return $this->renderRegister('Пароли не совпадают.');
        }

        $exists = $this->db->fetchOne('SELECT `id` FROM {users} WHERE `username` = :u LIMIT 1', ['u' => $username]);
        if ($exists !== null) {
            return $this->renderRegister('Пользователь с таким логином уже существует.');
        }

        $this->db->execute(
            'INSERT INTO {users} (`username`, `email`, `password_hash`, `role`, `is_active`)
             VALUES (:u, :e, :h, :r, 1)',
            [
                'u' => $username,
                'e' => mb_substr($email, 0, 150),
                'h' => password_hash($password, PASSWORD_DEFAULT),
                'r' => 'user',
            ]
        );

        $this->audit->log(null, $username, 'user_registered', 'Самостоятельная регистрация (роль: user)');

        return $this->view->render('auth/register', [
            'title'   => 'Регистрация завершена',
            'error'   => null,
            'success' => true,
            'csrf'    => $this->auth->csrfToken(),
        ]);
    }

    private function isRegistrationAllowed(): bool
    {
        return !empty($this->config['allow_registration']);
    }

    private function renderLogin(?string $error, bool $step2fa = false): string
    {
        return $this->view->render('admin/login', [
            'title'         => 'Вход на сайт',
            'step2fa'       => $step2fa,
            'error'         => $error,
            'csrf'          => $this->auth->csrfToken(),
            'allowRegister' => $this->isRegistrationAllowed(),
        ], null);
    }

    private function renderRegister(string $error): string
    {
        return $this->view->render('auth/register', [
            'title'   => 'Регистрация на сайте',
            'error'   => $error,
            'success' => false,
            'csrf'    => $this->auth->csrfToken(),
        ]);
    }

    private function redirectAfterLogin(): never
    {
        if ($this->auth->isAdmin()) {
            header('Location: /admin');
            exit;
        }
        if ($this->auth->isAuthor()) {
            header('Location: /admin/blog');
            exit;
        }
        header('Location: /');
        exit;
    }
}
