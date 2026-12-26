<?php
declare(strict_types=1);
namespace App\Modules\Blog;
final readonly class Category {
    public function __construct(public int $id, public string $slug, public string $title, public string $description, public int $sortOrder) {}
    public static function fromRow(array $r): self { return new self((int)$r['id'], (string)$r['slug'], (string)$r['title'], (string)($r['description']??''), (int)$r['sort_order']); }
}
