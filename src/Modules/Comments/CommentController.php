<?php

declare(strict_types=1);

/**
 * Публичный контроллер обработки отправки комментариев для любых модулей CMS
 * Файл: src/Modules/Comments/CommentController.php
 */

namespace App\Modules\Comments;

use App\Core\Auth;
use App\Services\CommentService;

final class CommentController
{
    private const ALLOWED_TYPES = ['blog', 'reference', 'page', 'photo', 'file', 'ctype', 'news', 'article'];

    public function __construct(
        private readonly Auth $auth,
        private readonly CommentService $comments
    ) {}

    public function store(): never
    {
        $returnUrl = $this->sanitizeReturnUrl((string)($_POST['return_url'] ?? '/'));

        if (!$this->auth->verifyCsrf($_POST['csrf'] ?? null)) {
            $this->redirectWithFlash($returnUrl, false, 'Ошибка безопасности (CSRF). Обновите страницу.');
        }

        $targetType = (string)($_POST['target_type'] ?? 'blog');
        $targetId = (int)($_POST['target_id'] ?? 0);

        if (!in_array($targetType, self::ALLOWED_TYPES, true) || $targetId <= 0) {
            $this->redirectWithFlash($returnUrl, false, 'Некорректный объект для комментария.');
        }

        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        $isLoggedIn = $this->auth->check() || $this->auth->checkUser();
        $authUser = $isLoggedIn ? [
            'name'  => $this->auth->username(),
            'email' => method_exists($this->auth, 'email') ? (string)$this->auth->email() : '',
        ] : null;
        $result = $this->comments->submit($targetType, $targetId, $_POST, $ip, $isLoggedIn, $authUser);

        $this->redirectWithFlash($returnUrl, $result['ok'], $result['message']);
    }

    private function sanitizeReturnUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '' || !str_starts_with($url, '/') || str_starts_with($url, '//')) {
            return '/';
        }
        return strtok($url, '#') ?: '/';
    }

    private function redirectWithFlash(string $url, bool $ok, string $message): never
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['comment_flash'] = ['ok' => $ok, 'message' => $message];
        header('Location: ' . $url . '#comments');
        exit;
    }
}
