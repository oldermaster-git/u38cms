<?php

declare(strict_types=1);

namespace App\Modules\Pages;

use App\Core\Database;

final class PageRepository
{
    public function __construct(private readonly Database $db) {}

    public function findBySlug(string $slug): ?Page
    {
        $row = $this->db->fetchOne('SELECT * FROM {pages} WHERE slug = ? AND is_active = 1 LIMIT 1', [$slug]);
        return $row ? Page::fromRow($row) : null;
    }

    public function findById(int $id): ?Page
    {
        $row = $this->db->fetchOne('SELECT * FROM {pages} WHERE id = ? LIMIT 1', [$id]);
        return $row ? Page::fromRow($row) : null;
    }

    /** @return list<Page> */
    public function getMenuPages(): array
    {
        $rows = $this->db->fetchAll('SELECT * FROM {pages} WHERE is_active = 1 AND in_menu = 1 ORDER BY sort_order ASC, id ASC');
        return array_map(Page::fromRow(...), $rows);
    }

    /** @return list<Page> */
    public function getAll(): array
    {
        $rows = $this->db->fetchAll('SELECT * FROM {pages} ORDER BY sort_order ASC, id ASC');
        return array_map(Page::fromRow(...), $rows);
    }

    public function create(array $data): void
    {
        $this->db->execute(
            'INSERT INTO {pages} (slug, title, description, content, in_menu, is_active, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$data['slug'], $data['title'], $data['description'], $data['content'], $data['in_menu'], $data['is_active'], $data['sort_order']]
        );
    }

    public function update(int $id, array $data): void
    {
        $this->db->execute(
            'UPDATE {pages} SET slug = ?, title = ?, description = ?, content = ?, in_menu = ?, is_active = ?, sort_order = ? WHERE id = ?',
            [$data['slug'], $data['title'], $data['description'], $data['content'], $data['in_menu'], $data['is_active'], $data['sort_order'], $id]
        );
    }

    public function delete(int $id): void
    {
        $this->db->execute('DELETE FROM {pages} WHERE id = ?', [$id]);
    }
}