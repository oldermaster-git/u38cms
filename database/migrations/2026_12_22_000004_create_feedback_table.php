<?php

declare(strict_types=1);

/**
 * Миграция: создание таблицы сообщений обратной связи
 * Файл: database/migrations/2026_12_22_000004_create_feedback_table.php
 */

use App\Core\Database;

return new class {
    public function up(Database $db): void
    {
        $db->execute("
            CREATE TABLE IF NOT EXISTS {feedback} (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(120) NOT NULL,
                `email` VARCHAR(160) NOT NULL,
                `subject` VARCHAR(200) NOT NULL DEFAULT '',
                `message` TEXT NOT NULL,
                `ip` VARCHAR(45) NOT NULL DEFAULT '',
                `is_read` TINYINT(1) NOT NULL DEFAULT 0,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_read_created` (`is_read`, `created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    public function down(Database $db): void
    {
        $db->execute('DROP TABLE IF EXISTS {feedback}');
    }
};
