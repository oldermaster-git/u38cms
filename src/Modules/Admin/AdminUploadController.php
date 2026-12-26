<?php

declare(strict_types=1);

/**
 * Контроллер загрузки и оптимизации изображений из админ-панели
 * Файл: src/Modules/Admin/AdminUploadController.php
 */

namespace App\Modules\Admin;

use App\Core\Auth;
use App\Services\ImageOptimizer;

final class AdminUploadController
{
    private const MAX_SIZE = 10 * 1024 * 1024;
    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];

    public function __construct(
        private readonly Auth $auth,
        private readonly ImageOptimizer $optimizer,
        private readonly string $rootDir
    ) {}

    public function image(): never
    {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->auth->check()) {
            $this->jsonError('Необходима авторизация', 403);
        }

        if (!$this->auth->verifyCsrf($_POST['csrf'] ?? null)) {
            $this->jsonError('Ошибка безопасности (CSRF)', 403);
        }

        if (empty($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $this->jsonError('Файл не загружен или повреждён');
        }

        $file = $_FILES['image'];
        if ($file['size'] > self::MAX_SIZE) {
            $this->jsonError('Размер файла превышает 10 МБ');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!isset(self::ALLOWED_MIMES[$mime])) {
            $this->jsonError('Допустимы только картинки JPG, PNG, GIF и WebP');
        }

        $ext = self::ALLOWED_MIMES[$mime];
        $subDir = date('Y/m');
        $uploadsRoot = $this->rootDir . '/uploads';
        $targetDir = $uploadsRoot . '/' . $subDir;

        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) {
            $this->jsonError('Не удалось создать папку для загрузки');
        }

        $this->ensureIndexFiles($uploadsRoot, $subDir);

        $customName = trim((string)($_POST['custom_name'] ?? ''));
        $keepName = !empty($_POST['keep_name']);
        $rawBase = $customName !== '' ? pathinfo($customName, PATHINFO_FILENAME) : ($keepName ? pathinfo((string)($file['name'] ?? ''), PATHINFO_FILENAME) : '');
        $slugBase = $this->slugifyFilename($rawBase);

        if ($slugBase !== '') {
            $filename = $slugBase . '.' . $ext;
            $counter = 2;
            while (file_exists($targetDir . '/' . $filename)) {
                $filename = $slugBase . '-' . $counter . '.' . $ext;
                $counter++;
            }
        } else {
            $filename = bin2hex(random_bytes(8)) . '.' . $ext;
        }

        $targetPath = $targetDir . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            $this->jsonError('Ошибка сохранения файла на сервере');
        }

        $result = $this->optimizer->process($targetDir, $filename, $mime, $subDir);

        echo json_encode([
            'ok'        => true,
            'url'       => $result['url'],
            'thumb_url' => $result['thumb_url'],
            'webp_url'  => $result['webp_url'],
            'width'     => $result['width'] ?? 0,
            'height'    => $result['height'] ?? 0,
            'name'      => $filename,
        ], JSON_UNESCAPED_SLASHES);
        exit;
    }

    private function slugifyFilename(string $name): string
    {
        $name = mb_strtolower(trim($name), 'UTF-8');
        if ($name === '') return '';
        $map = ['а'=>'a','б'=>'b','в'=>'v','г'=>'g','д'=>'d','е'=>'e','ё'=>'yo','ж'=>'zh','з'=>'z','и'=>'i','й'=>'y','к'=>'k','л'=>'l','м'=>'m','н'=>'n','о'=>'o','п'=>'p','р'=>'r','с'=>'s','т'=>'t','у'=>'u','ф'=>'f','х'=>'h','ц'=>'ts','ч'=>'ch','ш'=>'sh','щ'=>'sch','ъ'=>'','ы'=>'y','ь'=>'','э'=>'e','ю'=>'yu','я'=>'ya'];
        $name = preg_replace('/[^a-z0-9_-]+/', '-', strtr($name, $map)) ?? '';
        return mb_substr(trim($name, '-_'), 0, 80);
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

    private function jsonError(string $message, int $code = 400): never
    {
        http_response_code($code);
        echo json_encode(['ok' => false, 'error' => $message], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
