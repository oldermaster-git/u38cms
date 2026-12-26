<?php

declare(strict_types=1);

/**
 * Сервис отправки уведомлений администратору на Email (mail / SMTP) и в мессенджер MAX
 * Файл: src/Services/NotificationService.php
 */

namespace App\Services;

final class NotificationService
{
    private string $configPath;

    public function __construct(?string $configPath = null)
    {
        $this->configPath = $configPath ?? dirname(__DIR__, 2) . '/config/config.php';
    }

    public function notifyNewComment(string $author, string $content, string $status, string $pageUrl = ''): void
    {
        $cfg = $this->getSettings();
        if (empty($cfg['on_comment']) || $status === 'spam') {
            return;
        }

        $siteName = $this->getSiteName();
        $statusLabel = $status === 'approved' ? 'Опубликован' : 'Ожидает модерации';
        $subject = "[{$siteName}] Новый комментарий от {$author}";

        $lines = [
            "💬 Новый комментарий на сайте {$siteName}",
            "Автор: {$author}",
            "Статус: {$statusLabel}",
            "Текст: " . mb_substr($content, 0, 500),
        ];
        if ($pageUrl !== '') {
            $lines[] = "Страница: {$pageUrl}";
        }

        $this->dispatchAll($subject, implode("\n", $lines));
    }

    public function notifyNewFeedback(string $name, string $email, string $msgSubject, string $message): void
    {
        $cfg = $this->getSettings();
        if (empty($cfg['on_feedback'])) {
            return;
        }

        $siteName = $this->getSiteName();
        $subject = "[{$siteName}] Новая заявка с сайта от {$name}";

        $lines = [
            "📩 Новая заявка обратной связи ({$siteName})",
            "Имя: {$name}",
            "Email: {$email}",
        ];
        if ($msgSubject !== '') {
            $lines[] = "Тема: {$msgSubject}";
        }
        $lines[] = "Сообщение:\n" . mb_substr($message, 0, 1000);

        $this->dispatchAll($subject, implode("\n", $lines));
    }
    public function sendTest(string $channel): array
    {
        $siteName = $this->getSiteName();
        $subject = "[{$siteName}] Тестовое уведомление";
        $text = "✅ Тестовое уведомление от {$siteName}.\nВремя сервера: " . date('d.m.Y H:i:s');

        if ($channel === 'email') {
            return $this->sendEmail($subject, $text);
        }

        if ($channel === 'max') {
            return $this->sendMax($text);
        }

        return ['ok' => false, 'message' => 'Неизвестный канал уведомлений.'];
    }

    private function dispatchAll(string $subject, string $text): void
    {
        $cfg = $this->getSettings();

        if (!empty($cfg['email_enabled'])) {
            $this->sendEmail($subject, $text);
        }

        if (!empty($cfg['max_enabled'])) {
            $this->sendMax($text);
        }
    }

