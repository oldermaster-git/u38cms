<?php

declare(strict_types=1);

/**
 * Миграция: создание таблицы управляемых блоков/виджетов
 * Файл: database/migrations/2026_12_22_000002_create_blocks_table.php
 */

use App\Core\Database;

return new class {
    public function up(Database $db): void
    {
        $db->execute("
            CREATE TABLE IF NOT EXISTS {blocks} (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `slug` VARCHAR(100) NOT NULL,
                `title` VARCHAR(150) NOT NULL,
                `content` MEDIUMTEXT NOT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_slug` (`slug`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $db->execute(
            'INSERT IGNORE INTO {blocks} (`slug`, `title`, `content`, `is_active`) VALUES (?, ?, ?, 1)',
            [
                'footer_info',
                'Дополнительный текст в подвале',
                '<p>Минималистичная модульная CMS на чистом PHP 8.2 без сторонних зависимостей.</p>',
            ]
        );
    }

    public function down(Database $db): void
    {
        $db->execute('DROP TABLE IF EXISTS {blocks}');
    }
};
