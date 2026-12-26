<?php

declare(strict_types=1);

/**
 * Контроллер управления клонируемыми разделами (типами контента) в админке
 * Файл: src/Modules/Admin/AdminContentTypesController.php
 */

namespace App\Modules\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;

final class AdminContentTypesController
{
    private const RESERVED_SLUGS = [
        'admin', 'blog', 'reference', 'albums', 'photos', 'files', 'search', 'login', 'logout', 'register', 'profile', 'feed', 'sitemap', 'robots',
    ];

    public function __construct(
        private readonly Database $db,
        private readonly View $view,
        private readonly Auth $auth
    ) {}

    public function index(): string
    {
        $editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
        $editType = $editId > 0 ? $this->db->fetchOne('SELECT * FROM {ctypes} WHERE `id` = ?', [$editId]) : null;

        $types = $this->db->fetchAll(
            'SELECT t.*, (SELECT COUNT(*) FROM {ctype_items} i WHERE i.ctype_id = t.id) AS items_count
             FROM {ctypes} t
             ORDER BY t.sort_order ASC, t.id ASC'
        );

        return $this->view->render('admin/ctypes', [
            'title'     => 'Разделы сайта (Типы контента)',
            'types'     => $types,
            'editType'  => $editType,
            'csrfToken' => $this->auth->csrfToken(),
        ], 'admin/layout');
    }

