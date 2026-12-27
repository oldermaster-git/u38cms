<?php

declare(strict_types=1);

/**
 * Контроллер управления статьями (статьи и разделы 2 уровней) в панели администратора
 * Файл: src/Modules/Admin/AdminReferenceController.php
 */

namespace App\Modules\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use App\Modules\Reference\ReferenceRepository;

final class AdminReferenceController
{
    public function __construct(
        private readonly Database $db,
        private readonly View $view,
        private readonly Auth $auth,
        private readonly ReferenceRepository $repo
    ) {}

    public function index(): string
    {
        $catId = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
        $q = trim((string)($_GET['q'] ?? ''));

        $where = [];
        $params = [];

        if ($catId > 0) {
            $where[] = '(a.category_id = ? OR c.parent_id = ?)';
            $params[] = $catId;
            $params[] = $catId;
        }
        if ($q !== '') {
            $where[] = '(a.title LIKE ? OR a.slug LIKE ?)';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }

        $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $countRow = $this->db->fetchOne(
            "SELECT COUNT(*) AS cnt
             FROM {reference_articles} a
             LEFT JOIN {reference_categories} c ON c.id = a.category_id
             {$whereSql}",
            $params
        );
        $totalItems = (int)($countRow['cnt'] ?? 0);
        $perPage = 25;
        $totalPages = max(1, (int)ceil($totalItems / $perPage));
        $page = max(1, min($totalPages, (int)($_GET['page'] ?? 1)));
        $offset = ($page - 1) * $perPage;

        $articles = $this->db->fetchAll(
            "SELECT a.*, c.title AS category_title, p.title AS parent_title
             FROM {reference_articles} a
             LEFT JOIN {reference_categories} c ON c.id = a.category_id
             LEFT JOIN {reference_categories} p ON p.id = c.parent_id
             {$whereSql}
             ORDER BY a.id DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        return $this->view->render('admin/reference', [
            'title'       => 'Статьи',
            'articles'    => $articles,
            'tree'        => $this->repo->getCategoryTree(false),
            'filterCat'   => $catId,
            'filterQuery' => $q,
            'page'        => $page,
            'totalPages'  => $totalPages,
            'totalItems'  => $totalItems,
            'csrfToken'   => $this->auth->csrfToken(),
        ], 'admin/layout');
    }

    public function form(): string
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $article = $id > 0
            ? $this->db->fetchOne('SELECT * FROM {reference_articles} WHERE `id` = ?', [$id])
            : null;

        return $this->view->render('admin/reference_form', [
            'title'      => $article ? 'Редактировать статью' : 'Новая статья',
            'article'    => $article,
            'tree'       => $this->repo->getCategoryTree(false),
            'csrfToken'  => $this->auth->csrfToken(),
        ], 'admin/layout');
    }

    public function save(): void
    {
        if (!$this->auth->verifyCsrf((string)($_POST['csrf_token'] ?? ''))) {
            http_response_code(403);
            exit('Ошибка проверки CSRF-токена');
        }

        $id = (int)($_POST['id'] ?? 0);
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $slug = trim((string)($_POST['slug'] ?? ''), " /\t\n\r\0\x0B");
        if (str_ends_with($slug, '.html')) {
            $slug = substr($slug, 0, -5);
        }
        $description = trim((string)($_POST['description'] ?? ''));
        $excerpt = trim((string)($_POST['excerpt'] ?? ''));
        $content = (string)($_POST['content'] ?? '');
        $cover = trim((string)($_POST['cover'] ?? ''));
        $sortOrder = (int)($_POST['sort_order'] ?? 50);
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($title === '' || $slug === '' || $categoryId <= 0) {
            header('Location: /admin/reference/form' . ($id > 0 ? '?id=' . $id : ''));
            exit;
        }

        if ($id > 0) {
            $this->db->execute(
                'UPDATE {reference_articles}
                 SET `category_id`=?, `slug`=?, `title`=?, `description`=?, `excerpt`=?, `content`=?, `cover`=?, `sort_order`=?, `is_active`=?
                 WHERE `id`=?',
                [$categoryId, $slug, $title, $description, $excerpt, $content, $cover, $sortOrder, $isActive, $id]
            );
        } else {
            $authorId = $_SESSION['u38_user_id'] ?? null;
            $this->db->execute(
                'INSERT INTO {reference_articles} (`category_id`, `author_id`, `slug`, `title`, `description`, `excerpt`, `content`, `cover`, `sort_order`, `is_active`)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$categoryId, $authorId, $slug, $title, $description, $excerpt, $content, $cover, $sortOrder, $isActive]
            );
        }

        header('Location: /admin/reference');
        exit;
    }