    private function sendEmail(string $subject, string $text): array
    {
        $cfg = $this->getSettings();
        $to = trim((string)($cfg['email_to'] ?? ''));

        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'message' => 'Не указан корректный Email получателя.'];
        }

        $mode = (string)($cfg['email_mode'] ?? 'mail');
        if ($mode === 'smtp') {
            return $this->sendViaSmtp($to, $subject, $text, $cfg);
        }

        $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
        $from = 'noreply@' . preg_replace('/^www\./i', '', $host);
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $headers = implode("\r\n", [
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            "From: {$from}",
        ]);

        $sent = @mail($to, $encodedSubject, $text, $headers);
        return $sent
            ? ['ok' => true, 'message' => "Тестовое письмо отправлено на {$to} через PHP mail()."]
            : ['ok' => false, 'message' => 'Функция PHP mail() вернула ошибку. Попробуйте настроить SMTP.'];
    }

    private function sendViaSmtp(string $to, string $subject, string $text, array $cfg): array
    {
        $host = trim((string)($cfg['smtp_host'] ?? ''));
        $port = (int)($cfg['smtp_port'] ?? 465);
        $user = trim((string)($cfg['smtp_user'] ?? ''));
        $pass = (string)($cfg['smtp_pass'] ?? '');

        if ($host === '' || $user === '' || $pass === '') {
            return ['ok' => false, 'message' => 'Заполните хост, логин и пароль SMTP.'];
        }

        $prefix = ($port === 465) ? 'ssl://' : 'tcp://';
        $fp = @stream_socket_client($prefix . $host . ':' . $port, $errno, $errstr, 10);
        if (!$fp) {
            return ['ok' => false, 'message' => "Ошибка подключения к SMTP: {$errstr} ({$errno})"];
        }

        stream_set_timeout($fp, 10);
        $read = static fn() => fgets($fp, 515);
        $write = static fn(string $cmd) => fwrite($fp, $cmd . "\r\n");

        $read();
        $write('EHLO ' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        while ($line = $read()) {
            if (substr($line, 3, 1) === ' ') {
                break;
            }
        }

        if ($port === 587) {
            $write('STARTTLS');
            $read();
            stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            $write('EHLO ' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
            while ($line = $read()) {
                if (substr($line, 3, 1) === ' ') {
                    break;
                }
            }
        }

        $write('AUTH LOGIN');
        $read();
        $write(base64_encode($user));
        $read();
        $write(base64_encode($pass));
        $authResp = (string)$read();

        if (!str_starts_with($authResp, '235')) {
            fclose($fp);
            return ['ok' => false, 'message' => 'Ошибка авторизации SMTP: неверный логин или пароль приложения.'];
        }

        $write("MAIL FROM:<{$user}>");
        $read();
        $write("RCPT TO:<{$to}>");
        $read();
        $write('DATA');
        $read();

        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $body = implode("\r\n", [
            "From: <{$user}>",
            "To: <{$to}>",
            "Subject: {$encodedSubject}",
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            '',
            $text,
            '.',
        ]);

        $write($body);
        $dataResp = (string)$read();
        $write('QUIT');
        fclose($fp);

        return str_starts_with($dataResp, '250')
            ? ['ok' => true, 'message' => "Письмо успешно отправлено на {$to} через SMTP."]
            : ['ok' => false, 'message' => 'Сервер SMTP отклонил отправку письма.'];
    }

    private function sendMax(string $text): array
    {
        $cfg = $this->getSettings();
        $token = trim((string)($cfg['max_token'] ?? ''));
        $targetId = trim((string)($cfg['max_chat_id'] ?? ''));

        if ($token === '' || $targetId === '') {
            return ['ok' => false, 'message' => 'Укажите токен бота MAX и ID чата/пользователя.'];
        }

        $paramName = str_starts_with($targetId, '-') ? 'chat_id' : 'user_id';
        if (!empty($cfg['max_target_type']) && in_array($cfg['max_target_type'], ['chat_id', 'user_id'], true)) {
            $paramName = $cfg['max_target_type'];
        }

        $url = 'https://platform-api.max.ru/messages?access_token=' . urlencode($token)
             . '&' . $paramName . '=' . urlencode($targetId);

        $payload = json_encode(['text' => $text], JSON_UNESCAPED_UNICODE);

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $payload,
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 10,
            ]);
            $response = curl_exec($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            if ($response === false) {
                return ['ok' => false, 'message' => "Ошибка соединения с MAX API: {$curlErr}"];
            }

            if ($httpCode >= 200 && $httpCode < 300) {
                return ['ok' => true, 'message' => 'Тестовое сообщение успешно отправлено в MAX!'];
            }

            $decoded = json_decode((string)$response, true);
            $apiMsg = (string)($decoded['message'] ?? $response);
            return ['ok' => false, 'message' => "MAX API вернул ошибку ({$httpCode}): {$apiMsg}"];
        }

        $context = stream_context_create([
            'http' => [
                'method'  => 'POST',
                'header'  => "Content-Type: application/json\r\n",
                'content' => $payload,
                'timeout' => 10,
                'ignore_errors' => true,
            ],
        ]);
        $response = @file_get_contents($url, false, $context);
        return $response !== false
            ? ['ok' => true, 'message' => 'Запрос в MAX API выполнен. Проверьте мессенджер.']
            : ['ok' => false, 'message' => 'Не удалось выполнить запрос к platform-api.max.ru.'];
    }

    private function getSettings(): array
    {
        if (!is_file($this->configPath)) {
            return [];
        }
        $cfg = require $this->configPath;
        return is_array($cfg) && isset($cfg['notifications']) && is_array($cfg['notifications'])
            ? $cfg['notifications']
            : [];
    }

    private function getSiteName(): string
    {
        if (!is_file($this->configPath)) {
            return 'u38 CMS';
        }
        $cfg = require $this->configPath;
        return is_array($cfg) ? (string)($cfg['site_name'] ?? 'u38 CMS') : 'u38 CMS';
    }
}
