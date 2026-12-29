<?php

declare(strict_types=1);

/**
 * Репозиторий двухуровневого каталога разделов и статей
 * Файл: src/Modules/Reference/ReferenceRepository.php
 */

namespace App\Modules\Reference;

use App\Core\Database;

final class ReferenceRepository
{
    public function __construct(
        private readonly Database $db
    ) {}

    public function getCategoryTree(bool $onlyActive = true): array
    {
        $where = $onlyActive ? 'WHERE `is_active` = 1' : '';
        $rows = $this->db->fetchAll(
            "SELECT * FROM {reference_categories} {$where} ORDER BY `sort_order` ASC, `title` ASC"
        );

        $tree = [];
        foreach ($rows as $row) {
            if ($row['parent_id'] === null) {
                $row['children'] = [];
                $tree[(int)$row['id']] = $row;
            }
        }
        foreach ($rows as $row) {
            $pid = $row['parent_id'] !== null ? (int)$row['parent_id'] : null;
            if ($pid !== null && isset($tree[$pid])) {
                $tree[$pid]['children'][] = $row;
            }
        }
        return array_values($tree);
    }

    public function findCategoryByPath(string $parentSlug, ?string $childSlug = null): ?array
    {
        $parent = $this->db->fetchOne(
            'SELECT * FROM {reference_categories} WHERE `parent_id` IS NULL AND `slug` = ? AND `is_active` = 1',
            [$parentSlug]
        );
        if (!$parent) {
            return null;
        }
        if ($childSlug === null) {
            $parent['parent'] = null;
            $parent['children'] = $this->db->fetchAll(
                'SELECT * FROM {reference_categories} WHERE `parent_id` = ? AND `is_active` = 1 ORDER BY `sort_order` ASC, `title` ASC',
                [(int)$parent['id']]
            );
            return $parent;
        }

        $child = $this->db->fetchOne(
            'SELECT * FROM {reference_categories} WHERE `parent_id` = ? AND `slug` = ? AND `is_active` = 1',
            [(int)$parent['id'], $childSlug]
        );
        if (!$child) {
            return null;
        }
        $child['parent'] = $parent;
        $child['children'] = [];
        return $child;
    }

    public function countArticlesByCategoryIds(array $categoryIds): int
    {
        if (empty($categoryIds)) {
            return 0;
        }
        $placeholders = implode(',', array_fill(0, count($categoryIds), '?'));
        $row = $this->db->fetchOne(
            "SELECT COUNT(*) AS cnt
             FROM {reference_articles} a
             WHERE a.category_id IN ({$placeholders}) AND a.is_active = 1 AND a.published_at <= NOW()",
            array_map('intval', $categoryIds)
        );
        return (int)($row['cnt'] ?? 0);
    }

    public function getArticlesByCategoryIds(array $categoryIds, int $limit = 12, int $offset = 0): array
    {
        if (empty($categoryIds)) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($categoryIds), '?'));
        $limit = max(1, $limit);
        $offset = max(0, $offset);

        return $this->db->fetchAll(
            "SELECT a.*, c.title AS category_title, c.slug AS category_slug, p.title AS parent_title, p.slug AS parent_slug
             FROM {reference_articles} a
             JOIN {reference_categories} c ON c.id = a.category_id
             LEFT JOIN {reference_categories} p ON p.id = c.parent_id
             WHERE a.category_id IN ({$placeholders}) AND a.is_active = 1 AND a.published_at <= NOW()
             ORDER BY a.sort_order ASC, a.published_at DESC
             LIMIT {$limit} OFFSET {$offset}",
            array_map('intval', $categoryIds)
        );
    }

    public function getLatestArticles(int $limit = 10): array
    {
        $limit = max(1, $limit);
        return $this->db->fetchAll(
            "SELECT a.*, c.title AS category_title, c.slug AS category_slug, p.title AS parent_title, p.slug AS parent_slug
             FROM {reference_articles} a
             JOIN {reference_categories} c ON c.id = a.category_id AND c.is_active = 1
             LEFT JOIN {reference_categories} p ON p.id = c.parent_id
             WHERE a.is_active = 1 AND a.published_at <= NOW()
             ORDER BY a.published_at DESC
             LIMIT {$limit}"
        );
    }

    public function findArticleBySlug(string $slug): ?array
    {
        return $this->db->fetchOne(
            "SELECT a.*, c.title AS category_title, c.slug AS category_slug, c.parent_id AS category_parent_id,
                    p.title AS parent_title, p.slug AS parent_slug, u.username AS author_name
             FROM {reference_articles} a
             JOIN {reference_categories} c ON c.id = a.category_id AND c.is_active = 1
             LEFT JOIN {reference_categories} p ON p.id = c.parent_id
             LEFT JOIN {users} u ON u.id = a.author_id
             WHERE a.slug = ? AND a.is_active = 1 AND a.published_at <= NOW()",
            [$slug]
        );
    }

    public function incrementViews(int $id): void
    {
        $this->db->execute('UPDATE {reference_articles} SET `views` = `views` + 1 WHERE `id` = ?', [$id]);
    }

    public function getLatest(int $limit = 5): array
    {
        return $this->getLatestArticles($limit);
    }
}
