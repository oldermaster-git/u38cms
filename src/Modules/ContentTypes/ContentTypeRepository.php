<?php

declare(strict_types=1);

/**
 * Репозиторий универсальных типов контента (клонируемых разделов)
 * Файл: src/Modules/ContentTypes/ContentTypeRepository.php
 */

namespace App\Modules\ContentTypes;

use App\Core\Database;

final class ContentTypeRepository
{
    public function __construct(
        private readonly Database $db
    ) {}

    public function getActiveTypes(): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM {ctypes} WHERE `is_active` = 1 ORDER BY `sort_order` ASC, `id` ASC'
        );
    }

    public function findTypeBySlug(string $slug): ?array
    {
        return $this->db->fetchOne(
            'SELECT * FROM {ctypes} WHERE `slug` = ? AND `is_active` = 1',
            [$slug]
        );
    }

    public function getCategories(int $ctypeId): array
    {
        return $this->db->fetchAll(
            'SELECT c.*,
                    (SELECT COUNT(*) FROM {ctype_items} i WHERE i.category_id = c.id AND i.is_active = 1 AND i.published_at <= NOW()) AS items_count
             FROM {ctype_categories} c
             WHERE c.ctype_id = ? AND c.is_active = 1
             ORDER BY c.sort_order ASC, c.title ASC',
            [$ctypeId]
        );
    }

    public function findCategory(int $ctypeId, string $slug): ?array
    {
        return $this->db->fetchOne(
            'SELECT * FROM {ctype_categories} WHERE `ctype_id` = ? AND `slug` = ? AND `is_active` = 1',
            [$ctypeId, $slug]
        );
    }

    public function getItems(int $ctypeId, ?int $categoryId = null, int $limit = 50): array
    {
        $limit = max(1, min(5000, $limit));
        if ($categoryId !== null) {
            return $this->db->fetchAll(
                "SELECT i.*, c.title AS category_title, c.slug AS category_slug
                 FROM {ctype_items} i
                 LEFT JOIN {ctype_categories} c ON c.id = i.category_id
                 WHERE i.ctype_id = ? AND i.category_id = ? AND i.is_active = 1 AND i.published_at <= NOW()
                 ORDER BY i.published_at DESC, i.id DESC
                 LIMIT {$limit}",
                [$ctypeId, $categoryId]
            );
        }

        return $this->db->fetchAll(
            "SELECT i.*, c.title AS category_title, c.slug AS category_slug
             FROM {ctype_items} i
             LEFT JOIN {ctype_categories} c ON c.id = i.category_id
             WHERE i.ctype_id = ? AND i.is_active = 1 AND i.published_at <= NOW()
             ORDER BY i.published_at DESC, i.id DESC
             LIMIT {$limit}",
            [$ctypeId]
        );
    }

    public function findItem(int $ctypeId, string $slug): ?array
    {
        return $this->db->fetchOne(
            'SELECT i.*, c.title AS category_title, c.slug AS category_slug
             FROM {ctype_items} i
             LEFT JOIN {ctype_categories} c ON c.id = i.category_id
             WHERE i.ctype_id = ? AND i.slug = ? AND i.is_active = 1 AND i.published_at <= NOW()',
            [$ctypeId, $slug]
        );
    }

    public function incrementViews(int $id): void
    {
        $this->db->execute('UPDATE {ctype_items} SET `views` = `views` + 1 WHERE `id` = ?', [$id]);
    }
}
