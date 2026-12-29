<?php

declare(strict_types=1);

namespace App\Modules\Files;

use App\Core\Database;

final class FileRepository
{
    public function __construct(
        private readonly Database $db
    ) {}

    public function getActiveCategories(): array
    {
        return $this->db->fetchAll(
            'SELECT c.*,
                    (SELECT COUNT(*) FROM {files} f WHERE f.category_id = c.id AND f.is_active = 1) AS files_count
             FROM {file_categories} c
             WHERE c.is_active = 1
             ORDER BY c.sort_order ASC, c.title ASC'
        );
    }

    public function findCategoryBySlug(string $slug): ?array
    {
        return $this->db->fetchOne(
            'SELECT * FROM {file_categories} WHERE `slug` = ? AND `is_active` = 1',
            [$slug]
        );
    }

    public function getAvailableYears(): array
    {
        $rows = $this->db->fetchAll(
            'SELECT DISTINCT YEAR(created_at) AS yr FROM {files} WHERE is_active = 1 ORDER BY yr DESC'
        );
        return array_values(array_filter(array_map(static fn(array $r): int => (int)$r['yr'], $rows)));
    }

    public function getFiles(?int $categoryId = null, int $limit = 500, ?int $year = null): array
    {
        $limit = max(1, min(5000, $limit));
        $sql = 'SELECT f.*, c.title AS category_title, c.slug AS category_slug
                FROM {files} f
                LEFT JOIN {file_categories} c ON c.id = f.category_id
                WHERE f.is_active = 1';
        $params = [];

        if ($categoryId !== null) {
            $sql .= ' AND f.category_id = ?';
            $params[] = $categoryId;
        }
        if ($year !== null && $year > 1970) {
            $sql .= ' AND YEAR(f.created_at) = ?';
            $params[] = $year;
        }

        return $this->db->fetchAll(
            $sql . " ORDER BY f.created_at DESC, f.id DESC LIMIT {$limit}",
            $params
        );
    }

    public function findItemByParam(string $param): ?array
    {
        if (preg_match('/^(\d+)-(.+)$/', $param, $m)) {
            $item = $this->db->fetchOne(
                'SELECT f.*, c.title AS category_title, c.slug AS category_slug
                 FROM {files} f
                 LEFT JOIN {file_categories} c ON c.id = f.category_id
                 WHERE f.id = ? AND f.is_active = 1',
                [(int)$m[1]]
            );
            if ($item) {
                return $item;
            }
        }

        return $this->db->fetchOne(
            'SELECT f.*, c.title AS category_title, c.slug AS category_slug
             FROM {files} f
             LEFT JOIN {file_categories} c ON c.id = f.category_id
             WHERE f.slug = ? AND f.is_active = 1',
            [$param]
        );
    }

    public function findById(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT * FROM {files} WHERE `id` = ? AND `is_active` = 1',
            [$id]
        );
    }

    public function incrementDownloads(int $id): void
    {
        $this->db->execute('UPDATE {files} SET `downloads` = `downloads` + 1 WHERE `id` = ?', [$id]);
    }

    public static function formatSize(int $bytes): string
    {
        if ($bytes <= 0) {
            return '';
        }
        $units = ['Б', 'КБ', 'МБ', 'ГБ'];
        $pow = (int)floor(log($bytes, 1024));
        $pow = min($pow, count($units) - 1);
        $val = $bytes / (1024 ** $pow);

        return round($val, $pow >= 2 ? 2 : 1) . ' ' . $units[$pow];
    }

    public function getLatest(int $limit = 5): array
    {
        return $this->getFiles(null, $limit);
    }
}
