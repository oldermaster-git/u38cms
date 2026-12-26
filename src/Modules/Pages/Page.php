<?php

declare(strict_types=1);

namespace App\Modules\Pages;

final readonly class Page
{
    public function __construct(
        public int $id,
        public string $slug,
        public string $title,
        public string $description,
        public string $content,
        public bool $inMenu,
        public bool $isActive,
        public int $sortOrder
    ) {}

    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) $row['id'],
            slug: (string) $row['slug'],
            title: (string) $row['title'],
            description: (string) ($row['description'] ?? ''),
            content: (string) ($row['content'] ?? ''),
            inMenu: (bool) $row['in_menu'],
            isActive: (bool) $row['is_active'],
            sortOrder: (int) $row['sort_order']
        );
    }
}