<?php

declare(strict_types=1);

/**
 * Сервис управления тегами блога и их привязкой к статьям
 * Файл: src/Modules/Blog/TagService.php
 */

namespace App\Modules\Blog;

use App\Core\Database;

final class TagService
{
    public function __construct(
        private readonly Database $db
    ) {}

    /**
     * Возвращает теги конкретной статьи
     *
     * @return array<int, array{id: int, slug: string, name: string}>
     */
    public function getPostTags(int $postId): array
    {
        return $this->db->fetchAll(
            'SELECT t.`id`, t.`slug`, t.`name`
             FROM {blog_tags} t
             JOIN {blog_post_tags} pt ON pt.`tag_id` = t.`id`
             WHERE pt.`post_id` = ?
             ORDER BY t.`name` ASC',
            [$postId]
        );
    }

    /**
     * Возвращает строку тегов через запятую для поля редактирования в админке
     */
    public function getPostTagsString(int $postId): string
    {
        $tags = $this->getPostTags($postId);
        return implode(', ', array_column($tags, 'name'));
    }

    /**
     * Синхронизирует теги статьи из строки через запятую
     */
    public function syncPostTags(int $postId, string $rawTags): void
    {
        $this->db->execute('DELETE FROM {blog_post_tags} WHERE `post_id` = ?', [$postId]);

        $parts = array_filter(array_map('trim', explode(',', $rawTags)));
        $seenSlugs = [];

        foreach ($parts as $name) {
            $slug = $this->slugify($name);
            if ($slug === '' || isset($seenSlugs[$slug])) {
                continue;
            }
            $seenSlugs[$slug] = true;

            $existing = $this->db->fetchOne('SELECT `id` FROM {blog_tags} WHERE `slug` = ? LIMIT 1', [$slug]);
            if ($existing) {
                $tagId = (int)$existing['id'];
            } else {
                $this->db->execute('INSERT INTO {blog_tags} (`slug`, `name`) VALUES (?, ?)', [$slug, $name]);
                $created = $this->db->fetchOne('SELECT `id` FROM {blog_tags} WHERE `slug` = ? LIMIT 1', [$slug]);
                $tagId = (int)($created['id'] ?? 0);
            }

            if ($tagId > 0) {
                $this->db->execute(
                    'INSERT IGNORE INTO {blog_post_tags} (`post_id`, `tag_id`) VALUES (?, ?)',
                    [$postId, $tagId]
                );
            }
        }

        $this->cleanupUnusedTags();
    }

    /**
     * Находит тег по slug
     *
     * @return array<string, mixed>|null
     */
    public function findBySlug(string $slug): ?array
    {
        return $this->db->fetchOne('SELECT * FROM {blog_tags} WHERE `slug` = ? LIMIT 1', [$slug]);
    }

    /**
     * Возвращает опубликованные статьи с указанным тегом
     *
     * @return list<Post>
     */
    public function getPublishedPostsByTag(int $tagId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT p.*, c.`slug` AS `category_slug`, c.`title` AS `category_title`
             FROM {blog_posts} p
             JOIN {blog_categories} c ON c.`id` = p.`category_id`
             JOIN {blog_post_tags} pt ON pt.`post_id` = p.`id`
             WHERE pt.`tag_id` = ? AND p.`is_active` = 1 AND p.`published_at` <= NOW()
             ORDER BY p.`published_at` DESC, p.`id` DESC',
            [$tagId]
        );

        return array_map(Post::fromRow(...), $rows);
    }

    /**
     * Возвращает все теги со счётчиком опубликованных статей
     *
     * @return array<int, array<string, mixed>>
     */
    public function getPopularTags(int $limit = 30): array
    {
        return $this->db->fetchAll(
            'SELECT t.`id`, t.`slug`, t.`name`, COUNT(p.`id`) AS `posts_count`
             FROM {blog_tags} t
             JOIN {blog_post_tags} pt ON pt.`tag_id` = t.`id`
             JOIN {blog_posts} p ON p.`id` = pt.`post_id` AND p.`is_active` = 1 AND p.`published_at` <= NOW()
             GROUP BY t.`id`, t.`slug`, t.`name`
             ORDER BY `posts_count` DESC, t.`name` ASC
             LIMIT ' . $limit
        );
    }

    private function cleanupUnusedTags(): void
    {
        $this->db->execute(
            'DELETE t FROM {blog_tags} t
             LEFT JOIN {blog_post_tags} pt ON pt.`tag_id` = t.`id`
             WHERE pt.`tag_id` IS NULL'
        );
    }

    private function slugify(string $text): string
    {
        $map = [
            'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ё' => 'yo',
            'ж' => 'zh', 'з' => 'z', 'и' => 'i', 'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm',
            'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u',
            'ф' => 'f', 'х' => 'h', 'ц' => 'ts', 'ч' => 'ch', 'ш' => 'sh', 'щ' => 'sch',
            'ъ' => '', 'ы' => 'y', 'ь' => '', 'э' => 'e', 'ю' => 'yu', 'я' => 'ya',
        ];
        $lower = mb_strtolower(trim($text));
        $translit = strtr($lower, $map);
        $slug = (string)preg_replace('/[^a-z0-9-]+/', '-', $translit);
        return trim((string)preg_replace('/-+/', '-', $slug), '-');
    }
}
