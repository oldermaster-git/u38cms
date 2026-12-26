<?php

declare(strict_types=1);

/**
 * Контроллер управления каталогом файлов и категориями в панели администратора
 * Файл: src/Modules/Admin/AdminFilesController.php
 */

namespace App\Modules\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;

final class AdminFilesController
{
    private const ALLOWED_EXT = [
        'zip', 'rar', '7z', 'tar', 'gz',
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'txt', 'md', 'epub', 'fb2',
        'jpg', 'jpeg', 'png', 'webp', 'svg', 'mp3', 'mp4',
    ];

    public function __construct(
        private readonly Database $db,
        private readonly View $view,
        private readonly Auth $auth,
        private readonly string $rootDir
    ) {}

    public function index(): string
    {
        $files = $this->db->fetchAll(
            'SELECT f.*, c.title AS category_title
             FROM {files} f
             LEFT JOIN {file_categories} c ON c.id = f.category_id
             ORDER BY f.id DESC'
        );

        return $this->view->render('admin/files', [
            'title'     => 'Каталог файлов',
            'files'     => $files,
            'csrfToken' => $this->auth->csrfToken(),
        ], 'admin/layout');
    }

    public function form(): string
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $item = $id > 0
            ? $this->db->fetchOne('SELECT * FROM {files} WHERE `id` = ?', [$id])
            : null;

        $categories = $this->db->fetchAll('SELECT * FROM {file_categories} ORDER BY `sort_order` ASC, `title` ASC');

        return $this->view->render('admin/file_form', [
            'title'      => $item ? 'Редактировать файл' : 'Добавить файл',
            'item'       => $item,
            'categories' => $categories,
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
        $existing = $id > 0 ? $this->db->fetchOne('SELECT * FROM {files} WHERE `id` = ?', [$id]) : null;

        $categoryId = (int)($_POST['category_id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $slug = trim((string)($_POST['slug'] ?? ''), " /\t\n\r\0\x0B");
        $excerpt = trim((string)($_POST['excerpt'] ?? ''));
        $description = (string)($_POST['description'] ?? '');
        $externalUrl = trim((string)($_POST['external_url'] ?? ''));
        $version = trim((string)($_POST['version'] ?? ''));
        $sortOrder = (int)($_POST['sort_order'] ?? 50);
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($title === '' || $slug === '' || $categoryId <= 0) {
            header('Location: /admin/files/form' . ($id > 0 ? '?id=' . $id : ''));
            exit;
        }

        $filePath = (string)($existing['file_path'] ?? '');
        $fileName = (string)($existing['file_name'] ?? '');
        $fileExt  = (string)($existing['file_ext'] ?? '');
        $fileSize = (int)($existing['file_size'] ?? 0);

        $uploadErr = $_FILES['upload_file']['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($uploadErr !== UPLOAD_ERR_NO_FILE) {
            if ($uploadErr !== UPLOAD_ERR_OK) {
                $errMap = [
                    UPLOAD_ERR_INI_SIZE   => 'Размер файла превышает лимит upload_max_filesize в настройках PHP (' . ini_get('upload_max_filesize') . ', post_max_size=' . ini_get('post_max_size') . ').',
                    UPLOAD_ERR_FORM_SIZE  => 'Размер файла превышает допустимый лимит формы.',
                    UPLOAD_ERR_PARTIAL    => 'Файл был загружен только частично.',
                    UPLOAD_ERR_NO_TMP_DIR => 'На сервере отсутствует временная папка для загрузки.',
                    UPLOAD_ERR_CANT_WRITE => 'Не удалось записать файл на диск сервера.',
                ];
                exit('Ошибка загрузки файла: ' . ($errMap[$uploadErr] ?? 'код ошибки ' . $uploadErr));
            }

            $origName = basename((string)$_FILES['upload_file']['name']);
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!in_array($ext, self::ALLOWED_EXT, true)) {
                exit('Ошибка: расширение .' . htmlspecialchars($ext) . ' запрещено к загрузке. Упакуйте файл в ZIP-архив.');
            }

            $relSubDir = 'files/' . date('Y/m');
            $subDir = '/uploads/' . $relSubDir;
            $uploadsRoot = $this->rootDir . '/uploads';
            $targetDir = $this->rootDir . $subDir;
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }
            $this->ensureIndexFiles($uploadsRoot, $relSubDir);

            $storedName = bin2hex(random_bytes(8)) . '.' . $ext;
            if (!move_uploaded_file((string)$_FILES['upload_file']['tmp_name'], $targetDir . '/' . $storedName)) {
                exit('Ошибка: не удалось переместить загруженный файл в ' . htmlspecialchars($subDir));
            }

            if ($filePath !== '' && is_file($this->rootDir . $filePath)) {
                @unlink($this->rootDir . $filePath);
            }
            $filePath = $subDir . '/' . $storedName;
            $fileName = $origName;
            $fileExt  = $ext;
            $fileSize = (int)($_FILES['upload_file']['size'] ?? 0);
        } elseif ($externalUrl !== '' && $fileExt === '') {
            $urlExt = strtolower(pathinfo((string)parse_url($externalUrl, PHP_URL_PATH), PATHINFO_EXTENSION));
            if ($urlExt !== '' && strlen($urlExt) <= 10) {
                $fileExt = $urlExt;
            }
        }

        if ($id > 0) {
            $this->db->execute(
                'UPDATE {files}
                 SET `category_id`=?, `slug`=?, `title`=?, `excerpt`=?, `description`=?, `file_path`=?, `external_url`=?, `file_name`=?, `file_ext`=?, `file_size`=?, `version`=?, `sort_order`=?, `is_active`=?
                 WHERE `id`=?',
                [$categoryId, $slug, $title, $excerpt, $description, $filePath, $externalUrl, $fileName, $fileExt, $fileSize, $version, $sortOrder, $isActive, $id]
            );
        } else {
            $this->db->execute(
                'INSERT INTO {files} (`category_id`, `slug`, `title`, `excerpt`, `description`, `file_path`, `external_url`, `file_name`, `file_ext`, `file_size`, `version`, `sort_order`, `is_active`)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$categoryId, $slug, $title, $excerpt, $description, $filePath, $externalUrl, $fileName, $fileExt, $fileSize, $version, $sortOrder, $isActive]
            );
        }

        header('Location: /admin/files');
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
            $row = $this->db->fetchOne('SELECT `file_path` FROM {files} WHERE `id` = ?', [$id]);
            if (!empty($row['file_path']) && is_file($this->rootDir . $row['file_path'])) {
                @unlink($this->rootDir . $row['file_path']);
            }
            $this->db->execute('DELETE FROM {files} WHERE `id` = ?', [$id]);
        }

        header('Location: /admin/files');
        exit;
    }

