<?php

declare(strict_types=1);

/**
 * Миграция: добавление позиции вывода для блоков
 * Файл: database/migrations/2026_12_22_000001_add_position_to_blocks.php
 */

use App\Core\Database;

return new class {
    public function up(Database $db): void
    {
        $db->execute("
            ALTER TABLE {blocks}
            ADD COLUMN position VARCHAR(50) NOT NULL DEFAULT 'none' AFTER slug,
            ADD INDEX idx_position_active (position, is_active, sort_order)
        ");
    }

    public function down(Database $db): void
    {
        $db->execute("ALTER TABLE {blocks} DROP COLUMN position");
    }
};
