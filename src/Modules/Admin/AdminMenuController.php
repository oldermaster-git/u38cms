<?php

declare(strict_types=1);

/**
 * Контроллер управления пунктами навигационного меню (верхнее, нижнее, боковое)
 * Файл: src/Modules/Admin/AdminMenuController.php
 */

namespace App\Modules\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use App\Modules\Menu\MenuService;

final class AdminMenuController
{
    public function __construct(
        private readonly Database $db,
        private readonly View $view,
        private readonly Auth $auth,
        private readonly MenuService $menuService
    ) {}

    public function index(): string
    {
        $location = $this->menuService->normalizeLocation($_GET['location'] ?? 'header');

        return $this->view->render('admin/menu', [
            'title'      => 'Навигационное меню',
            'locations'  => MenuService::LOCATIONS,
            'currentLoc' => $location,
            'items'      => $this->menuService->getFlatList(null, $location),
            'csrfToken'  => $this->auth->csrfToken(),
        ], 'admin/layout');
    }

    public function form(): string
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $item = $id > 0
            ? $this->db->fetchOne('SELECT * FROM {menu_items} WHERE `id` = ?', [$id])
            : null;

        if ($item === null && (!empty($_GET['url']) || !empty($_GET['title']))) {
            $item = [
                'id'         => 0,
                'location'   => 'header',
                'parent_id'  => 0,
                'title'      => trim((string)($_GET['title'] ?? '')),
                'url'        => trim((string)($_GET['url'] ?? '')),
                'sort_order' => 50,
                'is_active'  => 1,
                'open_new'   => 0,
            ];
        }

        $location = $this->menuService->normalizeLocation($item['location'] ?? ($_GET['location'] ?? 'header'));
        $excludeId = $id > 0 ? $id : null;

        $parentsByLoc = [];
        foreach (array_keys(MenuService::LOCATIONS) as $locKey) {
            $parentsByLoc[$locKey] = array_map(
                static fn(array $row): array => [
                    'id'    => (int)$row['id'],
                    'label' => str_repeat('— ', (int)$row['depth']) . (string)$row['title'],
                ],
                $this->menuService->getFlatList($excludeId, $locKey)
            );
        }

        return $this->view->render('admin/menu_form', [
            'title'        => $item ? 'Редактировать пункт меню' : 'Новый пункт меню',
            'item'         => $item,
            'locations'    => MenuService::LOCATIONS,
            'currentLoc'   => $location,
            'parentsByLoc' => $parentsByLoc,
            'pages'        => $this->db->fetchAll('SELECT `title`, `slug` FROM {pages} ORDER BY `title` ASC'),
            'categories'   => $this->db->fetchAll('SELECT `title`, `slug` FROM {blog_categories} ORDER BY `title` ASC'),
            'albums'     => $this->db->fetchAll('SELECT `title`, `slug` FROM {albums} WHERE `is_active` = 1 ORDER BY `sort_order` ASC, `title` ASC'),
            'fileCats'   => $this->db->fetchAll('SELECT `title`, `slug` FROM {file_categories} WHERE `is_active` = 1 ORDER BY `sort_order` ASC, `title` ASC'),
            'csrfToken'    => $this->auth->csrfToken(),
        ], 'admin/layout');
    }

    public function save(): void
    {
        if (!$this->auth->verifyCsrf((string)($_POST['csrf_token'] ?? ''))) {
            http_response_code(403);
            exit('Ошибка проверки CSRF-токена');
        }

        $id = (int)($_POST['id'] ?? 0);
        $location = $this->menuService->normalizeLocation($_POST['location'] ?? 'header');
        $parentId = ($_POST['parent_id'] ?? '') !== '' ? (int)$_POST['parent_id'] : null;
        $title = trim((string)($_POST['title'] ?? ''));
        $url = trim((string)($_POST['url'] ?? ''));
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $targetBlank = isset($_POST['target_blank']) ? 1 : 0;

        if ($title === '' || $url === '') {
            $query = $id > 0 ? "?id={$id}" : "?location={$location}";
            header('Location: /admin/menu/form' . $query);
            exit;
        }

        if ($parentId !== null) {
            $parent = $this->db->fetchOne('SELECT `location` FROM {menu_items} WHERE `id` = ?', [$parentId]);
            if (!$parent || $parent['location'] !== $location) {
                $parentId = null;
            }
        }

        if ($id > 0) {
            $parentId = ($parentId === $id) ? null : $parentId;
            $this->db->execute(
                'UPDATE {menu_items}
                 SET `location` = ?, `parent_id` = ?, `title` = ?, `url` = ?, `sort_order` = ?, `is_active` = ?, `target_blank` = ?
                 WHERE `id` = ?',
                [$location, $parentId, $title, $url, $sortOrder, $isActive, $targetBlank, $id]
            );
        } else {
            $this->db->execute(
                'INSERT INTO {menu_items} (`location`, `parent_id`, `title`, `url`, `sort_order`, `is_active`, `target_blank`)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$location, $parentId, $title, $url, $sortOrder, $isActive, $targetBlank]
            );
        }

        header('Location: /admin/menu?location=' . $location);
        exit;
    }

    public function delete(): void
    {
        if (!$this->auth->verifyCsrf((string)($_POST['csrf_token'] ?? ''))) {
            http_response_code(403);
            exit('Ошибка проверки CSRF-токена');
        }

        $id = (int)($_POST['id'] ?? 0);
        $location = $this->menuService->normalizeLocation($_POST['location'] ?? 'header');

        if ($id > 0) {
            $this->db->execute('DELETE FROM {menu_items} WHERE `id` = ?', [$id]);
        }

        header('Location: /admin/menu?location=' . $location);
        exit;
    }
}
