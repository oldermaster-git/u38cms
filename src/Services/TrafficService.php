<?php

declare(strict_types=1);

/**
 * Сервис обработки 301/302-редиректов и лёгкой дневной статистики посещений
 * Файл: src/Services/TrafficService.php
 */

namespace App\Services;

use App\Core\Database;

final class TrafficService
{
    public function __construct(private readonly Database $db) {}

    /**
     * Проверяет наличие активного редиректа для пути и выполняет переход
     */
    public function handleRedirect(string $path): void
    {
        $normalized = '/' . trim($path, '/');
        if ($normalized === '//') {
            $normalized = '/';
        }
        $decoded = rawurldecode($normalized);

        $row = $this->db->fetchOne(
            'SELECT `id`, `target_url`, `status_code`
             FROM {redirects}
             WHERE (`source_path` = :path OR `source_path` = :decoded)
               AND `is_active` = 1
             LIMIT 1',
            [
                'path'    => $normalized,
                'decoded' => $decoded,
            ]
        );

        if ($row === null || $row['target_url'] === $normalized || $row['target_url'] === $decoded) {
            return;
        }

        $this->db->execute(
            'UPDATE {redirects} SET `hits` = `hits` + 1 WHERE `id` = :id',
            ['id' => (int)$row['id']]
        );

        $code = in_array((int)$row['status_code'], [301, 302], true) ? (int)$row['status_code'] : 301;
        header('Location: ' . $row['target_url'], true, $code);
        exit;
    }

    /**
     * Фиксирует просмотр страницы и уникального посетителя за текущие сутки
     */
    public function trackVisit(string $path): void
    {
        $cleanPath = '/' . trim($path, '/');
        if ($cleanPath === '//') {
            $cleanPath = '/';
        }
        $cleanPath = mb_substr($cleanPath, 0, 190);
        $today = date('Y-m-d');

        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
        $visitorHash = hash('sha256', $today . '|' . $ip . '|' . $ua);

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        $seenKey = 'u38_seen_' . $today;
        $isUnique = empty($_SESSION[$seenKey]);
        if ($isUnique) {
            $_SESSION[$seenKey] = $visitorHash;
        }

        $existing = $this->db->fetchOne(
            'SELECT `id` FROM {analytics_daily} WHERE `visit_date` = :d AND `path` = :p LIMIT 1',
            ['d' => $today, 'p' => $cleanPath]
        );

        if ($existing) {
            $sql = $isUnique
                ? 'UPDATE {analytics_daily} SET `views` = `views` + 1, `unique_visitors` = `unique_visitors` + 1 WHERE `id` = :id'
                : 'UPDATE {analytics_daily} SET `views` = `views` + 1 WHERE `id` = :id';
            $this->db->execute($sql, ['id' => (int)$existing['id']]);
        } else {
            $this->db->execute(
                'INSERT INTO {analytics_daily} (`visit_date`, `path`, `views`, `unique_visitors`) VALUES (:d, :p, 1, :u)',
                ['d' => $today, 'p' => $cleanPath, 'u' => $isUnique ? 1 : 0]
            );
        }
    }
}
