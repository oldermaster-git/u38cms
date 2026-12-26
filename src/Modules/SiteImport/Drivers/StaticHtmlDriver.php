<?php

declare(strict_types=1);

namespace App\Modules\SiteImport\Drivers;

use App\Core\Database;
use App\Modules\SiteImport\ImportDriverInterface;
use App\Modules\SiteImport\ImportResult;
use App\Services\ImageOptimizer;
use Dom\HTMLDocument;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;

final class StaticHtmlDriver implements ImportDriverInterface
{
    private string $sourceDir = '';
    private string $contentSelector = 'body';
    private bool $stripNavFooter = true;
    private bool $createRedirects = true;
    private bool $addToMenu = false;
    private string $slugPrefix = '';

    public function __construct(
        private readonly Database $db,
        private readonly ImageOptimizer $optimizer,
        private readonly string $rootDir
    ) {}

    public function configure(array $config): void
    {
        $rawPath = trim((string)($config['source_dir'] ?? ''));
        if ($rawPath === '') {
            throw new RuntimeException('Укажите путь к папке сайта на сервере.');
        }

        $real = realpath($rawPath);
        if ($real === false || !is_dir($real) || !is_readable($real)) {
            throw new RuntimeException('Директория не найдена или недоступна для чтения: ' . $rawPath);
        }

        $this->sourceDir       = rtrim($real, '/');
        $this->contentSelector = trim((string)($config['content_selector'] ?? 'body')) ?: 'body';
        $this->stripNavFooter  = !empty($config['strip_nav_footer']);
        $this->createRedirects = !empty($config['create_redirects']);
        $this->addToMenu       = !empty($config['add_to_menu']);
        $this->slugPrefix      = trim((string)($config['slug_prefix'] ?? ''), '/ ');
    }

    public function scan(): array
    {
        $files = $this->collectHtmlFiles();
        $items = array();
        $assetsCount = 0;
        $warnings = array();

        foreach ($files as $file) {
            $html = @file_get_contents($file);
            if ($html === false) {
                $warnings[] = 'Не удалось прочитать файл: ' . basename($file);
                continue;
            }

            $html = $this->normalizeEncoding($html);
            $doc = HTMLDocument::createFromString($html, LIBXML_NOERROR);

            $title = trim($doc->querySelector('title')?->textContent ?? '');
            if ($title === '') {
                $title = trim($doc->querySelector('h1')?->textContent ?? pathinfo($file, PATHINFO_FILENAME));
            }

            $container = $this->extractContainer($doc);
            if ($container === null) {
                $warnings[] = basename($file) . ': селектор «' . $this->contentSelector . '» не найден (будет использован body)';
                $container = $doc->querySelector('body');
            }

            $imgCount = $container ? $container->querySelectorAll('img[src]')->length : 0;
            $assetsCount += $imgCount;

            $relFile = ltrim(str_replace($this->sourceDir, '', $file), '/');
            $items[] = array(
                'source'      => '/' . $relFile,
                'title'       => mb_substr($title, 0, 120),
                'target_slug' => '/' . $this->buildSlug($relFile),
            );
        }

        return array(
            'summary'      => sprintf('Найдено HTML-страниц: %d, изображений в контенте: %d', count($items), $assetsCount),
            'items'        => $items,
            'assets_count' => $assetsCount,
            'warnings'     => $warnings,
        );
    }

    public function import(): ImportResult
    {
        $files = $this->collectHtmlFiles();
        $uploadBase = $this->resolveUploadsDir();
        $targetDir = $uploadBase . '/imported';

        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new RuntimeException('Не удалось создать директорию для картинок: ' . $targetDir);
        }

        $pagesImported = 0;
        $assetsCopied = 0;
        $redirectsCreated = 0;
        $logs = array();
        $errors = array();

        foreach ($files as $index => $filePath) {
            $relFile = ltrim(str_replace($this->sourceDir, '', $filePath), '/');
            $rawHtml = @file_get_contents($filePath);
            if ($rawHtml === false) {
                $errors[] = "Ошибка чтения файла: {$relFile}";
                continue;
            }

            $html = $this->normalizeEncoding($rawHtml);
            $doc = HTMLDocument::createFromString($html, LIBXML_NOERROR);

            $title = trim($doc->querySelector('title')?->textContent ?? '');
            if ($title === '') {
                $title = trim($doc->querySelector('h1')?->textContent ?? pathinfo($filePath, PATHINFO_FILENAME));
            }
            $title = mb_substr($title ?: 'Страница без названия', 0, 500);

            $description = trim((string)$doc->querySelector('meta[name="description"]')?->getAttribute('content'));
            $description = mb_substr($description, 0, 255);

            $container = $this->extractContainer($doc) ?? $doc->querySelector('body');
            if ($container === null) {
                $errors[] = "Пустой HTML-документ: {$relFile}";
                continue;
            }

            $removeSelector = $this->stripNavFooter ? 'script, style, nav, footer, header' : 'script, style';
            foreach ($container->querySelectorAll($removeSelector) as $node) {
                $node->remove();
            }

            $fileDir = dirname($filePath);
            foreach ($container->querySelectorAll('img[src]') as $img) {
                $src = trim((string)$img->getAttribute('src'));
                if ($src === '' || str_starts_with($src, 'http://') || str_starts_with($src, 'https://') || str_starts_with($src, 'data:') || str_starts_with($src, '//')) {
                    continue;
                }

                $cleanRel = strtok($src, '?#') ?: $src;
                $candidate = str_starts_with($cleanRel, '/')
                    ? $this->sourceDir . $cleanRel
                    : $fileDir . '/' . $cleanRel;

                $realAsset = realpath($candidate);
                if ($realAsset !== false && str_starts_with($realAsset, $this->sourceDir) && is_file($realAsset)) {
                    $ext = strtolower(pathinfo($realAsset, PATHINFO_EXTENSION));
                    $safeName = substr(md5($realAsset), 0, 8) . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($realAsset));
                    $destPath = $targetDir . '/' . $safeName;

                    if (!is_file($destPath) && copy($realAsset, $destPath)) {
                        $assetsCopied++;
                        if (in_array($ext, array('jpg', 'jpeg', 'png'), true) && method_exists($this->optimizer, 'optimize')) {
                            try {
                                $this->optimizer->optimize($destPath);
                            } catch (\Throwable) {
                            }
                        }
                    }

                    if (is_file($destPath)) {
                        $img->setAttribute('src', '/uploads/imported/' . $safeName);
                    }
                }
            }

