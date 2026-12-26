<?php

declare(strict_types=1);

namespace App\Modules\SiteImport\Drivers;

use App\Core\Database;
use App\Modules\SiteImport\ImportDriverInterface;
use App\Modules\SiteImport\ImportResult;
use App\Services\ImageOptimizer;
use DOMDocument;
use PDO;
use RuntimeException;

final class InstantCmsDriver implements ImportDriverInterface
{
    private string $sourceDir = '';
    private ?PDO $extPdo = null;
    private string $prefix = 'cms_';
    private bool $createRedirects = true;

    public function __construct(
        private readonly Database $db,
        private readonly ImageOptimizer $optimizer,
        private readonly string $rootDir
    ) {}

    public function configure(array $config): void
    {
        $rawPath = trim((string)($config['source_dir'] ?? ''));
        $real = realpath($rawPath);
        if ($real === false || !is_dir($real)) {
            throw new RuntimeException('Директория с файлами InstantCMS не найдена: ' . $rawPath);
        }

        $this->sourceDir = rtrim($real, '/');
        $this->createRedirects = !empty($config['create_redirects']);

        $cfgFile = $this->sourceDir . '/system/config/config.php';
        if (!is_file($cfgFile)) {
            throw new RuntimeException('Не найден конфиг InstantCMS: ' . $cfgFile);
        }

        $cfg = require $cfgFile;
        if (!is_array($cfg) || empty($cfg['db_base'])) {
            throw new RuntimeException('Не удалось прочитать настройки БД из system/config/config.php');
        }

        $this->prefix = (string)($cfg['db_prefix'] ?? 'cms_');
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $cfg['db_host'] ?? 'localhost', $cfg['db_base']);

