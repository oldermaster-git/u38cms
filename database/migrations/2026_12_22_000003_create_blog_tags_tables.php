<?php

declare(strict_types=1);

/**
 * Миграция: создание таблиц тегов блога и их связи со статьями
 * Файл: database/migrations/2026_12_22_000003_create_blog_tags_tables.php
 */

use App\Core\Database;

return new class {
    public function up(Database $db): void
    {
        $db->execute("
            CREATE TABLE IF NOT EXISTS {blog_tags} (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `slug` VARCHAR(100) NOT NULL,
                `name` VARCHAR(100) NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_tag_slug` (`slug`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $db->execute("
            CREATE TABLE IF NOT EXISTS {blog_post_tags} (
                `post_id` INT UNSIGNED NOT NULL,
                `tag_id` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`post_id`, `tag_id`),
                KEY `idx_tag_id` (`tag_id`),
                CONSTRAINT `fk_bpt_post` FOREIGN KEY (`post_id`)
                    REFERENCES {blog_posts} (`id`) ON DELETE CASCADE,
                CONSTRAINT `fk_bpt_tag` FOREIGN KEY (`tag_id`)
                    REFERENCES {blog_tags} (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    public function down(Database $db): void
    {
        $db->execute('DROP TABLE IF EXISTS {blog_post_tags}');
        $db->execute('DROP TABLE IF EXISTS {blog_tags}');
    }
};
