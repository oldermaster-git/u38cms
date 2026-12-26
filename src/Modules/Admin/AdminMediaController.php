<?php

declare(strict_types=1);

/**
 * Контроллер управления загруженными медиафайлами в директории uploads/
 * Файл: src/Modules/Admin/AdminMediaController.php
 */

namespace App\Modules\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use App\Services\ImageOptimizer;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class AdminMediaController
{
    private const ALLOWED_EXT = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    public function __construct(
        private readonly Auth $auth,
        private readonly Database $db,
        private readonly View $view,
        private readonly ImageOptimizer $optimizer,
        private readonly string $rootDir
    ) {}

        public function optimize(): void
    {
        $this->requireAuth();
        if (!$this->auth->verifyCsrf($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Ошибка безопасности (CSRF).');
        }

        $this->optimizer->optimizeExisting($this->rootDir . '/uploads');

        header('Location: /admin/media?optimized=1');
        exit;
    }

    public function index(): string
    {
        $this->requireAuth();

        [$files, $totalSize] = $this->scanUploads();
        $usedPaths = $this->collectUsedUrls();

        foreach ($files as &$file) {
            $file['in_use'] = isset($usedPaths[$file['url']])
                || ($file['webp_url'] !== null && isset($usedPaths[$file['webp_url']]));
        }
        unset($file);

        return $this->view->render('admin/media', [
            'title'     => 'Медиаменеджер',
            'files'     => $files,
            'totalSize' => $totalSize,
            'csrf'      => $this->auth->csrfToken(),
        ], 'admin/layout');
    }

    public function delete(): void
    {
        $this->requireAuth();
        if (!$this->auth->verifyCsrf($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Ошибка безопасности (CSRF).');
        }

        $relPath = ltrim((string)($_POST['path'] ?? ''), '/');
        $uploadsRoot = realpath($this->rootDir . '/uploads');
        $targetFile = $uploadsRoot ? realpath($this->rootDir . '/' . $relPath) : false;

        if (
            $uploadsRoot !== false
            && $targetFile !== false
            && str_starts_with($targetFile, $uploadsRoot . DIRECTORY_SEPARATOR)
            && is_file($targetFile)
        ) {
            $info = pathinfo($targetFile);
            $dir = $info['dirname'] ?? '';
            $base = $info['filename'];
            $ext = $info['extension'] ?? '';

            // Удаляем основной файл, его миниатюру и WebP-копию
            $candidates = [
                $targetFile,
                $dir . '/' . $base . '-thumb.' . $ext,
                $dir . '/' . $base . '.webp',
            ];
            foreach ($candidates as $candidate) {
                if (is_file($candidate)) {
                    @unlink($candidate);
                }
            }

            if ($dir !== $uploadsRoot && is_dir($dir) && count(scandir($dir) ?: []) === 2) {
                @rmdir($dir);
            }
        }

        header('Location: /admin/media');
        exit;
    }

    /**
     * @return array{0: array<int, array<string, mixed>>, 1: int}
     */
    private function scanUploads(): array
    {
        $uploadsDir = $this->rootDir . '/uploads';
        if (!is_dir($uploadsDir)) {
            return [[], 0];
        }

        $allFiles = [];
        $totalSize = 0;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($uploadsDir, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $fileInfo) {
            if (!$fileInfo->isFile()) {
                continue;
            }
            $ext = strtolower($fileInfo->getExtension());
            if (!in_array($ext, self::ALLOWED_EXT, true)) {
                continue;
            }

            $size = $fileInfo->getSize();
            $totalSize += $size;

            $fullPath = str_replace('\\', '/', $fileInfo->getPathname());
            $base = str_replace('\\', '/', $this->rootDir);
            $relPath = ltrim(substr($fullPath, strlen($base)), '/');
            $allFiles[$relPath] = [
                'full'  => $fullPath,
                'rel'   => $relPath,
                'name'  => $fileInfo->getFilename(),
                'ext'   => $ext,
                'size'  => $size,
                'mtime' => $fileInfo->getMTime(),
            ];
        }

        $items = [];
        foreach ($allFiles as $relPath => $meta) {
            // Пропускаем миниатюры в основном списке
            if (str_contains($meta['name'], '-thumb.')) {
                continue;
            }

            $info = pathinfo($relPath);
            $dirRel = $info['dirname'] ?? '';
            $baseName = $info['filename'];

            // Если это .webp, но рядом есть исходный .jpg/.png — не дублируем строку
            if ($meta['ext'] === 'webp' && (
                isset($allFiles[$dirRel . '/' . $baseName . '.jpg'])
                || isset($allFiles[$dirRel . '/' . $baseName . '.png'])
            )) {
                continue;
            }

            $thumbRel = $dirRel . '/' . $baseName . '-thumb.' . $meta['ext'];
            $webpRel = $dirRel . '/' . $baseName . '.webp';

            $items[] = [
                'url'       => '/' . $relPath,
                'thumb_url' => isset($allFiles[$thumbRel]) ? '/' . $thumbRel : '/' . $relPath,
                'webp_url'  => ($meta['ext'] !== 'webp' && isset($allFiles[$webpRel])) ? '/' . $webpRel : null,
                'path'      => $relPath,
                'name'      => $meta['name'],
                'size'      => $meta['size'],
                'mtime'     => $meta['mtime'],
                'in_use'    => false,
            ];
        }

        usort($items, static fn(array $a, array $b): int => $b['mtime'] <=> $a['mtime']);

        return [$items, $totalSize];
    }

    /**
     * @return array<string, true>
     */
    private function collectUsedUrls(): array
    {
        $blobs = [];

        foreach ($this->db->fetchAll('SELECT `content` FROM {pages}') as $row) {
            $blobs[] = (string)$row['content'];
        }
        foreach ($this->db->fetchAll('SELECT `cover`, `excerpt`, `content` FROM {blog_posts}') as $row) {
            $blobs[] = (string)$row['cover'];
            $blobs[] = (string)$row['excerpt'];
            $blobs[] = (string)$row['content'];
        }
        foreach ($this->db->fetchAll('SELECT `content` FROM {blocks}') as $row) {
            $blobs[] = (string)$row['content'];
        }

        $used = [];
        $joined = implode("\n", $blobs);
        if (preg_match_all('#/uploads/[a-zA-Z0-9_./-]+#', $joined, $matches)) {
            foreach ($matches[0] as $url) {
                $used[$url] = true;
            }
        }

        return $used;
    }

    private function requireAuth(): void
    {
        if (!$this->auth->check()) {
            header('Location: /admin/login');
            exit;
        }
    }
}