    public function categories(): string
    {
        $editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
        $editCat = $editId > 0
            ? $this->db->fetchOne('SELECT * FROM {file_categories} WHERE `id` = ?', [$editId])
            : null;

        $categories = $this->db->fetchAll('SELECT * FROM {file_categories} ORDER BY `sort_order` ASC, `title` ASC');

        return $this->view->render('admin/file_categories', [
            'title'      => 'Категории файлов',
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
        $title = trim((string)($_POST['title'] ?? ''));
        $slug = trim((string)($_POST['slug'] ?? ''), " /\t\n\r\0\x0B");
        $description = trim((string)($_POST['description'] ?? ''));
        $sortOrder = (int)($_POST['sort_order'] ?? 50);
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($title === '' || $slug === '') {
            header('Location: /admin/files/categories');
            exit;
        }

        if ($id > 0) {
            $this->db->execute(
                'UPDATE {file_categories} SET `slug`=?, `title`=?, `description`=?, `sort_order`=?, `is_active`=? WHERE `id`=?',
                [$slug, $title, $description, $sortOrder, $isActive, $id]
            );
        } else {
            $this->db->execute(
                'INSERT INTO {file_categories} (`slug`, `title`, `description`, `sort_order`, `is_active`) VALUES (?, ?, ?, ?, ?)',
                [$slug, $title, $description, $sortOrder, $isActive]
            );
        }

        header('Location: /admin/files/categories');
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
            $this->db->execute('DELETE FROM {file_categories} WHERE `id` = ?', [$id]);
        }

        header('Location: /admin/files/categories');
        exit;
    }

    private function ensureIndexFiles(string $uploadsRoot, string $subDir): void
    {
        $current = $uploadsRoot;
        if (is_dir($current) && !is_file($current . '/index.html')) {
            @file_put_contents($current . '/index.html', '');
        }

        foreach (explode('/', trim($subDir, '/')) as $part) {
            if ($part === '') {
                continue;
            }
            $current .= '/' . $part;
            if (is_dir($current) && !is_file($current . '/index.html')) {
                @file_put_contents($current . '/index.html', '');
            }
        }
    }
}
