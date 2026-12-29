<?php
declare(strict_types=1);

namespace App\Modules\Blog;

use App\Core\Database;

final class BlogRepository
{
    public function __construct(private readonly Database $db) {}

    public function getAllCategories(): array
    {
        return array_map(
            Category::fromRow(...),
            $this->db->fetchAll('SELECT * FROM {blog_categories} ORDER BY sort_order ASC, id ASC')
        );
    }

    public function findCategoryBySlug(string $s): ?Category
    {
        $r = $this->db->fetchOne('SELECT * FROM {blog_categories} WHERE slug = ? LIMIT 1', [$s]);
        return $r ? Category::fromRow($r) : null;
    }

    public function findCategoryById(int $id): ?Category
    {
        $r = $this->db->fetchOne('SELECT * FROM {blog_categories} WHERE id = ? LIMIT 1', [$id]);
        return $r ? Category::fromRow($r) : null;
    }

    public function getAvailableYears(): array
    {
        $rows = $this->db->fetchAll(
            'SELECT DISTINCT YEAR(published_at) AS yr FROM {blog_posts} WHERE is_active = 1 AND published_at <= NOW() ORDER BY yr DESC'
        );
        return array_values(array_filter(array_map(static fn(array $r): int => (int)$r['yr'], $rows)));
    }

    public function getPublishedPosts(?int $catId = null, ?string $date = null, ?int $year = null, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $sql = 'SELECT p.*, c.slug AS category_slug, c.title AS category_title FROM {blog_posts} p LEFT JOIN {blog_categories} c ON c.id = p.category_id WHERE p.is_active = 1 AND p.published_at <= NOW()';
        $p = [];
        if ($catId !== null) {
            $sql .= ' AND p.category_id = ?';
            $p[] = $catId;
        }
        if ($date !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $sql .= ' AND DATE(p.published_at) = ?';
            $p[] = $date;
        } elseif ($dateFrom !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $sql .= ' AND DATE(p.published_at) >= ?';
            $p[] = $dateFrom;
            if ($dateTo !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
                $sql .= ' AND DATE(p.published_at) <= ?';
                $p[] = $dateTo;
            }
        } elseif ($year !== null && $year > 1970) {
            $sql .= ' AND YEAR(p.published_at) = ?';
            $p[] = $year;
        }
        return array_map(
            Post::fromRow(...),
            $this->db->fetchAll($sql . ' ORDER BY p.published_at DESC, p.id DESC', $p)
        );
    }

    public function findPublishedPost(string $c, string $s): ?Post
    {
        if ($c === '*') {
            $r = $this->db->fetchOne(
                'SELECT p.*, c.slug AS category_slug, c.title AS category_title FROM {blog_posts} p LEFT JOIN {blog_categories} c ON c.id = p.category_id WHERE p.slug = ? AND p.is_active = 1 AND p.published_at <= NOW() LIMIT 1',
                [$s]
            );
        } else {
            $r = $this->db->fetchOne(
                'SELECT p.*, c.slug AS category_slug, c.title AS category_title FROM {blog_posts} p LEFT JOIN {blog_categories} c ON c.id = p.category_id WHERE c.slug = ? AND p.slug = ? AND p.is_active = 1 AND p.published_at <= NOW() LIMIT 1',
                [$c, $s]
            );
        }
        return $r ? Post::fromRow($r) : null;
    }

    public function incrementViews(int $id): void
    {
        $this->db->execute('UPDATE {blog_posts} SET views = views + 1 WHERE id = ?', [$id]);
    }

    public function getAllPostsAdmin(): array
    {
        return array_map(
            Post::fromRow(...),
            $this->db->fetchAll('SELECT p.*, c.slug AS category_slug, c.title AS category_title FROM {blog_posts} p LEFT JOIN {blog_categories} c ON c.id = p.category_id ORDER BY p.published_at DESC, p.id DESC')
        );
    }

    public function findPostById(int $id): ?Post
    {
        $r = $this->db->fetchOne(
            'SELECT p.*, c.slug AS category_slug, c.title AS category_title FROM {blog_posts} p LEFT JOIN {blog_categories} c ON c.id = p.category_id WHERE p.id = ? LIMIT 1',
            [$id]
        );
        return $r ? Post::fromRow($r) : null;
    }

    public function createCategory(array $d): void
    {
        $desc = mb_substr((string)($d['description'] ?? ''), 0, 250);
        $this->db->execute(
            'INSERT INTO {blog_categories} (slug, title, description, sort_order) VALUES (?, ?, ?, ?)',
            [$d['slug'], $d['title'], $desc, $d['sort_order']]
        );
    }

    public function updateCategory(int $id, array $d): void
    {
        $desc = mb_substr((string)($d['description'] ?? ''), 0, 250);
        $this->db->execute(
            'UPDATE {blog_categories} SET slug = ?, title = ?, description = ?, sort_order = ? WHERE id = ?',
            [$d['slug'], $d['title'], $desc, $d['sort_order'], $id]
        );
    }

    public function deleteCategories(int $id): void
    {
        $this->db->execute('DELETE FROM {blog_categories} WHERE id = ?', [$id]);
    }

    public function deleteCategory(int $id): void
    {
        $this->db->execute('DELETE FROM {blog_categories} WHERE id = ?', [$id]);
    }

    public function createPost(array $d): void
    {
        $desc = mb_substr((string)($d['description'] ?? ''), 0, 250);
        $this->db->execute(
            'INSERT INTO {blog_posts} (category_id, slug, title, description, excerpt, content, cover, is_active, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$d['category_id'], $d['slug'], $d['title'], $desc, $d['excerpt'], $d['content'], $d['cover'], $d['is_active'], $d['published_at']]
        );
    }

    public function updatePost(int $id, array $d): void
    {
        $desc = mb_substr((string)($d['description'] ?? ''), 0, 250);
        $this->db->execute(
            'UPDATE {blog_posts} SET category_id = ?, slug = ?, title = ?, description = ?, excerpt = ?, content = ?, cover = ?, is_active = ?, published_at = ? WHERE id = ?',
            [$d['category_id'], $d['slug'], $d['title'], $desc, $d['excerpt'], $d['content'], $d['cover'], $d['is_active'], $d['published_at'], $id]
        );
    }

    public function deletePost(int $id): void
    {
        $this->db->execute('DELETE FROM {blog_posts} WHERE id = ?', [$id]);
    }

    public function getLatest(int $limit = 5): array
    {
        $limit = max(1, min(100, $limit));
        return array_map(
            Post::fromRow(...),
            $this->db->fetchAll(
                "SELECT p.*, c.slug AS category_slug, c.title AS category_title
                 FROM {blog_posts} p
                 LEFT JOIN {blog_categories} c ON c.id = p.category_id
                 WHERE p.is_active = 1 AND p.published_at <= NOW()
                 ORDER BY p.published_at DESC, p.id DESC
                 LIMIT {$limit}"
            )
        );
    }
}