            $slug = $this->buildSlug($relFile);
            $content = trim($container->innerHTML);

            $existing = $this->db->fetchOne('SELECT `id` FROM {pages} WHERE `slug` = :slug LIMIT 1', array('slug' => $slug));
            if ($existing !== null) {
                $this->db->execute(
                    'UPDATE {pages} SET `title` = :title, `description` = :descr, `content` = :content WHERE `id` = :id',
                    array(
                        'title'   => $title,
                        'descr'   => $description,
                        'content' => $content,
                        'id'      => (int)$existing['id'],
                    )
                );
                $logs[] = "Обновлена страница /{$slug} (из {$relFile})";
            } else {
                $this->db->execute(
                    'INSERT INTO {pages} (`slug`, `title`, `description`, `content`, `in_menu`, `is_active`, `sort_order`)
                     VALUES (:slug, :title, :descr, :content, :in_menu, 1, :sort_order)',
                    array(
                        'slug'       => $slug,
                        'title'      => $title,
                        'descr'      => $description,
                        'content'    => $content,
                        'in_menu'    => $this->addToMenu ? 1 : 0,
                        'sort_order' => ($index + 1) * 10,
                    )
                );
                $logs[] = "Создана страница /{$slug} (из {$relFile})";
            }
            $pagesImported++;

            if ($this->createRedirects && $relFile !== 'index.html' && $relFile !== 'index.htm') {
                $oldPath = '/' . $relFile;
                $newUrl = '/' . $slug;
                if ($oldPath !== $newUrl) {
                    $affected = $this->db->execute(
                        'INSERT IGNORE INTO {redirects} (`source_path`, `target_url`, `status_code`, `is_active`)
                         VALUES (:src, :dst, 301, 1)',
                        array('src' => $oldPath, 'dst' => $newUrl)
                    );
                    if ($affected > 0) {
                        $redirectsCreated++;
                    }
                }
            }
        }

        return new ImportResult(
            pagesImported: $pagesImported,
            assetsCopied: $assetsCopied,
            redirectsCreated: $redirectsCreated,
            logs: $logs,
            errors: $errors
        );
    }

    /**
     * @return list<string>
     */
    /**
     * @return list<string>
     */
    private function collectHtmlFiles(): array
    {
        $files = array();
        $skipDirs = array('assets', 'vendor', 'css', 'js', 'img', 'images', 'fonts', 'cgi-bin', '.well-known');

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->sourceDir, FilesystemIterator::SKIP_DOTS)
        );

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (!$file->isFile()) {
                continue;
            }
            $ext = strtolower($file->getExtension());
            if (!in_array($ext, array('html', 'htm'), true)) {
                continue;
            }

            $rel = ltrim(str_replace($this->sourceDir, '', $file->getPathname()), '/');
            $firstSegment = explode('/', $rel)[0] ?? '';

            // Пропускаем служебные директории статики и библиотек
            if (in_array(strtolower($firstSegment), $skipDirs, true)) {
                continue;
            }

            // Пропускаем системные файлы верификации поисковиков и 404
            $base = strtolower($file->getBasename());
            if (
                $base === '404.html'
                || preg_match('/^(yandex_|google|bing|mailru-|wmail_)[a-z0-9_-]+\.html?$/i', $base)
            ) {
                continue;
            }

            $files[] = $file->getPathname();
        }

        sort($files);
        return $files;
    }

    private function extractContainer(HTMLDocument $doc): ?\Dom\Element
    {
        foreach (explode(',', $this->contentSelector) as $sel) {
            $sel = trim($sel);
            if ($sel !== '') {
                $el = $doc->querySelector($sel);
                if ($el !== null) {
                    return $el;
                }
            }
        }
        return null;
    }

    private function buildSlug(string $relFile): string
    {
        $noExt = preg_replace('/\.(html|htm)$/i', '', $relFile) ?? $relFile;
        if ($noExt === 'index') {
            return 'home';
        }

        $base = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9_-]+/', '-', str_replace('/', '-', $noExt)), '-'));
        if ($base === '') {
            $base = 'page-' . substr(md5($relFile), 0, 6);
        }

        $slug = $this->slugPrefix !== '' ? $this->slugPrefix . '-' . $base : $base;
        return mb_substr($slug, 0, 250);
    }

    private function normalizeEncoding(string $html): string
    {
        if (!mb_check_encoding($html, 'UTF-8')) {
            $converted = @mb_convert_encoding($html, 'UTF-8', 'Windows-1251');
            if (is_string($converted)) {
                $html = $converted;
            }
        }
        return $html;
    }

    private function resolveUploadsDir(): string
    {
        return is_dir($this->rootDir . '/public/uploads')
            ? $this->rootDir . '/public/uploads'
            : $this->rootDir . '/uploads';
    }
}

