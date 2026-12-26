<?php

declare(strict_types=1);

/**
 * Регистрация пользовательских и системных хуков на базе EventDispatcher
 * Файл: config/events.php
 */

use App\Core\Container;
use App\Core\EventDispatcher;
use App\Modules\Blocks\BlockService;

return static function (Container $container, array $config): void {
    /** @var EventDispatcher $events */
    $events = $container->get(EventDispatcher::class);

    // 1. Логирование и email-уведомление при отправке формы обратной связи
    $events->on('feedback.created', static function (object $event) use ($config): void {
        $data = $event->data ?? [];
        $logDir = ROOT_DIR . '/storage/logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }

        $line = sprintf(
            "[%s] feedback.created | %s <%s> | IP: %s | Тема: %s\n",
            date('Y-m-d H:i:s'),
            $data['name'] ?? '-',
            $data['email'] ?? '-',
            $data['ip'] ?? '-',
            $data['subject'] ?? '(без темы)'
        );
        file_put_contents($logDir . '/events.log', $line, FILE_APPEND | LOCK_EX);

        $adminEmail = trim((string)($config['admin_email'] ?? ''));
        if ($adminEmail !== '' && filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            $siteName = (string)($config['site_name'] ?? 'u38 CMS');
            $subject = '=?UTF-8?B?' . base64_encode("[{$siteName}] Новая заявка: " . ($data['subject'] ?: 'Обратная связь')) . '?=';
            $body = "Имя: " . ($data['name'] ?? '') . "\n"
                  . "Email: " . ($data['email'] ?? '') . "\n"
                  . "IP: " . ($data['ip'] ?? '') . "\n\n"
                  . "Сообщение:\n" . ($data['message'] ?? '');
            $headers = "Content-Type: text/plain; charset=UTF-8\r\n"
                     . "Reply-To: " . ($data['email'] ?? $adminEmail) . "\r\n";

            @mail($adminEmail, $subject, $body, $headers);
        }
    });

    // 2. Автоподстановка блока 'post_footer' (если создан и активен) в конце статей блога
    $events->on('blog.post_before_render', static function (object $event) use ($container): void {
        /** @var BlockService $blocks */
        $blocks = $container->get(BlockService::class);
        $extra = $blocks->render('post_footer');
        if ($extra !== '') {
            $event->extraHtml = ($event->extraHtml ?? '') . $extra;
        }
    });
};
