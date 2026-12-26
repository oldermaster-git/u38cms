<?php

declare(strict_types=1);

/**
 * Сервис управления и построения дерева навигационного меню (верхнее, нижнее, боковое)
 * Файл: src/Modules/Menu/MenuService.php
 */

namespace App\Modules\Menu;

use App\Core\Database;

final class MenuService
{
    public const LOCATIONS = [
        'header'  => 'Верхнее меню',
        'footer'  => 'Нижнее меню',
        'sidebar' => 'Боковое меню',
    ];

    public function __construct(
        private readonly Database $db
    ) {}

    public function normalizeLocation(?string $location): string
    {
        return isset(self::LOCATIONS[(string)$location]) ? (string)$location : 'header';
    }

    /**
     * Возвращает активное дерево меню для указанной области ('header', 'footer', 'sidebar')
     *
     * @return array<int, array<string, mixed>>
     */
    public function getTree(string $currentUri = '/', string $location = 'header'): array
    {
        $loc = $this->normalizeLocation($location);
        $rows = $this->db->fetchAll(
            'SELECT `id`, `parent_id`, `title`, `url`, `sort_order`, `target_blank`
             FROM {menu_items}
             WHERE `is_active` = 1 AND `location` = ?
             ORDER BY `sort_order` ASC, `id` ASC',
            [$loc]
        );

        return $this->buildTree($rows, null, $currentUri);
    }

    /**
     * Возвращает плоский список пунктов выбранной области с отступами для админки и <select>
     *
     * @return array<int, array<string, mixed>>
     */
    public function getFlatList(?int $excludeId = null, string $location = 'header'): array
    {
        $loc = $this->normalizeLocation($location);
        $rows = $this->db->fetchAll(
            'SELECT * FROM {menu_items} WHERE `location` = ? ORDER BY `sort_order` ASC, `id` ASC',
            [$loc]
        );

        $result = [];
        $this->flatten($rows, null, 0, $excludeId, $result);

        return $result;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private function buildTree(array $rows, ?int $parentId, string $currentUri): array
    {
        $branch = [];
        $cleanUri = strtok($currentUri, '?') ?: '/';

        foreach ($rows as $row) {
            $rowParent = $row['parent_id'] !== null ? (int)$row['parent_id'] : null;
            if ($rowParent !== $parentId) {
                continue;
            }

            $id = (int)$row['id'];
            $children = $this->buildTree($rows, $id, $cleanUri);
            $isActive = ($row['url'] === $cleanUri)
                || ($row['url'] !== '/' && str_starts_with($cleanUri, rtrim((string)$row['url'], '/') . '/'));

            foreach ($children as $child) {
                if ($child['active']) {
                    $isActive = true;
                    break;
                }
            }

            $branch[] = [
                'id'           => $id,
                'title'        => (string)$row['title'],
                'url'          => (string)$row['url'],
                'target_blank' => (bool)$row['target_blank'],
                'active'       => $isActive,
                'children'     => $children,
            ];
        }

        return $branch;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @param array<int, array<string, mixed>> $result
     */
    private function flatten(array $rows, ?int $parentId, int $depth, ?int $excludeId, array &$result): void
    {
        foreach ($rows as $row) {
            $id = (int)$row['id'];
            $rowParent = $row['parent_id'] !== null ? (int)$row['parent_id'] : null;

            if ($rowParent !== $parentId || $id === $excludeId) {
                continue;
            }

            $row['depth'] = $depth;
            $result[] = $row;
            $this->flatten($rows, $id, $depth + 1, $excludeId, $result);
        }
    }
}