        try {
            $this->extPdo = new PDO($dsn, (string)$cfg['db_user'], (string)$cfg['db_pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (\Throwable $e) {
            throw new RuntimeException('Ошибка подключения к БД InstantCMS (' . $cfg['db_base'] . '): ' . $e->getMessage());
        }
    }

    public function scan(): array
    {
        $items = [];
        $warnings = [];
        $assetsCount = 0;

        if ($this->tableExists($this->prefix . 'pages')) {
            foreach ($this->pdo()->query("SELECT `id`, `slug`, `title` FROM `{$this->prefix}pages` WHERE `is_pub` = 1")?->fetchAll() ?: [] as $p) {
                $slug = $this->cleanSlug((string)$p['slug'], 'page-' . $p['id']);
                $items[] = [
                    'source'      => '[pages] /pages/' . $p['slug'] . '.html',
                    'title'       => (string)$p['title'],
                    'target_slug' => '/' . $slug . ' (Страницы)',
                ];
            }
        }

        foreach ($this->detectContentTypes() as $ctype => $ctTitle) {
            $table = $this->prefix . 'con_' . $ctype;
            $hasPhoto = $this->columnExists($table, 'photo');
            $sql = $hasPhoto
                ? "SELECT `id`, `slug`, `title`, `photo` FROM `{$table}` WHERE `is_pub` = 1"
                : "SELECT `id`, `slug`, `title` FROM `{$table}` WHERE `is_pub` = 1";

            foreach ($this->pdo()->query($sql)?->fetchAll() ?: [] as $r) {
                if ($hasPhoto && !empty($r['photo'])) {
                    $assetsCount++;
                }
                $slug = $this->cleanSlug((string)$r['slug'], $ctype . '-' . $r['id']);
                $target = match ($ctype) {
                    'pages'     => '/' . $slug . ' (Страницы)',
                    'reference' => '/reference/' . $slug . ' (Справочник)',
                    'albums'    => '/albums/' . $slug . ' (Альбомы)',
                    default     => "/blog/{$ctype}/{$slug} (Блог)",
                };
                $items[] = [
                    'source'      => "[{$ctype}] /{$ctype}/" . ($r['slug'] ?: $r['id']) . '.html',
                    'title'       => (string)$r['title'],
                    'target_slug' => $target,
                ];
            }
        }

        if (!is_dir($this->sourceDir . '/upload')) {
            $warnings[] = 'Не найдена папка upload/ внутри директории сайта.';
        }

        return [
            'summary'      => sprintf('InstantCMS 2.x (%s): найдено записей — %d, обложек — %d', $this->prefix, count($items), $assetsCount),
            'items'        => $items,
            'assets_count' => $assetsCount,
            'warnings'     => $warnings,
        ];
    }

    public function import(): ImportResult
    {
        $uploadDir = (is_dir($this->rootDir . '/public/uploads') ? $this->rootDir . '/public/uploads' : $this->rootDir . '/uploads') . '/imported';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $pagesImported = 0;
        $postsImported = 0;
        $assetsCopied = 0;
        $redirectsCreated = 0;
        $logs = [];
        $errors = [];

        if ($this->tableExists($this->prefix . 'pages')) {
            foreach ($this->pdo()->query("SELECT * FROM `{$this->prefix}pages`")?->fetchAll() ?: [] as $p) {
                $this->importSinglePage($p, $uploadDir, $assetsCopied, $pagesImported, $redirectsCreated);
            }
        }

        foreach ($this->detectContentTypes() as $ctype => $ctTitle) {
            if ($ctype === 'pages') {
                foreach ($this->pdo()->query("SELECT * FROM `{$this->prefix}con_pages` ORDER BY `id` ASC")?->fetchAll() ?: [] as $r) {
                    try {
                        $this->importSinglePage($r, $uploadDir, $assetsCopied, $pagesImported, $redirectsCreated);
                    } catch (\Throwable $e) {
                        $errors[] = 'Ошибка [pages] ID ' . ($r['id'] ?? '?') . ': ' . $e->getMessage();
                    }
                }
                $logs[] = "Тип [pages] ({$ctTitle}) -> перенесён в раздел «Страницы».";
                continue;
            }

            if ($ctype === 'reference') {
                $this->importReferenceType($uploadDir, $assetsCopied, $postsImported, $redirectsCreated, $errors);
                $logs[] = "Тип [reference] ({$ctTitle}) -> перенесён в двухуровневый «Справочник».";
                continue;
            }

            if ($ctype === 'albums') {
                $this->importAlbumsType($uploadDir, $assetsCopied, $postsImported, $redirectsCreated, $errors);
                $logs[] = "Тип [albums] ({$ctTitle}) -> перенесён в раздел «Альбомы».";
                continue;
            }

            $catMap = $this->syncCategories($ctype, $ctTitle);
            $postIdMap = [];
            foreach ($this->pdo()->query("SELECT * FROM `{$this->prefix}con_{$ctype}` ORDER BY `id` ASC")?->fetchAll() ?: [] as $r) {
                try {
                    $catInfo = $catMap[(int)($r['category_id'] ?? 0)] ?? $catMap[0];
                    $rawSlug = trim((string)($r['slug'] ?? ''));
                    $postSlug = $this->cleanSlug($rawSlug, $ctype . '-' . $r['id']);
                    $title = mb_substr(trim((string)$r['title']) ?: 'Без заголовка', 0, 500);
                    $descr = mb_substr(trim((string)($r['seo_desc'] ?? $r['description'] ?? '')), 0, 255);
                    $excerpt = trim(strip_tags((string)($r['teaser'] ?? $r['description'] ?? '')));
                    $content = $this->rewriteHtmlMedia((string)($r['content'] ?? ''), $uploadDir, $assetsCopied);
                    $isActive = ((int)($r['is_pub'] ?? 1) === 1 && (int)($r['is_approved'] ?? 1) === 1) ? 1 : 0;
                    $pubDate = !empty($r['date_pub']) ? (string)$r['date_pub'] : date('Y-m-d H:i:s');
                    $cover = $this->copyUploadAsset($this->extractInstantPhoto((string)($r['photo'] ?? '')), $uploadDir, $assetsCopied);

                    $exists = $this->db->fetchOne('SELECT `id` FROM {blog_posts} WHERE `slug` = :s LIMIT 1', ['s' => $postSlug]);
                    if ($exists !== null) {
                        $newPostId = (int)$exists['id'];
                        $this->db->execute('UPDATE {blog_posts} SET `category_id` = :cat, `title` = :t, `description` = :d, `excerpt` = :ex, `content` = :c, `cover` = :cov, `is_active` = :a, `views` = :v, `published_at` = :p WHERE `id` = :id', ['cat' => $catInfo['id'], 't' => $title, 'd' => $descr, 'ex' => $excerpt, 'c' => $content, 'cov' => $cover, 'a' => $isActive, 'v' => (int)($r['hits_count'] ?? $r['hits'] ?? 0), 'p' => $pubDate, 'id' => $newPostId]);
                    } else {
                        $this->db->execute('INSERT INTO {blog_posts} (`category_id`, `slug`, `title`, `description`, `excerpt`, `content`, `cover`, `is_active`, `views`, `published_at`) VALUES (:cat, :s, :t, :d, :ex, :c, :cov, :a, :v, :p)', ['cat' => $catInfo['id'], 's' => $postSlug, 't' => $title, 'd' => $descr, 'ex' => $excerpt, 'c' => $content, 'cov' => $cover, 'a' => $isActive, 'v' => (int)($r['hits_count'] ?? $r['hits'] ?? 0), 'p' => $pubDate]);
                        $newPostId = (int)($this->db->fetchOne('SELECT `id` FROM {blog_posts} WHERE `slug` = :s LIMIT 1', ['s' => $postSlug])['id'] ?? 0);
                    }
                    if ($newPostId > 0) {
                        $postIdMap[(int)$r['id']] = $newPostId;
                    }
                    $postsImported++;
                    if ($this->createRedirects && $rawSlug !== '') {
                        $redirectsCreated += $this->addRedirect("/{$ctype}/{$rawSlug}.html", '/blog/' . $catInfo['slug'] . '/' . $postSlug);
                    }
                } catch (\Throwable $e) {
                    $errors[] = "Ошибка [{$ctype}] ID " . ($r['id'] ?? '?') . ': ' . $e->getMessage();
                }
            }
            $logs[] = "Тип [{$ctype}] ({$ctTitle}) -> перенесён в «Блог».";
        }
        return new ImportResult($pagesImported, $postsImported, $assetsCopied, $redirectsCreated, $logs, $errors);
    }

    /** @param array<string, mixed> $p */
    private function importSinglePage(array $p, string $uploadDir, int &$assetsCopied, int &$pagesImported, int &$redirectsCreated): void
    {
        $rawSlug = trim((string)($p['slug'] ?? ''));
        $slug = $this->cleanSlug($rawSlug, 'page-' . ($p['id'] ?? '0'));
        $title = mb_substr(trim((string)($p['title'] ?? '')) ?: 'Без названия', 0, 500);
        $descr = mb_substr(trim((string)($p['seo_desc'] ?? $p['description'] ?? '')), 0, 255);
        $content = $this->rewriteHtmlMedia((string)($p['content'] ?? ''), $uploadDir, $assetsCopied);
        $isPub = (int)($p['is_pub'] ?? 1) === 1 ? 1 : 0;
        $cover = $this->copyUploadAsset($this->extractInstantPhoto((string)($p['photo'] ?? '')), $uploadDir, $assetsCopied);
        $content = $this->rewriteHtmlMedia((string)($p['content'] ?? ''), $uploadDir, $assetsCopied);
        if ($cover !== '' && !str_contains($content, $cover)) {
            $content = '<p><img src="' . htmlspecialchars($cover, ENT_QUOTES, 'UTF-8') . '" alt=""></p>' . "\n" . $content;
        }


        $exists = $this->db->fetchOne('SELECT `id` FROM {pages} WHERE `slug` = :s LIMIT 1', array('s' => $slug));
        if ($exists !== null) {
            $this->db->execute('UPDATE {pages} SET `title` = :t, `description` = :d, `content` = :c, `is_active` = :a WHERE `id` = :id', array('t' => $title, 'd' => $descr, 'c' => $content, 'a' => $isPub, 'id' => (int)$exists['id']));
        } else {
            $this->db->execute('INSERT INTO {pages} (`slug`, `title`, `description`, `content`, `in_menu`, `is_active`, `sort_order`) VALUES (:s, :t, :d, :c, 0, :a, 50)', array('s' => $slug, 't' => $title, 'd' => $descr, 'c' => $content, 'a' => $isPub));
        }
        $pagesImported++;
        if ($this->createRedirects && $rawSlug !== '') {
            $redirectsCreated += $this->addRedirect('/pages/' . $rawSlug . '.html', '/' . $slug);
        }
    }

    /** @param array<int, string> $errors */
    private function importReferenceType(string $uploadDir, int &$assetsCopied, int &$postsImported, int &$redirectsCreated, array &$errors): void
    {
        $catMap = array(0 => $this->ensureReferenceCat(null, 'general', 'Общий раздел', '', 10));
        $catTable = $this->prefix . 'con_reference_cats';
        if ($this->tableExists($catTable)) {
            $rows = $this->pdo()->query("SELECT * FROM `{$catTable}` WHERE `id` > 1 ORDER BY `ns_level` ASC, `ordering` ASC, `id` ASC")?->fetchAll() ?: array();
            foreach ($rows as $c) {
                $oldId = (int)$c['id'];
                $oldParent = (int)($c['parent_id'] ?? 1);
                $newParentId = ($oldParent > 1 && isset($catMap[$oldParent])) ? $catMap[$oldParent] : null;

                $rawCatSlug = (string)($c['slug_key'] ?: $c['slug'] ?? '');
                if (str_contains($rawCatSlug, '/')) {
                    $parts = explode('/', trim($rawCatSlug, '/'));
                    $rawCatSlug = (string)end($parts);
                }
                $slug = $this->cleanSlug($rawCatSlug, 'ref-cat-' . $oldId);

                $catMap[$oldId] = $this->ensureReferenceCat(
                    $newParentId,
                    $slug,
                    mb_substr(trim((string)($c['title'] ?? '')) ?: 'Раздел', 0, 500),
                    mb_substr(trim((string)($c['seo_desc'] ?? $c['description'] ?? '')), 0, 500),
                    (int)($c['ordering'] ?? 50)
                );
            }
        }

        foreach ($this->pdo()->query("SELECT * FROM `{$this->prefix}con_reference` ORDER BY `id` ASC")?->fetchAll() ?: array() as $r) {
            try {
                $catId = $catMap[(int)($r['category_id'] ?? 0)] ?? $catMap[0];
                $rawSlug = trim((string)($r['slug'] ?? ''));
                $slug = $this->cleanSlug($rawSlug, 'ref-' . $r['id']);
                $title = mb_substr(trim((string)$r['title']) ?: 'Без заголовка', 0, 500);
                $descr = mb_substr(trim((string)($r['seo_desc'] ?? $r['description'] ?? '')), 0, 500);
                $excerpt = trim(strip_tags((string)($r['teaser'] ?? $r['description'] ?? '')));
                $content = $this->rewriteHtmlMedia((string)($r['content'] ?? ''), $uploadDir, $assetsCopied);
                $cover = $this->copyUploadAsset($this->extractInstantPhoto((string)($r['photo'] ?? '')), $uploadDir, $assetsCopied);
                $isActive = ((int)($r['is_pub'] ?? 1) === 1 && (int)($r['is_approved'] ?? 1) === 1) ? 1 : 0;
                $pubDate = !empty($r['date_pub']) ? (string)$r['date_pub'] : date('Y-m-d H:i:s');

                $exists = $this->db->fetchOne('SELECT `id` FROM {reference_articles} WHERE `slug` = :s LIMIT 1', array('s' => $slug));
                if ($exists !== null) {
                    $this->db->execute('UPDATE {reference_articles} SET `category_id` = :cat, `title` = :t, `description` = :d, `excerpt` = :ex, `content` = :c, `cover` = :cov, `views` = :v, `is_active` = :a, `published_at` = :p WHERE `id` = :id', array('cat' => $catId, 't' => $title, 'd' => $descr, 'ex' => $excerpt, 'c' => $content, 'cov' => $cover, 'v' => (int)($r['hits_count'] ?? $r['hits'] ?? 0), 'a' => $isActive, 'p' => $pubDate, 'id' => (int)$exists['id']));
                } else {
                    $this->db->execute('INSERT INTO {reference_articles} (`category_id`, `slug`, `title`, `description`, `excerpt`, `content`, `cover`, `views`, `sort_order`, `is_active`, `published_at`) VALUES (:cat, :s, :t, :d, :ex, :c, :cov, :v, 50, :a, :p)', array('cat' => $catId, 's' => $slug, 't' => $title, 'd' => $descr, 'ex' => $excerpt, 'c' => $content, 'cov' => $cover, 'v' => (int)($r['hits_count'] ?? $r['hits'] ?? 0), 'a' => $isActive, 'p' => $pubDate));
                }
                $postsImported++;
                if ($this->createRedirects && $rawSlug !== '') {
                    $redirectsCreated += $this->addRedirect('/reference/' . $rawSlug . '.html', '/reference/' . $slug);
                }
            } catch (\Throwable $e) {
                $errors[] = 'Ошибка [reference] ID ' . ($r['id'] ?? '?') . ': ' . $e->getMessage();
            }
        }
    }

    private function ensureReferenceCat(?int $parentId, string $slug, string $title, string $descr, int $order): int
    {
        if ($parentId === null) {
            $row = $this->db->fetchOne('SELECT `id` FROM {reference_categories} WHERE `parent_id` IS NULL AND `slug` = :s LIMIT 1', array('s' => $slug));
        } else {
            $row = $this->db->fetchOne('SELECT `id` FROM {reference_categories} WHERE `parent_id` = :p AND `slug` = :s LIMIT 1', array('p' => $parentId, 's' => $slug));
        }
        if ($row !== null) {
            return (int)$row['id'];
        }
        $this->db->execute(
            'INSERT INTO {reference_categories} (`parent_id`, `slug`, `title`, `description`, `sort_order`, `is_active`) VALUES (:p, :s, :t, :d, :o, 1)',
            array('p' => $parentId, 's' => $slug, 't' => $title, 'd' => $descr, 'o' => $order)
        );
        if ($parentId === null) {
            return (int)($this->db->fetchOne('SELECT `id` FROM {reference_categories} WHERE `parent_id` IS NULL AND `slug` = :s LIMIT 1', array('s' => $slug))['id'] ?? 1);
        }
        return (int)($this->db->fetchOne('SELECT `id` FROM {reference_categories} WHERE `parent_id` = :p AND `slug` = :s LIMIT 1', array('p' => $parentId, 's' => $slug))['id'] ?? 1);
    }

    /** @param array<int, string> $errors */
    private function importAlbumsType(string $uploadDir, int &$assetsCopied, int &$postsImported, int &$redirectsCreated, array &$errors): void
    {
        foreach ($this->pdo()->query("SELECT * FROM `{$this->prefix}con_albums` ORDER BY `id` ASC")?->fetchAll() ?: array() as $r) {
            try {
                $rawSlug = trim((string)($r['slug'] ?? ''));
                $slug = $this->cleanSlug($rawSlug, 'album-' . $r['id']);
                $title = mb_substr(trim((string)$r['title']) ?: 'Альбом', 0, 191);
                $rawContent = (string)($r['content'] ?? '');
                $descr = trim(strip_tags((string)($r['teaser'] ?? $r['description'] ?? $rawContent)));
                $cover = $this->copyUploadAsset($this->extractInstantPhoto((string)($r['photo'] ?? '')), $uploadDir, $assetsCopied);
                $isActive = ((int)($r['is_pub'] ?? 1) === 1 && (int)($r['is_approved'] ?? 1) === 1) ? 1 : 0;
                $pubDate = !empty($r['date_pub']) ? (string)$r['date_pub'] : date('Y-m-d H:i:s');

                $exists = $this->db->fetchOne('SELECT `id` FROM {albums} WHERE `slug` = :s LIMIT 1', array('s' => $slug));
                if ($exists !== null) {
                    $albumId = (int)$exists['id'];
                    $this->db->execute('UPDATE {albums} SET `title` = :t, `description` = :d, `cover` = :cov, `is_active` = :a WHERE `id` = :id', array('t' => $title, 'd' => $descr, 'cov' => $cover, 'a' => $isActive, 'id' => $albumId));
                } else {
                    $this->db->execute('INSERT INTO {albums} (`slug`, `title`, `description`, `cover`, `sort_order`, `is_active`, `created_at`) VALUES (:s, :t, :d, :cov, 50, :a, :p)', array('s' => $slug, 't' => $title, 'd' => $descr, 'cov' => $cover, 'a' => $isActive, 'p' => $pubDate));
                    $albumId = (int)($this->db->fetchOne('SELECT `id` FROM {albums} WHERE `slug` = :s LIMIT 1', array('s' => $slug))['id'] ?? 0);
                }
                foreach (array('photos', 'images', 'gallery') as $col) {
                    if (!empty($r[$col])) {
                        foreach ($this->extractPhotoList((string)$r[$col]) as $pRel) {
                            $copied = $this->copyUploadAsset($pRel, $uploadDir, $assetsCopied);
                            if ($copied !== '' && !in_array($copied, $photoUrls, true)) {
                                $photoUrls[] = $copied;
                            }
                        }
                    }
                }
                if ($rawContent !== '' && preg_match_all('/<img[^>]+src=["\']([^"\']+)["\']/i', $rawContent, $imgMatches)) {
                    foreach ($imgMatches[1] as $src) {
                        $path = (string)parse_url(trim($src), PHP_URL_PATH);
                        if (str_starts_with($path, '/upload/')) {
                            $copied = $this->copyUploadAsset(substr($path, 8), $uploadDir, $assetsCopied);
                            if ($copied !== '' && !in_array($copied, $photoUrls, true)) {
                                $photoUrls[] = $copied;
                            }
                        }
                    }
                }

                $photoItems = array();
                if ($cover !== '') {
                    $photoItems[] = array('url' => $cover, 'title' => $title, 'views' => (int)($r['hits_count'] ?? $r['hits'] ?? 0), 'date' => $pubDate);
                }

                if ($this->tableExists($this->prefix . 'photos')) {
                    $stmtPhotos = $this->pdo()->prepare("SELECT * FROM `{$this->prefix}photos` WHERE `album_id` = :aid ORDER BY `ordering` ASC, `id` ASC");
                    $stmtPhotos->execute(array('aid' => (int)$r['id']));
                    $seenUrls = array_column($photoItems, 'url');
                    foreach ($stmtPhotos->fetchAll() ?: array() as $ph) {
                        $pRel = $this->extractInstantPhoto((string)($ph['image'] ?? $ph['file'] ?? ''));
                        $copied = $this->copyUploadAsset($pRel, $uploadDir, $assetsCopied);
                        if ($copied !== '' && !in_array($copied, $seenUrls, true)) {
                            $seenUrls[] = $copied;
                            $photoItems[] = array(
                                'url'   => $copied,
                                'title' => trim((string)($ph['title'] ?? '')),
                                'views' => (int)($ph['hits_count'] ?? $ph['hits'] ?? 0),
                                'date'  => !empty($ph['date_pub']) ? (string)$ph['date_pub'] : $pubDate,
                            );
                        }
                    }
                }

                if ($albumId > 0 && $photoItems !== array()) {
                    $this->db->execute('DELETE FROM {album_photos} WHERE `album_id` = :aid', array('aid' => $albumId));
                    $idx = 1;
                    foreach ($photoItems as $pItem) {
                        $pSlug = $this->cleanSlug($slug . '-photo-' . $idx, 'photo-' . $albumId . '-' . $idx);
                        $pTitle = $pItem['title'] !== '' ? mb_substr($pItem['title'], 0, 190) : ($title . ' — фото ' . $idx);
                        $this->db->execute(
                            'INSERT INTO {album_photos} (`album_id`, `slug`, `title`, `description`, `file_path`, `views`, `sort_order`, `is_active`, `created_at`) VALUES (:aid, :s, :t, :d, :fp, :v, :ord, 1, :p)',
                            array('aid' => $albumId, 's' => $pSlug, 't' => $pTitle, 'd' => '', 'fp' => $pItem['url'], 'v' => $pItem['views'], 'ord' => $idx * 10, 'p' => $pItem['date'])
                        );
                        $idx++;
                    }
                }

                $postsImported++;
                if ($this->createRedirects && $rawSlug !== '') {
                    $redirectsCreated += $this->addRedirect('/albums/' . $rawSlug . '.html', '/albums/' . $slug);
                }
            } catch (\Throwable $e) {
                $errors[] = 'Ошибка [albums] ID ' . ($r['id'] ?? '?') . ': ' . $e->getMessage();
            }
        }
    }

    private function translit(string $str): string
    {
        $map = array(
            'а'=>'a','б'=>'b','в'=>'v','г'=>'g','д'=>'d','е'=>'e','ё'=>'yo','ж'=>'zh','з'=>'z','и'=>'i','й'=>'y',
            'к'=>'k','л'=>'l','м'=>'m','н'=>'n','о'=>'o','п'=>'p','р'=>'r','с'=>'s','т'=>'t','у'=>'u','ф'=>'f',
            'х'=>'kh','ц'=>'ts','ч'=>'ch','ш'=>'sh','щ'=>'shch','ъ'=>'','ы'=>'y','ь'=>'','э'=>'e','ю'=>'yu','я'=>'ya',
        );
        return strtr(mb_strtolower($str), $map);
    }

    /** @return array<int, string> */
    private function extractPhotoList(string $raw): array
    {
        $raw = trim($raw);
        if ($raw === '') {
            return array();
        }
        $list = array();
        if (str_starts_with($raw, 'a:')) {
            $unser = @unserialize($raw, array('allowed_classes' => false));
            if (is_array($unser)) {
                foreach ($unser as $item) {
                    if (is_string($item) && $item !== '') {
                        $list[] = $item;
                    } elseif (is_array($item)) {
                        $val = (string)($item['normal'] ?? $item['big'] ?? $item['original'] ?? reset($item) ?: '');
                        if ($val !== '') {
                            $list[] = $val;
                        }
                    }
                }
            }
            return $list;
        }
        if (str_starts_with($raw, '[') || str_starts_with($raw, '{')) {
            $json = json_decode($raw, true);
            if (is_array($json)) {
                foreach ($json as $item) {
                    if (is_string($item) && $item !== '') {
                        $list[] = $item;
                    } elseif (is_array($item)) {
                        $val = (string)($item['normal'] ?? $item['big'] ?? $item['original'] ?? reset($item) ?: '');
                        if ($val !== '') {
                            $list[] = $val;
                        }
                    }
                }
            }
        }
        return $list;
    }

    /** @return array<string, string> */
    private function detectContentTypes(): array
    {
        $types = array();
        if ($this->tableExists($this->prefix . 'content_types')) {
            foreach ($this->pdo()->query("SELECT `name`, `title` FROM `{$this->prefix}content_types`")?->fetchAll() ?: array() as $row) {
                $name = (string)$row['name'];
                if ($this->tableExists($this->prefix . 'con_' . $name)) {
                    $types[$name] = (string)$row['title'];
                }
            }
        }
        return $types;
    }

    /** @return array<int, array{id: int, slug: string}> */
    private function syncCategories(string $ctype, string $defaultTitle): array
    {
        $defSlug = $this->cleanSlug($ctype, 'icms-' . $ctype);
        $map = array(0 => array('id' => $this->ensureCat($defSlug, $defaultTitle, '', 10), 'slug' => $defSlug));
        $catTable = $this->prefix . "con_{$ctype}_cats";
        if ($this->tableExists($catTable)) {
            foreach ($this->pdo()->query("SELECT * FROM `{$catTable}` WHERE `id` > 1 ORDER BY `ordering` ASC, `id` ASC")?->fetchAll() ?: array() as $c) {
                $slug = $this->cleanSlug((string)($c['slug'] ?? ''), $ctype . '-cat-' . $c['id']);
                $map[(int)$c['id']] = array(
                    'id'   => $this->ensureCat($slug, mb_substr(trim((string)$c['title']) ?: $defaultTitle, 0, 500), mb_substr(trim((string)($c['seo_desc'] ?? '')), 0, 255), (int)($c['ordering'] ?? 0)),
                    'slug' => $slug,
                );
            }
        }
        return $map;
    }

    private function ensureCat(string $slug, string $title, string $descr, int $order): int
    {
        $row = $this->db->fetchOne('SELECT `id` FROM {blog_categories} WHERE `slug` = :s LIMIT 1', array('s' => $slug));
        if ($row !== null) {
            return (int)$row['id'];
        }
        $this->db->execute('INSERT INTO {blog_categories} (`slug`, `title`, `description`, `sort_order`) VALUES (:s, :t, :d, :o)', array('s' => $slug, 't' => $title, 'd' => $descr, 'o' => $order));
        return (int)($this->db->fetchOne('SELECT `id` FROM {blog_categories} WHERE `slug` = :s LIMIT 1', array('s' => $slug))['id'] ?? 1);
    }

    private function extractInstantPhoto(string $raw): string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return '';
        }
        if (str_starts_with($raw, 'a:') || str_starts_with($raw, 's:')) {
            $unser = @unserialize($raw, array('allowed_classes' => false));
            if (is_array($unser)) {
                return (string)($unser['normal'] ?? $unser['big'] ?? $unser['original'] ?? reset($unser) ?: '');
            }
            if (is_string($unser)) {
                return $unser;
            }
        }
        if (str_starts_with($raw, '{')) {
            $json = json_decode($raw, true);
            if (is_array($json)) {
                return (string)($json['normal'] ?? $json['big'] ?? $json['original'] ?? reset($json) ?: '');
            }
        }
        if (preg_match('/(?:normal|big|original)\s*:\s*(?:[>|]-?\s*\R\s*)?[\'"]?([^\'"\r\n>\|]+)[\'"]?/i', $raw, $m)) {
            return trim((string)$m[1]);
        }
        return $raw;
    }

    private function rewriteHtmlMedia(string $html, string $uploadDir, int &$assetsCopied): string
    {
        if ($html === '' || !str_contains($html, '<img')) {
            return $html;
        }
        $doc = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8" ?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $wrapper = $doc->getElementsByTagName('div')->item(0);
        if ($wrapper === null) {
            return $html;
        }
        foreach ($wrapper->getElementsByTagName('img') as $img) {
            $path = (string)parse_url(trim((string)$img->getAttribute('src')), PHP_URL_PATH);
            $cleanPath = '/' . ltrim($path, '/');
            if (str_starts_with($cleanPath, '/upload/')) {
                $newUrl = $this->copyUploadAsset(substr($cleanPath, 8), $uploadDir, $assetsCopied);
                if ($newUrl !== '') {
                    $img->setAttribute('src', $newUrl);
                }
            }
        }
        $out = '';
        foreach ($wrapper->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }
        return trim($out);
    }

    private function copyUploadAsset(string $relInUpload, string $uploadDir, int &$assetsCopied): string
    {
        $rel = ltrim(preg_replace('#^/?upload/#', '', trim($relInUpload)) ?? $relInUpload, '/');
        if ($rel === '') {
            return '';
        }
        $candidate = realpath($this->sourceDir . '/upload/' . $rel);
        if ($candidate === false || !str_starts_with($candidate, $this->sourceDir) || !is_file($candidate)) {
            return '';
        }
        $safeName = 'icms_' . substr(md5($candidate), 0, 8) . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($candidate));
        $destPath = $uploadDir . '/' . $safeName;
        if (!is_file($destPath) && copy($candidate, $destPath)) {
            $assetsCopied++;
            if (in_array(strtolower(pathinfo($candidate, PATHINFO_EXTENSION)), array('jpg', 'jpeg', 'png'), true)) {
                try { $this->optimizer->optimize($destPath); } catch (\Throwable) {}
            }
        }
        return is_file($destPath) ? '/uploads/imported/' . $safeName : '';
    }

    private function addRedirect(string $src, string $dst): int
    {
        $src = '/' . ltrim($src, '/');
        return ($src !== $dst && mb_strlen($src) <= 191)
            ? $this->db->execute('INSERT IGNORE INTO {redirects} (`source_path`, `target_url`, `status_code`, `is_active`) VALUES (:s, :t, 301, 1)', array('s' => $src, 't' => $dst))
            : 0;
    }

    private function cleanSlug(string $raw, string $fallback): string
    {
        $slug = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9_-]+/', '-', str_replace('/', '-', trim($raw))), '-'));
        return mb_substr($slug !== '' ? $slug : $fallback, 0, 191);
    }

    private function tableExists(string $table): bool
    {
        $stmt = $this->pdo()->prepare('SHOW TABLES LIKE :t');
        $stmt->execute(array('t' => $table));
        return $stmt->fetchColumn() !== false;
    }

    private function columnExists(string $table, string $column): bool
    {
        $stmt = $this->pdo()->prepare("SHOW COLUMNS FROM `{$table}` LIKE :c");
        $stmt->execute(array('c' => $column));
        return $stmt->fetchColumn() !== false;
    }

    private function pdo(): PDO
    {
        if ($this->extPdo === null) {
            throw new RuntimeException('Драйвер InstantCMS не инициализирован.');
        }
        return $this->extPdo;
    }
}
