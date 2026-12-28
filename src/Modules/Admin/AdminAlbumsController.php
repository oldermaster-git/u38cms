<?php

declare(strict_types=1);

/**
 * Контроллер управления фотоальбомами и пакетной загрузкой фотографий и видео
 * Файл: src/Modules/Admin/AdminAlbumsController.php
 */

namespace App\Modules\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use App\Services\ImageOptimizer;

final class AdminAlbumsController
{
    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
        'video/mp4'  => 'mp4',
        'video/webm' => 'webm',
    ];

    public function __construct(
        private readonly Database $db,
        private readonly View $view,
        private readonly Auth $auth,
        private readonly ImageOptimizer $optimizer,
        private readonly string $rootDir
    ) {}

    public function index(): string
    {
        $albums = $this->db->fetchAll(
            'SELECT a.*,
                    (SELECT COUNT(*) FROM {album_photos} p WHERE p.album_id = a.id) AS photos_count
             FROM {albums} a
             ORDER BY a.sort_order ASC, a.id DESC'
        );

        return $this->view->render('admin/albums', [
            'title'     => 'Фотоальбомы',
            'albums'    => $albums,
            'csrfToken' => $this->auth->csrfToken(),
        ], 'admin/layout');
    }

    public function form(): string
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $album = $id > 0
            ? $this->db->fetchOne('SELECT * FROM {albums} WHERE `id` = ?', [$id])
            : null;

        return $this->view->render('admin/album_form', [
            'title'     => $album ? 'Редактировать альбом' : 'Новый фотоальбом',
            'album'     => $album,
            'csrfToken' => $this->auth->csrfToken(),
        ], 'admin/layout');
    }

    public function save(): void
    {
        if (!$this->auth->verifyCsrf((string)($_POST['csrf_token'] ?? ''))) {
            http_response_code(403);
            exit('Ошибка проверки CSRF-токена');
        }

        $id = (int)($_POST['id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $slug = trim((string)($_POST['slug'] ?? ''), " /\t\n\r\0\x0B");
        $description = trim((string)($_POST['description'] ?? ''));
        $cover = trim((string)($_POST['cover'] ?? ''));
        $sortOrder = (int)($_POST['sort_order'] ?? 50);
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($title === '' || $slug === '') {
            header('Location: /admin/albums/form' . ($id > 0 ? '?id=' . $id : ''));
            exit;
        }

        if ($id > 0) {
            $this->db->execute(
                'UPDATE {albums} SET `slug`=?, `title`=?, `description`=?, `cover`=?, `sort_order`=?, `is_active`=? WHERE `id`=?',
                [$slug, $title, $description, $cover, $sortOrder, $isActive, $id]
            );
        } else {
            $this->db->execute(
                'INSERT INTO {albums} (`slug`, `title`, `description`, `cover`, `sort_order`, `is_active`) VALUES (?, ?, ?, ?, ?, ?)',
                [$slug, $title, $description, $cover, $sortOrder, $isActive]
            );
            $_SESSION['menu_hint'] = ['title' => $title, 'url' => '/albums/' . $slug];
        }

        header('Location: /admin/albums');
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
            $this->db->execute('DELETE FROM {album_photos} WHERE `album_id` = ?', [$id]);
            $this->db->execute('DELETE FROM {albums} WHERE `id` = ?', [$id]);
        }

        header('Location: /admin/albums');
        exit;
    }

    public function photos(): string
    {
        $albumId = (int)($_GET['album_id'] ?? 0);
        $album = $this->db->fetchOne('SELECT * FROM {albums} WHERE `id` = ?', [$albumId]);
        if (!$album) {
            header('Location: /admin/albums');
            exit;
        }

        $editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
        $editPhoto = $editId > 0
            ? $this->db->fetchOne('SELECT * FROM {album_photos} WHERE `id` = ? AND `album_id` = ?', [$editId, $albumId])
            : null;

        $photos = $this->db->fetchAll(
            'SELECT * FROM {album_photos} WHERE `album_id` = ? ORDER BY `sort_order` ASC, `id` ASC',
            [$albumId]
        );

        return $this->view->render('admin/album_photos', [
            'title'     => 'Фотографии: ' . $album['title'],
            'album'     => $album,
            'photos'    => $photos,
            'editPhoto' => $editPhoto,
            'csrfToken' => $this->auth->csrfToken(),
        ], 'admin/layout');
    }

    public function uploadPhotos(): void
    {
        if (!$this->auth->verifyCsrf((string)($_POST['csrf_token'] ?? ''))) {
            http_response_code(403);
            exit('Ошибка проверки CSRF-токена');
        }

        $albumId = (int)($_POST['album_id'] ?? 0);
        if ($albumId <= 0 || empty($_FILES['photos']['name'][0])) {
            header('Location: /admin/albums/photos?album_id=' . $albumId);
            exit;
        }

        $dateSubDir = date('Y/m');
        $uploadsRoot = $this->rootDir . '/uploads';
        $targetDir = $uploadsRoot . '/' . $dateSubDir;
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }
        $this->ensureIndexFiles($uploadsRoot, $dateSubDir);

        $count = count($_FILES['photos']['name']);

        for ($i = 0; $i < $count; $i++) {
            if (($_FILES['photos']['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                continue;
            }
            $tmp = (string)$_FILES['photos']['tmp_name'][$i];
            $mime = mime_content_type($tmp) ?: '';
            if (!isset(self::ALLOWED_MIMES[$mime])) {
                continue;
            }

            $ext = self::ALLOWED_MIMES[$mime];
            $fileName = bin2hex(random_bytes(8)) . '.' . $ext;
            $destPath = $targetDir . '/' . $fileName;
            if (!move_uploaded_file($tmp, $destPath)) {
                continue;
            }

            if (str_starts_with($mime, 'video/')) {
                $fileUrl = '/uploads/' . $dateSubDir . '/' . $fileName;
                $w = 0;
                $h = 0;
            } else {
                $opt = $this->optimizer->process($targetDir, $fileName, $mime, $dateSubDir);
                $fileUrl = $opt['url'];
                $size = @getimagesize($destPath);
                $w = is_array($size) ? (int)($size[0] ?? 0) : 0;
                $h = is_array($size) ? (int)($size[1] ?? 0) : 0;
            }

            $origTitle = pathinfo((string)$_FILES['photos']['name'][$i], PATHINFO_FILENAME);
            $title = trim($origTitle) !== '' ? $origTitle : ('Файл ' . ($i + 1));
            $slug = $this->slugify($title);
            $this->db->execute(
                'INSERT INTO {album_photos} (`album_id`, `slug`, `title`, `description`, `file_path`, `width`, `height`, `sort_order`, `is_active`)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)',
                [$albumId, $slug, $title, '', $fileUrl, $w, $h, 50]
            );
        }

        header('Location: /admin/albums/photos?album_id=' . $albumId);
        exit;
    }

    public function savePhoto(): void
    {
        if (!$this->auth->verifyCsrf((string)($_POST['csrf_token'] ?? ''))) {
            http_response_code(403);
            exit('Ошибка проверки CSRF-токена');
        }

        $id = (int)($_POST['id'] ?? 0);
        $albumId = (int)($_POST['album_id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $slug = trim((string)($_POST['slug'] ?? ''), " /\t\n\r\0\x0B");
        $description = (string)($_POST['description'] ?? '');
        $sortOrder = (int)($_POST['sort_order'] ?? 50);
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($id > 0 && $title !== '' && $slug !== '') {
            $existing = $this->db->fetchOne(
                'SELECT `file_path` FROM {album_photos} WHERE `id` = ? AND `album_id` = ?',
                [$id, $albumId]
            );

            if ($existing && !empty($_FILES['photo_file']['name']) && ($_FILES['photo_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $tmp = (string)$_FILES['photo_file']['tmp_name'];
                $mime = mime_content_type($tmp) ?: '';
                if (isset(self::ALLOWED_MIMES[$mime])) {
                    $dateSubDir = date('Y/m');
                    $uploadsRoot = $this->rootDir . '/uploads';
                    $targetDir = $uploadsRoot . '/' . $dateSubDir;
                    if (!is_dir($targetDir)) {
                        mkdir($targetDir, 0755, true);
                    }
                    $this->ensureIndexFiles($uploadsRoot, $dateSubDir);

                    $ext = self::ALLOWED_MIMES[$mime];
                    $fileName = bin2hex(random_bytes(8)) . '.' . $ext;
                    $destPath = $targetDir . '/' . $fileName;

                    if (move_uploaded_file($tmp, $destPath)) {
                        if (str_starts_with($mime, 'video/')) {
                            $fileUrl = '/uploads/' . $dateSubDir . '/' . $fileName;
                            $w = 0;
                            $h = 0;
                        } else {
                            $opt = $this->optimizer->process($targetDir, $fileName, $mime, $dateSubDir);
                            $fileUrl = $opt['url'];
                            $size = @getimagesize($destPath);
                            $w = is_array($size) ? (int)($size[0] ?? 0) : 0;
                            $h = is_array($size) ? (int)($size[1] ?? 0) : 0;
                        }
                        if (!empty($existing['file_path']) && is_file($this->rootDir . $existing['file_path'])) {
                            @unlink($this->rootDir . $existing['file_path']);
                        }

                        $this->db->execute(
                            'UPDATE {album_photos} SET `file_path`=?, `width`=?, `height`=? WHERE `id`=? AND `album_id`=?',
                            [$fileUrl, $w, $h, $id, $albumId]
                        );
                    }
                }
            }

            $this->db->execute(
                'UPDATE {album_photos} SET `title`=?, `slug`=?, `description`=?, `sort_order`=?, `is_active`=? WHERE `id`=? AND `album_id`=?',
                [$title, $slug, $description, $sortOrder, $isActive, $id, $albumId]
            );
        }

        header('Location: /admin/albums/photos?album_id=' . $albumId);
        exit;
    }

    public function deletePhoto(): void
    {
        if (!$this->auth->verifyCsrf((string)($_POST['csrf_token'] ?? ''))) {
            http_response_code(403);
            exit('Ошибка проверки CSRF-токена');
        }

        $id = (int)($_POST['id'] ?? 0);
        $albumId = (int)($_POST['album_id'] ?? 0);
        if ($id > 0) {
            $row = $this->db->fetchOne('SELECT `file_path` FROM {album_photos} WHERE `id` = ? AND `album_id` = ?', [$id, $albumId]);
            if (!empty($row['file_path']) && is_file($this->rootDir . $row['file_path'])) {
                @unlink($this->rootDir . $row['file_path']);
            }
            $this->db->execute('DELETE FROM {album_photos} WHERE `id` = ? AND `album_id` = ?', [$id, $albumId]);
        }

        header('Location: /admin/albums/photos?album_id=' . $albumId);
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

    private function slugify(string $text): string
    {
        $map = [
            'а'=>'a','б'=>'b','в'=>'v','г'=>'g','д'=>'d','е'=>'e','ё'=>'yo','ж'=>'zh','з'=>'z','и'=>'i','й'=>'y',
            'к'=>'k','л'=>'l','м'=>'m','н'=>'n','о'=>'o','п'=>'p','р'=>'r','с'=>'s','т'=>'t','у'=>'u','ф'=>'f',
            'х'=>'kh','ц'=>'ts','ч'=>'ch','ш'=>'sh','щ'=>'shch','ъ'=>'','ы'=>'y','ь'=>'','э'=>'e','ю'=>'yu','я'=>'ya',
        ];
        $str = strtr(mb_strtolower($text), $map);
        $str = preg_replace('/[^a-z0-9]+/', '-', $str) ?? 'photo';
        return trim($str, '-') ?: 'photo';
    }
}

