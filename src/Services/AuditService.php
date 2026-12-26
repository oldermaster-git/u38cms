<?php

declare(strict_types=1);

/**
 * Сервис записи журнала аудита действий администраторов и авторов
 * Файл: src/Services/AuditService.php
 */

namespace App\Services;

use App\Core\Database;

final class AuditService
{
    public function __construct(private readonly Database $db) {}

    public function log(?int $userId, string $username, string $action, string $details = ''): void
    {
        $ip = mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
        $this->db->execute(
            'INSERT INTO {audit_log} (`user_id`, `username`, `action`, `details`, `ip_address`)
             VALUES (:uid, :uname, :action, :details, :ip)',
            [
                'uid'     => $userId,
                'uname'   => mb_substr($username, 0, 60),
                'action'  => mb_substr($action, 0, 100),
                'details' => mb_substr($details, 0, 500),
                'ip'      => $ip,
            ]
        );
    }
}
