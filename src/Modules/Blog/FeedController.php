<?php

declare(strict_types=1);

/**
 * Контроллер генерации RSS-ленты блога (/feed.xml)
 * Путь: src/Modules/Blog/FeedController.php
 */

namespace App\Modules\Blog;

use App\Core\Database;

class FeedController
{
    public function __construct(
        private Database $db,
        private array $config = []
    ) {}

    public function rss(): void
    {
        $posts = $this->db->fetchAll(
            "SELECT p.id, p.slug, p.title, p.description, p.excerpt, p.content, p.cover, p.published_at,
                    c.slug AS category_slug, c.title AS category_title
             FROM {blog_posts} p
             LEFT JOIN {blog_categories} c ON c.id = p.category_id
             WHERE p.is_active = 1 AND p.published_at <= NOW()
             ORDER BY p.published_at DESC
             LIMIT 20"
        );

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $baseUrl = rtrim($this->config['site_url'] ?? ($scheme . '://' . $host), '/');

        $siteTitle = $this->escapeXml((string)($this->config['site_name'] ?? 'u38 CMS'));
        $siteDesc = $this->escapeXml((string)($this->config['site_description'] ?? 'Лента публикаций'));
        $lastBuildDate = !empty($posts[0]['published_at'])
            ? date(DATE_RSS, strtotime((string)$posts[0]['published_at']))
            : date(DATE_RSS);

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: application/rss+xml; charset=utf-8');

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<rss version="2.0" xmlns:atom="http://w3.org">' . "\n";
        echo "<channel>\n";
        echo "  <title>{$siteTitle}</title>\n";
        echo "  <link>{$baseUrl}/</link>\n";
        echo "  <description>{$siteDesc}</description>\n";
        echo "  <language>ru</language>\n";
        echo "  <lastBuildDate>{$lastBuildDate}</lastBuildDate>\n";
        echo "  <atom:link href=\"{$baseUrl}/feed.xml\" rel=\"self\" type=\"application/rss+xml\" />\n";

        foreach ($posts as $post) {
            $categorySlug = !empty($post['category_slug']) ? (string)$post['category_slug'] : 'uncategorized';
            $postUrl = $baseUrl . '/blog/' . rawurlencode($categorySlug) . '/' . rawurlencode((string)$post['slug']);

            $title = $this->escapeXml((string)$post['title']);
            $excerpt = trim(strip_tags((string)($post['excerpt'] ?? '')));
            $rawSummary = $excerpt !== ''
                ? $excerpt
                : (trim((string)($post['description'] ?? '')) !== ''
                    ? (string)$post['description']
                    : mb_substr(trim(strip_tags((string)$post['content'])), 0, 300) . '...');
            $description = $this->escapeXml($rawSummary);
            $pubDate = date(DATE_RSS, strtotime((string)$post['published_at']));

            echo "  <item>\n";
            echo "    <title>{$title}</title>\n";
            echo "    <link>{$postUrl}</link>\n";
            echo "    <guid isPermaLink=\"true\">{$postUrl}</guid>\n";
            echo "    <pubDate>{$pubDate}</pubDate>\n";
            if (!empty($post['category_title'])) {
                echo "    <category>" . $this->escapeXml((string)$post['category_title']) . "</category>\n";
            }
            if (!empty($post['cover'])) {
                $coverPath = (string)$post['cover'];
                $coverUrl = str_starts_with($coverPath, 'http')
                    ? $coverPath
                    : $baseUrl . '/' . ltrim($coverPath, '/');
                $mime = match (strtolower(pathinfo($coverPath, PATHINFO_EXTENSION))) {
                    'png' => 'image/png',
                    'webp' => 'image/webp',
                    'gif' => 'image/gif',
                    default => 'image/jpeg',
                };
                echo "    <enclosure url=\"" . $this->escapeXml($coverUrl) . "\" type=\"{$mime}\" />\n";
            }
            echo "    <description>{$description}</description>\n";
            echo "  </item>\n";
        }

        echo "</channel>\n";
        echo '</rss>';
        exit;
    }

    public function index(): void
    {
        $this->rss();
    }

    private function escapeXml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
