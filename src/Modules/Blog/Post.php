<?php
declare(strict_types=1);
namespace App\Modules\Blog;
final readonly class Post {
    public function __construct(public int $id, public int $categoryId, public string $categorySlug, public string $categoryTitle, public string $slug, public string $title, public string $description, public string $excerpt, public string $content, public string $cover, public bool $isActive, public int $views, public string $publishedAt) {}
    public static function fromRow(array $r): self { return new self((int)$r['id'], (int)$r['category_id'], (string)($r['category_slug']??''), (string)($r['category_title']??''), (string)$r['slug'], (string)$r['title'], (string)($r['description']??''), (string)($r['excerpt']??''), (string)($r['content']??''), (string)($r['cover']??''), (bool)$r['is_active'], (int)($r['views']??0), (string)($r['published_at']??'')); }
}
