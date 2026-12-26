<?php

declare(strict_types=1);

/**
 * Сервис контекстного поиска по активным страницам и опубликованным статьям блога
 * Файл: src/Modules/Search/SearchService.php
 */

namespace App\Modules\Search;

use App\Core\Database;

final class SearchService
{
    public function __construct(
        private readonly Database $db
    ) {}

    /**
     * Выполняет поиск по страницам и статьям блога
     *
     * @return array<int, array{type: string, title: string, url: string, snippet: string, date: ?string}>
     */
    public function search(string $rawQuery, int $limit = 30): array
    {
        $query = trim((string)preg_replace('/\s+/u', ' ', $rawQuery));
        if (mb_strlen($query) < 2) {
            return [];
        }

        $escaped = addcslashes($query, '\\%_');
        $like = '%' . $escaped . '%';
        $results = [];

        $pages = $this->db->fetchAll(
            'SELECT `slug`, `title`, `description`, `content`
             FROM {pages}
             WHERE `is_active` = 1
               AND (`title` LIKE ? OR `description` LIKE ? OR `content` LIKE ?)
             ORDER BY (`title` LIKE ?) DESC, `sort_order` ASC
             LIMIT ' . $limit,
            [$like, $like, $like, $like]
        );

        foreach ($pages as $page) {
            $slug = (string)$page['slug'];
            $url = ($slug === 'home' || $slug === 'Home') ? '/' : '/' . ltrim($slug, '/');
            $source = (string)$page['content'] !== '' ? (string)$page['content'] : (string)$page['description'];

            $results[] = [
                'type'    => 'Страница',
                'title'   => (string)$page['title'],
                'url'     => $url,
                'snippet' => $this->makeSnippet($source, $query),
                'date'    => null,
            ];
        }

        $posts = $this->db->fetchAll(
            'SELECT p.`slug`, p.`title`, p.`description`, p.`excerpt`, p.`content`, p.`published_at`,
                    c.`slug` AS `category_slug`, c.`title` AS `category_title`
             FROM {blog_posts} p
             JOIN {blog_categories} c ON c.`id` = p.`category_id`
             WHERE p.`is_active` = 1
               AND p.`published_at` <= NOW()
               AND (p.`title` LIKE ? OR p.`excerpt` LIKE ? OR p.`description` LIKE ? OR p.`content` LIKE ?)
             ORDER BY (p.`title` LIKE ?) DESC, p.`published_at` DESC
             LIMIT ' . $limit,
            [$like, $like, $like, $like, $like]
        );

        foreach ($posts as $post) {
            $source = (string)$post['content'] !== ''
                ? (string)$post['content']
                : ((string)$post['excerpt'] !== '' ? (string)$post['excerpt'] : (string)$post['description']);

            $results[] = [
                'type'    => 'Блог • ' . (string)$post['category_title'],
                'title'   => (string)$post['title'],
                'url'     => '/blog/' . $post['slug'],
                'snippet' => $this->makeSnippet($source, $query),
                'date'    => (string)$post['published_at'],
            ];
        }
        $articles = $this->db->fetchAll(
            'SELECT a.`slug`, a.`title`, a.`description`, a.`excerpt`, a.`content`, a.`published_at`,
                    c.`title` AS `category_title`
             FROM {reference_articles} a
             JOIN {reference_categories} c ON c.`id` = a.`category_id` AND c.`is_active` = 1
             WHERE a.`is_active` = 1
               AND a.`published_at` <= NOW()
               AND (a.`title` LIKE ? OR a.`excerpt` LIKE ? OR a.`description` LIKE ? OR a.`content` LIKE ?)
             ORDER BY (a.`title` LIKE ?) DESC, a.`published_at` DESC
             LIMIT ' . $limit,
            [$like, $like, $like, $like, $like]
        );

        foreach ($articles as $art) {
            $source = (string)$art['content'] !== ''
                ? (string)$art['content']
                : ((string)$art['excerpt'] !== '' ? (string)$art['excerpt'] : (string)$art['description']);

            $results[] = [
                'type'    => 'Справочник • ' . (string)$art['category_title'],
                'title'   => (string)$art['title'],
                'url'     => '/reference/' . $art['slug'] . '.html',
                'snippet' => $this->makeSnippet($source, $query),
                'date'    => (string)$art['published_at'],
            ];
        }
        $photos = $this->db->fetchAll(
            'SELECT p.`id`, p.`slug`, p.`title`, p.`description`, p.`created_at`,
                    a.`title` AS `album_title`
             FROM {album_photos} p
             JOIN {albums} a ON a.`id` = p.`album_id` AND a.`is_active` = 1
             WHERE p.`is_active` = 1
               AND (p.`title` LIKE ? OR p.`description` LIKE ?)
             ORDER BY (p.`title` LIKE ?) DESC, p.`id` DESC
             LIMIT ' . $limit,
            [$like, $like, $like]
        );

        foreach ($photos as $ph) {
            $results[] = [
                'type'    => 'Фото • ' . (string)$ph['album_title'],
                'title'   => (string)$ph['title'],
                'url'     => '/photos/' . (int)$ph['id'] . '-' . $ph['slug'],
                'snippet' => $this->makeSnippet((string)($ph['description'] ?? ''), $query),
                'date'    => (string)$ph['created_at'],
            ];
        }
        $files = $this->db->fetchAll(
            'SELECT f.`id`, f.`slug`, f.`title`, f.`excerpt`, f.`description`, f.`created_at`,
                    c.`title` AS `category_title`
             FROM {files} f
             JOIN {file_categories} c ON c.`id` = f.`category_id` AND c.`is_active` = 1
             WHERE f.`is_active` = 1
               AND (f.`title` LIKE ? OR f.`excerpt` LIKE ? OR f.`description` LIKE ?)
             ORDER BY (f.`title` LIKE ?) DESC, f.`id` DESC
             LIMIT ' . $limit,
            [$like, $like, $like, $like]
        );

        foreach ($files as $fl) {
            $source = (string)$fl['excerpt'] !== '' ? (string)$fl['excerpt'] : (string)($fl['description'] ?? '');
            $results[] = [
                'type'    => 'Файл • ' . (string)$fl['category_title'],
                'title'   => (string)$fl['title'],
                'url'     => '/down/' . ($fl['category_slug'] ?? 'documents') . '/' . $fl['slug'],
                'snippet' => $this->makeSnippet($source, $query),
                'date'    => (string)$fl['created_at'],
            ];
        }

        return array_slice($results, 0, $limit);
    }

    private function makeSnippet(string $html, string $query, int $radius = 110): string
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim((string)preg_replace('/\s+/u', ' ', $text));
        if ($text === '') {
            return '';
        }

        $pos = mb_stripos($text, $query);
        if ($pos === false) {
            return mb_strlen($text) > $radius * 2
                ? mb_substr($text, 0, $radius * 2) . '…'
                : $text;
        }

        $start = max(0, $pos - $radius);
        $length = mb_strlen($query) + $radius * 2;
        $slice = mb_substr($text, $start, $length);

        return ($start > 0 ? '…' : '') . $slice . ($start + $length < mb_strlen($text) ? '…' : '');
    }
}
