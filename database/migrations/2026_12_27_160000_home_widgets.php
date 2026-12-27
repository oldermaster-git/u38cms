<?php
declare(strict_types=1);

use App\Core\Database;

return new class {
    public function up(Database $db): void
    {
        $db->execute(
            "CREATE TABLE IF NOT EXISTS {home_widgets} (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `slug` VARCHAR(50) NOT NULL UNIQUE,
                `title` VARCHAR(255) NOT NULL,
                `items_limit` INT UNSIGNED NOT NULL DEFAULT 5,
                `sort_order` INT NOT NULL DEFAULT 10,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $db->execute(
            "INSERT IGNORE INTO {home_widgets} (`slug`, `title`, `items_limit`, `sort_order`, `is_active`) VALUES
            ('content', 'Основной текст и SEO главной', 1, 5, 1),
            ('blog', 'Последние новости', 5, 10, 1),
            ('files', 'Свежие файлы', 5, 20, 1),
            ('reference', 'Новое в справочнике', 5, 30, 1),
            ('albums', 'Свежие фото', 4, 40, 1)"
        );
    }

    public function down(Database $db): void
    {
        $db->execute("DROP TABLE IF EXISTS {home_widgets}");
    }
};
