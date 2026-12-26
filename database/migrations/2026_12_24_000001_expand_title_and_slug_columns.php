<?php

declare(strict_types=1);

use App\Core\Database;

return new class {
    public function up(Database $db): void
    {
        $queries = [
            "ALTER TABLE {blog_posts} MODIFY `slug` VARCHAR(255) NOT NULL, MODIFY `title` VARCHAR(500) NOT NULL",
            "ALTER TABLE {blog_categories} MODIFY `slug` VARCHAR(255) NOT NULL, MODIFY `title` VARCHAR(255) NOT NULL",
            "ALTER TABLE {pages} MODIFY `slug` VARCHAR(255) NOT NULL, MODIFY `title` VARCHAR(500) NOT NULL",
            "ALTER TABLE {reference_articles} MODIFY `slug` VARCHAR(255) NOT NULL, MODIFY `title` VARCHAR(500) NOT NULL",
            "ALTER TABLE {reference_categories} MODIFY `slug` VARCHAR(255) NOT NULL, MODIFY `title` VARCHAR(255) NOT NULL",
            "ALTER TABLE {files} MODIFY `slug` VARCHAR(255) NOT NULL, MODIFY `title` VARCHAR(500) NOT NULL",
            "ALTER TABLE {albums} MODIFY `slug` VARCHAR(255) NOT NULL, MODIFY `title` VARCHAR(500) NOT NULL",
            "ALTER TABLE {album_photos} MODIFY `slug` VARCHAR(255) NOT NULL, MODIFY `title` VARCHAR(500) NOT NULL",
            "ALTER TABLE {ctype_items} MODIFY `slug` VARCHAR(255) NOT NULL, MODIFY `title` VARCHAR(500) NOT NULL",
        ];

        foreach ($queries as $sql) {
            try {
                $db->pdo()->exec($db->prefix($sql));
            } catch (\Throwable) {
            }
        }
    }

    public function down(Database $db): void
    {
    }
};