    public function delete(): void
    {
        if (!$this->auth->verifyCsrf((string)($_POST['csrf_token'] ?? ''))) {
            http_response_code(403);
            exit('Ошибка проверки CSRF-токена');
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $this->db->execute('DELETE FROM {reference_articles} WHERE `id` = ?', [$id]);
        }

        header('Location: /admin/reference');
        exit;
    }

    public function categories(): string
    {
        $editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
        $editCat = $editId > 0
            ? $this->db->fetchOne('SELECT * FROM {reference_categories} WHERE `id` = ?', [$editId])
            : null;

        $tree = $this->repo->getCategoryTree(false);

        return $this->view->render('admin/reference_categories', [
            'title'     => 'Разделы статей',
            'tree'      => $tree,
            'editCat'   => $editCat,
            'csrfToken' => $this->auth->csrfToken(),
        ], 'admin/layout');
    }

    public function saveCategory(): void
    {
        if (!$this->auth->verifyCsrf((string)($_POST['csrf_token'] ?? ''))) {
            http_response_code(403);
            exit('Ошибка проверки CSRF-токена');
        }

        $id = (int)($_POST['id'] ?? 0);
        $parentId = ($_POST['parent_id'] ?? '') !== '' ? (int)$_POST['parent_id'] : null;
        $title = trim((string)($_POST['title'] ?? ''));
        $slug = trim((string)($_POST['slug'] ?? ''), " /\t\n\r\0\x0B");
        $description = trim((string)($_POST['description'] ?? ''));
        $sortOrder = (int)($_POST['sort_order'] ?? 50);
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($title === '' || $slug === '') {
            header('Location: /admin/reference/categories');
            exit;
        }

        if ($parentId !== null) {
            $parent = $this->db->fetchOne('SELECT `parent_id` FROM {reference_categories} WHERE `id` = ?', [$parentId]);
            if (!$parent || $parent['parent_id'] !== null || $parentId === $id) {
                $parentId = null;
            }
        }

        if ($id > 0) {
            $this->db->execute(
                'UPDATE {reference_categories} SET `parent_id`=?, `slug`=?, `title`=?, `description`=?, `sort_order`=?, `is_active`=? WHERE `id`=?',
                [$parentId, $slug, $title, $description, $sortOrder, $isActive, $id]
            );
        } else {
            $this->db->execute(
                'INSERT INTO {reference_categories} (`parent_id`, `slug`, `title`, `description`, `sort_order`, `is_active`) VALUES (?, ?, ?, ?, ?, ?)',
                [$parentId, $slug, $title, $description, $sortOrder, $isActive]
            );
            $parentSlug = '';
            if ($parentId !== null && $parentId > 0) {
                $pRow = $this->db->fetchOne('SELECT `slug` FROM {reference_categories} WHERE `id` = ?', [$parentId]);
                $parentSlug = (string)($pRow['slug'] ?? '');
            }
            $refUrl = $parentSlug !== '' ? '/reference/' . $parentSlug . '/' . $slug : '/reference/' . $slug;
            $_SESSION['menu_hint'] = ['title' => $title, 'url' => $refUrl];
        }

        header('Location: /admin/reference/categories');
        exit;
    }

    public function deleteCategory(): void
    {
        if (!$this->auth->verifyCsrf((string)($_POST['csrf_token'] ?? ''))) {
            http_response_code(403);
            exit('Ошибка проверки CSRF-токена');
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $this->db->execute('UPDATE {reference_categories} SET `parent_id` = NULL WHERE `parent_id` = ?', [$id]);
            $this->db->execute('DELETE FROM {reference_categories} WHERE `id` = ?', [$id]);
        }

        header('Location: /admin/reference/categories');
        exit;
    }
}
