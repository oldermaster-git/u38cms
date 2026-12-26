<?php

declare(strict_types=1);

/**
 * Контроллер публичной формы обратной связи с антиспам-проверками
 * Файл: src/Modules/Feedback/FeedbackController.php
 */

namespace App\Modules\Feedback;

use App\Core\Auth;
use App\Core\Database;
use App\Core\EventDispatcher;
use App\Core\View;
use App\Services\NotificationService;
use stdClass;

final class FeedbackController
{
    public function __construct(
        private readonly Database $db,
        private readonly View $view,
        private readonly Auth $auth,
        private readonly EventDispatcher $events
    ) {}

    public function form(): string
    {
        return $this->view->render('feedback/form', [
            'title'       => 'Обратная связь',
            'description' => 'Отправить сообщение администрации сайта',
            'csrf'        => $this->auth->csrfToken(),
            'formStarted' => time(),
            'old'         => ['name' => '', 'email' => '', 'subject' => '', 'message' => ''],
            'error'       => null,
            'sent'        => isset($_GET['sent']),
        ]);
    }

    public function send(): string
    {
        if (!$this->auth->verifyCsrf($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Ошибка проверки CSRF-токена.');
        }

        // 1. Ловушка honeypot (скрытое поле, которое заполняют только боты)
        if (trim((string)($_POST['u38_hp_feedback'] ?? '')) !== '') {
            header('Location: /feedback?sent=1');
            exit;
        }

        $old = [
            'name'    => trim((string)($_POST['name'] ?? '')),
            'email'   => trim((string)($_POST['email'] ?? '')),
            'subject' => trim((string)($_POST['subject'] ?? '')),
            'message' => trim((string)($_POST['message'] ?? '')),
        ];

        // 2. Проверка скорости заполнения (защита от мгновенной отправки скриптом)
        $started = (int)($_POST['form_ts'] ?? 0);
        if ($started > 0 && (time() - $started) < 3) {
            return $this->renderError('Слишком быстрая отправка формы. Попробуйте ещё раз.', $old);
        }

        // 3. Валидация полей
        if (mb_strlen($old['name']) < 2) {
            return $this->renderError('Укажите ваше имя (минимум 2 символа).', $old);
        }
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
            return $this->renderError('Укажите корректный адрес электронной почты.', $old);
        }
        if (mb_strlen($old['message']) < 10) {
            return $this->renderError('Текст сообщения должен содержать минимум 10 символов.', $old);
        }

        $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);

        $this->db->execute(
            'INSERT INTO {feedback} (`name`, `email`, `subject`, `message`, `ip`) VALUES (?, ?, ?, ?, ?)',
            [$old['name'], $old['email'], $old['subject'], $old['message'], $ip]
        );

        $event = new stdClass();
        $event->data = $old + ['ip' => $ip];
        $this->events->dispatch('feedback.created', $event);

        (new NotificationService())->notifyNewFeedback(
            $old['name'],
            $old['email'],
            $old['subject'],
            $old['message']
        );

        header('Location: /feedback?sent=1');
        exit;
    }

    /**
     * @param array{name: string, email: string, subject: string, message: string} $old
     */
    private function renderError(string $message, array $old): string
    {
        return $this->view->render('feedback/form', [
            'title'       => 'Обратная связь',
            'description' => 'Отправить сообщение администрации сайта',
            'csrf'        => $this->auth->csrfToken(),
            'formStarted' => time() - 5,
            'old'         => $old,
            'error'       => $message,
            'sent'        => false,
        ]);
    }
}
