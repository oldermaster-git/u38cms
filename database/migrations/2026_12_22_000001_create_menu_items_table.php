<?php

declare(strict_types=1);

/**
 * Миграция: создание таблицы пунктов меню и начальное наполнение
 * Файл: database/migrations/2026_12_22_000001_create_menu_items_table.php
 */

use App\Core\Database;

return new class {
    public function up(Database $db): void
    {
        $db->execute("
            CREATE TABLE IF NOT EXISTS {menu_items} (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `parent_id` INT UNSIGNED NULL DEFAULT NULL,
                `title` VARCHAR(150) NOT NULL,
                `url` VARCHAR(255) NOT NULL,
                `sort_order` INT NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `target_blank` TINYINT(1) NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_parent_sort` (`parent_id`, `sort_order`),
                CONSTRAINT `fk_menu_parent` FOREIGN KEY (`parent_id`)
                    REFERENCES {menu_items} (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $items = [
            ['Главная', '/', 10],
            ['Архитектура', '/architecture', 20],
            ['План развития', '/plan', 30],
            ['Блог', '/blog', 40],
        ];

        foreach ($items as [$title, $url, $sort]) {
            $db->execute(
                'INSERT INTO {menu_items} (`parent_id`, `title`, `url`, `sort_order`, `is_active`) VALUES (NULL, ?, ?, ?, 1)',
                [$title, $url, $sort]
            );
        }
    }

    public function down(Database $db): void
    {
        $db->execute('DROP TABLE IF EXISTS {menu_items}');
    }
};