    public function saveType(): void
    {
        if (!$this->auth->verifyCsrf((string)($_POST['csrf_token'] ?? ''))) {
            http_response_code(403);
            exit('Ошибка проверки CSRF-токена');
        }

        $id = (int)($_POST['id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $slug = strtolower(trim((string)($_POST['slug'] ?? ''), " /\t\n\r\0\x0B"));
        $slug = preg_replace('/[^a-z0-9_-]/', '', $slug) ?? '';
        $description = trim((string)($_POST['description'] ?? ''));
        $hasCategories = isset($_POST['has_categories']) ? 1 : 0;
        $hasComments = isset($_POST['has_comments']) ? 1 : 0;
        $hasCover = isset($_POST['has_cover']) ? 1 : 0;
        $sortOrder = (int)($_POST['sort_order'] ?? 50);
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($title === '' || $slug === '' || in_array($slug, self::RESERVED_SLUGS, true)) {
            header('Location: /admin/ctypes');
            exit;
        }

        if ($id > 0) {
            $this->db->execute(
                'UPDATE {ctypes} SET `slug`=?, `title`=?, `description`=?, `has_categories`=?, `has_comments`=?, `has_cover`=?, `sort_order`=?, `is_active`=? WHERE `id`=?',
                [$slug, $title, $description, $hasCategories, $hasComments, $hasCover, $sortOrder, $isActive, $id]
            );
        } else {
            $this->db->execute(
                'INSERT INTO {ctypes} (`slug`, `title`, `description`, `has_categories`, `has_comments`, `has_cover`, `sort_order`, `is_active`)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$slug, $title, $description, $hasCategories, $hasComments, $hasCover, $sortOrder, $isActive]
            );
            $_SESSION['menu_hint'] = ['title' => $title, 'url' => '/' . $slug];
        }
        header('Location: /admin/ctypes');
        exit;
    }

    public function deleteType(): void
    {
        if (!$this->auth->verifyCsrf((string)($_POST['csrf_token'] ?? ''))) {
            http_response_code(403);
            exit('Ошибка проверки CSRF-токена');
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $this->db->execute('DELETE FROM {ctype_items} WHERE `ctype_id` = ?', [$id]);
            $this->db->execute('DELETE FROM {ctype_categories} WHERE `ctype_id` = ?', [$id]);
            $this->db->execute('DELETE FROM {ctypes} WHERE `id` = ?', [$id]);
        }

        header('Location: /admin/ctypes');
        exit;
    }
    public function items(): string
    {
        $ctypeId = (int)($_GET['ctype_id'] ?? 0);
        $ctype = $this->db->fetchOne('SELECT * FROM {ctypes} WHERE `id` = ?', [$ctypeId]);
        if (!$ctype) {
            header('Location: /admin/ctypes');
            exit;
        }

        $items = $this->db->fetchAll(
            'SELECT i.*, c.title AS category_title
             FROM {ctype_items} i
             LEFT JOIN {ctype_categories} c ON c.id = i.category_id
             WHERE i.ctype_id = ?
             ORDER BY i.published_at DESC, i.id DESC',
            [$ctypeId]
        );

        return $this->view->render('admin/ctype_items', [
            'title'     => $ctype['title'] . ' — Записи',
            'ctype'     => $ctype,
            'items'     => $items,
            'csrfToken' => $this->auth->csrfToken(),
        ], 'admin/layout');
    }

    public function itemForm(): string
    {
        $ctypeId = (int)($_GET['ctype_id'] ?? 0);
        $ctype = $this->db->fetchOne('SELECT * FROM {ctypes} WHERE `id` = ?', [$ctypeId]);
        if (!$ctype) {
            header('Location: /admin/ctypes');
            exit;
        }

        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $entry = $id > 0
            ? $this->db->fetchOne('SELECT * FROM {ctype_items} WHERE `id` = ? AND `ctype_id` = ?', [$id, $ctypeId])
            : null;

        $categories = $this->db->fetchAll(
            'SELECT * FROM {ctype_categories} WHERE `ctype_id` = ? ORDER BY `sort_order` ASC, `title` ASC',
            [$ctypeId]
        );

        return $this->view->render('admin/ctype_item_form', [
            'title'      => $entry ? 'Редактировать запись' : 'Новая запись: ' . $ctype['title'],
            'ctype'      => $ctype,
            'entry'      => $entry,
            'categories' => $categories,
            'csrfToken'  => $this->auth->csrfToken(),
        ], 'admin/layout');
    }

    public function saveItem(): void
    {
        if (!$this->auth->verifyCsrf((string)($_POST['csrf_token'] ?? ''))) {
            http_response_code(403);
            exit('Ошибка проверки CSRF-токена');
        }

        $id = (int)($_POST['id'] ?? 0);
        $ctypeId = (int)($_POST['ctype_id'] ?? 0);
        $categoryId = ($_POST['category_id'] ?? '') !== '' ? (int)$_POST['category_id'] : null;
        $title = trim((string)($_POST['title'] ?? ''));
        $slug = trim((string)($_POST['slug'] ?? ''), " /\t\n\r\0\x0B");
        $excerpt = trim((string)($_POST['excerpt'] ?? ''));
        $content = (string)($_POST['content'] ?? '');
        $cover = trim((string)($_POST['cover'] ?? ''));
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($ctypeId <= 0 || $title === '' || $slug === '') {
            header('Location: /admin/ctypes');
            exit;
        }

        if ($id > 0) {
            $this->db->execute(
                'UPDATE {ctype_items} SET `category_id`=?, `slug`=?, `title`=?, `excerpt`=?, `content`=?, `cover`=?, `is_active`=? WHERE `id`=? AND `ctype_id`=?',
                [$categoryId, $slug, $title, $excerpt, $content, $cover, $isActive, $id, $ctypeId]
            );
        } else {
            $this->db->execute(
                'INSERT INTO {ctype_items} (`ctype_id`, `category_id`, `slug`, `title`, `excerpt`, `content`, `cover`, `is_active`)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$ctypeId, $categoryId, $slug, $title, $excerpt, $content, $cover, $isActive]
            );
        }

        header('Location: /admin/ctypes/items?ctype_id=' . $ctypeId);
        exit;
    }

    public function deleteItem(): void
    {
        if (!$this->auth->verifyCsrf((string)($_POST['csrf_token'] ?? ''))) {
            http_response_code(403);
            exit('Ошибка проверки CSRF-токена');
        }

        $id = (int)($_POST['id'] ?? 0);
        $ctypeId = (int)($_POST['ctype_id'] ?? 0);
        if ($id > 0) {
            $this->db->execute('DELETE FROM {ctype_items} WHERE `id` = ? AND `ctype_id` = ?', [$id, $ctypeId]);
        }

        header('Location: /admin/ctypes/items?ctype_id=' . $ctypeId);
        exit;
    }

    public function categories(): string
    {
        $ctypeId = (int)($_GET['ctype_id'] ?? 0);
        $ctype = $this->db->fetchOne('SELECT * FROM {ctypes} WHERE `id` = ?', [$ctypeId]);
        if (!$ctype) {
            header('Location: /admin/ctypes');
            exit;
        }

        $editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
        $editCat = $editId > 0
            ? $this->db->fetchOne('SELECT * FROM {ctype_categories} WHERE `id` = ? AND `ctype_id` = ?', [$editId, $ctypeId])
            : null;

        $categories = $this->db->fetchAll(
            'SELECT * FROM {ctype_categories} WHERE `ctype_id` = ? ORDER BY `sort_order` ASC, `title` ASC',
            [$ctypeId]
        );

        return $this->view->render('admin/ctype_categories', [
            'title'      => $ctype['title'] . ' — Категории',
            'ctype'      => $ctype,
            'categories' => $categories,
            'editCat'    => $editCat,
            'csrfToken'  => $this->auth->csrfToken(),
        ], 'admin/layout');
    }

    public function saveCategory(): void
    {
        if (!$this->auth->verifyCsrf((string)($_POST['csrf_token'] ?? ''))) {
            http_response_code(403);
            exit('Ошибка проверки CSRF-токена');
        }

        $id = (int)($_POST['id'] ?? 0);
        $ctypeId = (int)($_POST['ctype_id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $slug = trim((string)($_POST['slug'] ?? ''), " /\t\n\r\0\x0B");
        $description = trim((string)($_POST['description'] ?? ''));
        $sortOrder = (int)($_POST['sort_order'] ?? 50);
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($ctypeId <= 0 || $title === '' || $slug === '') {
            header('Location: /admin/ctypes');
            exit;
        }

        if ($id > 0) {
            $this->db->execute(
                'UPDATE {ctype_categories} SET `slug`=?, `title`=?, `description`=?, `sort_order`=?, `is_active`=? WHERE `id`=? AND `ctype_id`=?',
                [$slug, $title, $description, $sortOrder, $isActive, $id, $ctypeId]
            );
        } else {
            $this->db->execute(
                'INSERT INTO {ctype_categories} (`ctype_id`, `slug`, `title`, `description`, `sort_order`, `is_active`) VALUES (?, ?, ?, ?, ?, ?)',
                [$ctypeId, $slug, $title, $description, $sortOrder, $isActive]
            );
        }

        header('Location: /admin/ctypes/categories?ctype_id=' . $ctypeId);
        exit;
    }

    public function deleteCategory(): void
    {
        if (!$this->auth->verifyCsrf((string)($_POST['csrf_token'] ?? ''))) {
            http_response_code(403);
            exit('Ошибка проверки CSRF-токена');
        }

        $id = (int)($_POST['id'] ?? 0);
        $ctypeId = (int)($_POST['ctype_id'] ?? 0);
        if ($id > 0) {
            $this->db->execute('UPDATE {ctype_items} SET `category_id` = NULL WHERE `category_id` = ?', [$id]);
            $this->db->execute('DELETE FROM {ctype_categories} WHERE `id` = ? AND `ctype_id` = ?', [$id, $ctypeId]);
        }

        header('Location: /admin/ctypes/categories?ctype_id=' . $ctypeId);
        exit;
    }
}
