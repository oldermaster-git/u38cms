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
    private const ALLOWED_EXT = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];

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
        $this->fixMissingImageDimensions();

        header('Location: /admin/media?optimized=1');
        exit;
    }

    public function listJson(): never
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!$this->auth->check()) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Auth required']);
            exit;
        }
        [$files] = $this->scanUploads();
        $out = [];
        foreach ($files as $f) {
            $fullFile = $this->rootDir . $f['url'];
            if (str_ends_with(strtolower($f['url']), '.svg')) {
                $sz = array(240, 80);
                $svgRaw = @file_get_contents($fullFile);
                if (is_string($svgRaw) && preg_match('/<svg[^>]*\bwidth=["\']?(\d+)/i', $svgRaw, $mw) && preg_match('/<svg[^>]*\bheight=["\']?(\d+)/i', $svgRaw, $mh)) {
                    $sz = [(int)$mw[1], (int)$mh[1]];
                }
            } else {
                $sz = @getimagesize($fullFile) ?: array(0, 0);
            }
            $out[] = [
                'url'       => $f['url'],
                'thumb_url' => $f['thumb_url'],
                'name'      => $f['name'],
                'width'     => (int)$sz[0],
                'height'    => (int)$sz[1],
            ];
        }
        echo json_encode(['ok' => true, 'files' => $out], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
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

    private function fixMissingImageDimensions(): void
    {
        $root = $this->rootDir;
        $fixer = static function (string $html) use ($root): string {
            if ($html === '' || stripos($html, '<img') === false) return $html;
            return (string)preg_replace_callback('/<img\b[^>]*>/i', static function (array $m) use ($root): string {
                $tag = $m[0];
                if (stripos($tag, 'width=') !== false) return $tag;
                if (preg_match('/\bsrc=["\'](\/uploads\/[^"\']+)["\']/i', $tag, $srcMatch)) {
                    $file = $root . rawurldecode($srcMatch[1]);
                    if (is_file($file) && ($sz = @getimagesize($file))) {
                        $attr = ' width="' . $sz[0] . '" height="' . $sz[1] . '"';
                        if (stripos($tag, 'loading=') === false) $attr .= ' loading="lazy"';
                        return (string)preg_replace('/\/?>$/', $attr . '$0', $tag, 1);
                    }
                }
                return $tag;
            }, $html);
        };
        foreach ($this->db->fetchAll('SELECT `id`, `content` FROM {pages}') as $r) {
            $n = $fixer((string)$r['content']);
            if ($n !== (string)$r['content']) $this->db->execute('UPDATE {pages} SET `content` = ? WHERE `id` = ?', [$n, $r['id']]);
        }
        foreach ($this->db->fetchAll('SELECT `id`, `excerpt`, `content` FROM {blog_posts}') as $r) {
            $ne = $fixer((string)$r['excerpt']); $nc = $fixer((string)$r['content']);
            if ($ne !== (string)$r['excerpt'] || $nc !== (string)$r['content']) $this->db->execute('UPDATE {blog_posts} SET `excerpt` = ?, `content` = ? WHERE `id` = ?', [$ne, $nc, $r['id']]);
        }
        foreach ($this->db->fetchAll('SELECT `id`, `content` FROM {blocks}') as $r) {
            $n = $fixer((string)$r['content']);
            if ($n !== (string)$r['content']) $this->db->execute('UPDATE {blocks} SET `content` = ? WHERE `id` = ?', [$n, $r['id']]);
        }
    }

    private function requireAuth(): void
    {
        if (!$this->auth->check()) {
            header('Location: /admin/login');
            exit;
        }
    }
}
