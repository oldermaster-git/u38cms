<?php

declare(strict_types=1);

namespace App\Modules\SiteImport\Drivers;

use App\Core\Database;
use App\Modules\SiteImport\ImportDriverInterface;
use App\Modules\SiteImport\ImportResult;
use App\Services\ImageOptimizer;
use Dom\HTMLDocument;
use PDO;
use RuntimeException;

final class DanneoDriver implements ImportDriverInterface
{
    private string $sourceDir = '';
    private ?PDO $extPdo = null;
    private string $prefix = 'dn156';
    private bool $createRedirects = true;
    private bool $importPages = true;
    private bool $importArticles = true;
    private bool $importFaq = true;
    private bool $importDown = true;

    public function __construct(
        private readonly Database $db,
        private readonly ImageOptimizer $optimizer,
        private readonly string $rootDir
    ) {}

    public function configure(array $config): void
    {
        $rawPath = trim((string)($config['source_dir'] ?? ''));
        if ($rawPath === '') {
            throw new RuntimeException('Укажите путь к папке сайта Danneo на сервере.');
        }

        $real = realpath($rawPath);
        if ($real === false || !is_dir($real)) {
            throw new RuntimeException('Директория Danneo не найдена: ' . $rawPath);
        }

        $this->sourceDir       = rtrim($real, '/');
        $this->createRedirects = !empty($config['create_redirects']);
        $this->importPages     = !isset($config['dn_pages']) || !empty($config['dn_pages']);
        $this->importArticles  = !isset($config['dn_articles']) || !empty($config['dn_articles']);
        $this->importFaq       = !isset($config['dn_faq']) || !empty($config['dn_faq']);
        $this->importDown      = !isset($config['dn_down']) || !empty($config['dn_down']);

        $cfgFile = $this->sourceDir . '/core/config.php';
        if (!is_file($cfgFile)) {
            throw new RuntimeException('Не найден конфиг Danneo: ' . $cfgFile);
        }

        $creds = $this->readDanneoConfig($cfgFile);
        $this->prefix = $creds['prefix'];

        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=utf8mb4',
            $creds['host'],
            $creds['dbname']
        );

        try {
            $this->extPdo = new PDO($dsn, $creds['user'], $creds['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (\Throwable $e) {
            throw new RuntimeException('Ошибка подключения к БД Danneo (' . $creds['dbname'] . '): ' . $e->getMessage());
        }
    }

    public function scan(): array
    {
        $pdo = $this->pdo();
        $items = [];
        $warnings = [];
        $assetsCount = 0;

        // 1. Статические страницы (dn_pages)
        if ($this->importPages && $this->tableExists($this->prefix . '_pages')) {
            $stmt = $pdo->query("SELECT `paid`, `mods`, `cpu`, `title`, `image` FROM `{$this->prefix}_pages` WHERE `act` = 'yes' ORDER BY `paid` ASC");
            foreach ($stmt ? $stmt->fetchAll() : [] as $row) {
                $slug = $this->cleanSlug((string)($row['cpu'] ?: $row['mods']), 'page-' . $row['paid']);
                if (!empty($row['image'])) {
                    $assetsCount++;
                }
                $items[] = [
                    'source'      => '[pages] /' . ($row['mods'] ?: $row['cpu']),
                    'title'       => (string)$row['title'],
                    'target_slug' => '/' . $slug,
                ];
            }
        }

        // 2. Модули публикаций: news, article и клоны
        if ($this->importArticles) {
            foreach ($this->detectArticleModules() as $mod => $title) {
                $stmt = $pdo->query("SELECT `id`, `catid`, `cpu`, `title`, `image` FROM `{$this->prefix}_{$mod}` WHERE `act` = 'yes' ORDER BY `id` ASC");
                $cats = $this->fetchCategoriesMap($mod);

                foreach ($stmt ? $stmt->fetchAll() : [] as $row) {
                    $catSlug = $cats[(int)$row['catid']]['slug'] ?? $mod;
                    $postSlug = $this->cleanSlug((string)$row['cpu'], $mod . '-' . $row['id']);
                    if (!empty($row['image'])) {
                        $assetsCount++;
                    }
                    $items[] = [
                        'source'      => "[{$mod}] /{$mod}/" . ($row['cpu'] ?: $row['id']) . '.html',
                        'title'       => (string)$row['title'],
                        'target_slug' => "/blog/{$catSlug}/{$postSlug}",
                    ];
                }
            }
        }

        // 3. Архив документов (dn_down)
        if ($this->importDown && $this->tableExists($this->prefix . '_down')) {
            $stmt = $pdo->query("SELECT `id`, `catid`, `cpu`, `title`, `file`, `image` FROM `{$this->prefix}_down` WHERE `act` = 'yes' ORDER BY `id` ASC");
            foreach ($stmt ? $stmt->fetchAll() : [] as $row) {
                $fileSlug = $this->cleanSlug((string)$row['cpu'], 'doc-' . $row['id']);
                if (!empty($row['file']) && !str_starts_with((string)$row['file'], 'http')) {
                    $assetsCount++;
                }
                if (!empty($row['image'])) {
                    $assetsCount++;
                }
                $items[] = [
                    'source'      => '[down] /down/' . ($row['cpu'] ?: $row['id']) . '.html',
                    'title'       => (string)$row['title'],
                    'target_slug' => '/files/item/' . $fileSlug,
                ];
            }
        }

        // 4. Вопросы-ответы (dn_faq)
        if ($this->importFaq && $this->tableExists($this->prefix . '_faq')) {
            $cnt = (int)$pdo->query("SELECT COUNT(*) FROM `{$this->prefix}_faq` WHERE `act` = 'yes'")->fetchColumn();
            if ($cnt > 0) {
                $items[] = [
                    'source'      => '[faq] ' . $cnt . ' вопросов-ответов',
                    'title'       => 'Вопросы и ответы (FAQ)',
                    'target_slug' => '/faq',
                ];
            }
        }

        return [
            'summary'      => sprintf('Danneo 1.5.x (%s): найдено записей для переноса — %d, файлов и обложек — %d', $this->prefix, count($items), $assetsCount),
            'items'        => $items,
            'assets_count' => $assetsCount,
            'warnings'     => $warnings,
        ];
    }

    public function import(): ImportResult
    {
        $pdo = $this->pdo();
        $uploadsRoot = $this->resolveUploadsDir();
        $uploadDir = $uploadsRoot . '/imported';
        $filesUploadDir = $uploadDir . '/files';

        foreach ([$uploadDir, $filesUploadDir] as $dir) {
            if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
                throw new RuntimeException('Не удалось создать папку для загрузок: ' . $dir);
            }
        }

        $pagesImported = 0;
        $postsImported = 0;
        $assetsCopied = 0;
        $redirectsCreated = 0;
        $logs = [];
        $errors = [];

        // 1. Импорт статических страниц (dn_pages -> {pages})
        if ($this->importPages && $this->tableExists($this->prefix . '_pages')) {
            $stmt = $pdo->query("SELECT * FROM `{$this->prefix}_pages` ORDER BY `paid` ASC");
            foreach ($stmt ? $stmt->fetchAll() : [] as $row) {
                try {
                    $slug = $this->cleanSlug((string)($row['cpu'] ?: $row['mods']), 'page-' . $row['paid']);
                    $title = mb_substr(trim(html_entity_decode((string)$row['title'], ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?: 'Без названия', 0, 500);
                    $descr = mb_substr(trim(html_entity_decode((string)$row['descript'], ENT_QUOTES | ENT_HTML5, 'UTF-8')), 0, 255);
                    $isActive = ($row['act'] ?? 'yes') === 'yes' ? 1 : 0;

                    $rawHtml = trim((string)$row['textshort'] . "\n" . (string)$row['textmore']);
                    $content = $this->rewriteHtmlMedia($rawHtml, $uploadDir, $assetsCopied);

                    if (!empty($row['image'])) {
                        $coverUrl = $this->copyAsset((string)$row['image'], $uploadDir, $assetsCopied);
                        if ($coverUrl !== '') {
                            $alt = htmlspecialchars((string)($row['image_alt'] ?: $title), ENT_QUOTES, 'UTF-8');
                            $content = '<p><img src="' . $coverUrl . '" alt="' . $alt . '"></p>' . "\n" . $content;
                        }
                    }

                    $exists = $this->db->fetchOne('SELECT `id` FROM {pages} WHERE `slug` = :slug LIMIT 1', ['slug' => $slug]);
                    if ($exists !== null) {
                        $this->db->execute(
                            'UPDATE {pages} SET `title` = :t, `description` = :d, `content` = :c, `is_active` = :a WHERE `id` = :id',
                            ['t' => $title, 'd' => $descr, 'c' => $content, 'a' => $isActive, 'id' => (int)$exists['id']]
                        );
                    } else {
                        $this->db->execute(
                            'INSERT INTO {pages} (`slug`, `title`, `description`, `content`, `in_menu`, `is_active`, `sort_order`)
                             VALUES (:slug, :t, :d, :c, 0, :a, :sort)',
                            ['slug' => $slug, 't' => $title, 'd' => $descr, 'c' => $content, 'a' => $isActive, 'sort' => (int)$row['paid'] * 10]
                        );
                    }
                    $pagesImported++;
                    $logs[] = "Страница: /{$slug} ({$title})";

                    if ($this->createRedirects) {
                        $mods = trim((string)($row['mods'] ?? ''));
                        $cpu = trim((string)($row['cpu'] ?? ''));
                        $oldUrls = array_unique(array_filter([
                            $mods !== '' ? "/{$mods}/" : '',
                            $mods !== '' ? "/pages/{$mods}.html" : '',
                            ($mods !== '' && $cpu !== '') ? "/{$mods}/{$cpu}.html" : '',
                        ]));
                        foreach ($oldUrls as $old) {
                            if ($old !== '/' . $slug) {
                                $redirectsCreated += $this->addRedirect($old, '/' . $slug);
                            }
                        }
                    }
                } catch (\Throwable $e) {
                    $errors[] = 'Ошибка импорта страницы ID ' . ($row['paid'] ?? '?') . ': ' . $e->getMessage();
                }
            }
        }

        // 2. Импорт новостей, статей и клонов (news, article -> {blog_categories}, {blog_posts})
        if ($this->importArticles) {
            foreach ($this->detectArticleModules() as $mod => $modTitle) {
                $catMap = $this->syncModuleCategories($mod, $modTitle);
                $stmt = $pdo->query("SELECT * FROM `{$this->prefix}_{$mod}` ORDER BY `id` ASC");
                foreach ($stmt ? $stmt->fetchAll() : [] as $row) {
                    try {
                        $oldCatId = (int)($row['catid'] ?? 0);
                        $targetCat = $catMap[$oldCatId] ?? $catMap[0];

                        $rawCpu = trim((string)($row['cpu'] ?? ''));
                        $postSlug = $this->cleanSlug($rawCpu, $mod . '-' . $row['id']);
                        $title = mb_substr(trim(html_entity_decode((string)$row['title'], ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?: 'Без заголовка', 0, 500);
                        $descr = mb_substr(trim(html_entity_decode((string)$row['descript'], ENT_QUOTES | ENT_HTML5, 'UTF-8')), 0, 255);
                        $isActive = ($row['act'] ?? 'yes') === 'yes' ? 1 : 0;

                        $excerpt = $this->rewriteHtmlMedia(trim((string)$row['textshort']), $uploadDir, $assetsCopied);
                        $body = $this->rewriteHtmlMedia(trim((string)$row['textmore']), $uploadDir, $assetsCopied);
                        if ($body === '') {
                            $body = $excerpt;
                        }

                        $extraImages = $this->extractSerializedImages((string)($row['images'] ?? ''));
                        foreach ($extraImages as $exImg) {
                            $copiedUrl = $this->copyAsset($exImg, $uploadDir, $assetsCopied);
                            if ($copiedUrl !== '') {
                                $body .= "\n" . '<p><img src="' . $copiedUrl . '" alt=""></p>';
                            }
                        }

                        $cover = '';
                        if (!empty($row['image'])) {
                            $cover = $this->copyAsset((string)$row['image'], $uploadDir, $assetsCopied);
                        }

                        $ts = (int)(($row['stpublic'] ?? 0) > 0 ? $row['stpublic'] : ($row['public'] ?? time()));
                        $publishedAt = date('Y-m-d H:i:s', $ts > 0 ? $ts : time());

                        $existing = $this->db->fetchOne('SELECT `id` FROM {blog_posts} WHERE `slug` = :slug LIMIT 1', ['slug' => $postSlug]);
                        if ($existing !== null) {
                            $this->db->execute(
                                'UPDATE {blog_posts}
                                 SET `category_id` = :cat, `title` = :t, `description` = :d, `excerpt` = :ex, `content` = :c, `cover` = :cov, `is_active` = :act, `views` = :views, `published_at` = :pub
                                 WHERE `id` = :id',
                                [
                                    'cat'   => $targetCat['id'],
                                    't'     => $title,
                                    'd'     => $descr,
                                    'ex'    => $excerpt,
                                    'c'     => $body,
                                    'cov'   => $cover,
                                    'act'   => $isActive,
                                    'views' => (int)($row['hits'] ?? 0),
                                    'pub'   => $publishedAt,
                                    'id'    => (int)$existing['id'],
                                ]
                            );
                        } else {
                            $this->db->execute(
                                'INSERT INTO {blog_posts} (`category_id`, `slug`, `title`, `description`, `excerpt`, `content`, `cover`, `is_active`, `views`, `published_at`)
                                 VALUES (:cat, :slug, :t, :d, :ex, :c, :cov, :act, :views, :pub)',
                                [
                                    'cat'   => $targetCat['id'],
                                    'slug'  => $postSlug,
                                    't'     => $title,
                                    'd'     => $descr,
                                    'ex'    => $excerpt,
                                    'c'     => $body,
                                    'cov'   => $cover,
                                    'act'   => $isActive,
                                    'views' => (int)($row['hits'] ?? 0),
                                    'pub'   => $publishedAt,
                                ]
                            );
                        }

                        $postsImported++;

                        if ($this->createRedirects && $rawCpu !== '') {
                            $newUrl = '/news/' . $postSlug;
                            $oldCatCpu = $targetCat['old_cpu'] ?? '';
                            $oldPath = $oldCatCpu !== ''
                                ? "/{$mod}/{$oldCatCpu}/{$rawCpu}.html"
                                : "/{$mod}/{$rawCpu}.html";
                            $redirectsCreated += $this->addRedirect($oldPath, $newUrl);
                        }
                    } catch (\Throwable $e) {
                        $errors[] = "Ошибка импорта [{$mod}] ID " . ($row['id'] ?? '?') . ': ' . $e->getMessage();
                    }
                }
                $logs[] = "Модуль [{$mod}] ({$modTitle}): обработано.";
            }
        }

        // 3. Импорт архива документов (dn_down_cat, dn_down -> {file_categories}, {files})
        if ($this->importDown && $this->tableExists($this->prefix . '_down')) {
            $downCatMap = $this->syncDownCategories($redirectsCreated);
            $stmt = $pdo->query("SELECT * FROM `{$this->prefix}_down` ORDER BY `id` ASC");
            $filesCount = 0;

            foreach ($stmt ? $stmt->fetchAll() : [] as $row) {
                try {
                    $oldCatId = (int)($row['catid'] ?? 0);
                    $targetCat = $downCatMap[$oldCatId] ?? $downCatMap[0];

                    $rawCpu = trim((string)($row['cpu'] ?? ''));
                    $fileSlug = $this->cleanSlug($rawCpu, 'doc-' . $row['id']);
                    $title = mb_substr(trim(html_entity_decode((string)$row['title'], ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?: 'Документ #' . $row['id'], 0, 500);
                    $excerpt = trim((string)($row['textshort'] ?? ''));
                    $description = $this->rewriteHtmlMedia(trim((string)($row['textmore'] ?? '')), $uploadDir, $assetsCopied);
                    if ($description === '') {
                        $description = $excerpt;
                    }

                    if (!empty($row['image'])) {
                        $coverUrl = $this->copyAsset((string)$row['image'], $uploadDir, $assetsCopied);
                        if ($coverUrl !== '') {
                            $alt = htmlspecialchars((string)($row['image_alt'] ?: $title), ENT_QUOTES, 'UTF-8');
                            $description = '<p><img src="' . $coverUrl . '" alt="' . $alt . '"></p>' . "\n" . $description;
                        }
                    }

                    $rawFile = trim((string)($row['file'] ?? ''));
                    $filePath = '';
                    $externalUrl = '';
                    $fileName = '';
                    $fileExt = '';
                    $fileSize = 0;

                    if ($rawFile !== '') {
                        $parsedFilePath = parse_url($rawFile, PHP_URL_PATH);
                        $localCandidate = is_string($parsedFilePath) ? ltrim($parsedFilePath, '/') : '';
                        $isLocalUrl = (str_starts_with($rawFile, 'http://') || str_starts_with($rawFile, 'https://'))
                            && $localCandidate !== ''
                            && is_file($this->sourceDir . '/' . $localCandidate);

                        if ((str_starts_with($rawFile, 'http://') || str_starts_with($rawFile, 'https://')) && !$isLocalUrl) {
                            $externalUrl = mb_substr($rawFile, 0, 500);
                            $fileName = basename((string)$parsedFilePath);
                            $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                        } else {
                            $copiedDoc = $this->copyDocumentFile($isLocalUrl ? $localCandidate : $rawFile, $filesUploadDir, $assetsCopied);
                            if ($copiedDoc !== null) {
                                $filePath = $copiedDoc['url'];
                                $fileName = $copiedDoc['name'];
                                $fileExt = $copiedDoc['ext'];
                                $fileSize = $copiedDoc['size'];
                            } else {
                                $errors[] = "Файл не найден на диске для документа ID {$row['id']}: {$rawFile}";
                            }
                        }
                    }

                    $isActive = ($row['act'] ?? 'yes') === 'yes' ? 1 : 0;
                    $downloads = (int)($row['trans'] ?? 0);
                    $version = mb_substr(trim((string)($row['relis'] ?? '')), 0, 50);
                    $ts = (int)(($row['stpublic'] ?? 0) > 0 ? $row['stpublic'] : ($row['public'] ?? time()));
                    $createdAt = date('Y-m-d H:i:s', $ts > 0 ? $ts : time());

                    $existing = $this->db->fetchOne('SELECT `id` FROM {files} WHERE `slug` = :slug LIMIT 1', ['slug' => $fileSlug]);
                    if ($existing !== null) {
                        $this->db->execute(
                            'UPDATE {files}
                             SET `category_id` = :cat, `title` = :t, `excerpt` = :ex, `description` = :d,
                                 `file_path` = :fp, `external_url` = :ext_url, `file_name` = :fn, `file_ext` = :fe,
                                 `file_size` = :fs, `version` = :ver, `downloads` = :dl, `is_active` = :act, `created_at` = :ca
                             WHERE `id` = :id',
                            [
                                'cat'     => $targetCat['id'],
                                't'       => $title,
                                'ex'      => $excerpt,
                                'd'       => $description,
                                'fp'      => mb_substr($filePath, 0, 191),
                                'ext_url' => $externalUrl,
                                'fn'      => mb_substr($fileName, 0, 191),
                                'fe'      => mb_substr($fileExt, 0, 20),
                                'fs'      => $fileSize,
                                'ver'     => $version,
                                'dl'      => $downloads,
                                'act'     => $isActive,
                                'ca'      => $createdAt,
                                'id'      => (int)$existing['id'],
                            ]
                        );
                    } else {
                        $this->db->execute(
                            'INSERT INTO {files} (`category_id`, `slug`, `title`, `excerpt`, `description`, `file_path`, `external_url`, `file_name`, `file_ext`, `file_size`, `version`, `downloads`, `sort_order`, `is_active`, `created_at`)
                             VALUES (:cat, :slug, :t, :ex, :d, :fp, :ext_url, :fn, :fe, :fs, :ver, :dl, :sort, :act, :ca)',
                            [
                                'cat'     => $targetCat['id'],
                                'slug'    => mb_substr($fileSlug, 0, 191),
                                't'       => $title,
                                'ex'      => $excerpt,
                                'd'       => $description,
                                'fp'      => mb_substr($filePath, 0, 191),
                                'ext_url' => $externalUrl,
                                'fn'      => mb_substr($fileName, 0, 191),
                                'fe'      => mb_substr($fileExt, 0, 20),
                                'fs'      => $fileSize,
                                'ver'     => $version,
                                'dl'      => $downloads,
                                'sort'    => (int)$row['id'] * 10,
                                'act'     => $isActive,
                                'ca'      => $createdAt,
                            ]
                        );
                    }

                    $filesCount++;

                    if ($this->createRedirects && $rawCpu !== '') {
                        $newUrl = '/files/item/' . $fileSlug;
                        $oldCatCpu = $targetCat['old_cpu'] ?? '';
                        $oldPaths = array_unique(array_filter([
                            $oldCatCpu !== '' ? "/down/{$oldCatCpu}/{$rawCpu}.html" : '',
                            "/down/{$rawCpu}.html",
                        ]));
                        foreach ($oldPaths as $oldPath) {
                            $redirectsCreated += $this->addRedirect($oldPath, $newUrl);
                        }
                    }
                } catch (\Throwable $e) {
                    $errors[] = 'Ошибка импорта документа ID ' . ($row['id'] ?? '?') . ': ' . $e->getMessage();
                }
            }
            $logs[] = "Архив документов [down]: импортировано файлов — {$filesCount}.";
            if ($this->createRedirects) {
                $redirectsCreated += $this->addRedirect('/files/', '/files');
            }
        }

        // 4. Импорт FAQ (dn_faq -> единая сводная страница /faq)
        if ($this->importFaq && $this->tableExists($this->prefix . '_faq')) {
            $rows = $pdo->query("SELECT * FROM `{$this->prefix}_faq` WHERE `act` = 'yes' ORDER BY `id` ASC")?->fetchAll() ?: [];
            if (!empty($rows)) {
                $faqHtml = '<div class="u38-faq-list">' . "\n";
                foreach ($rows as $f) {
                    $q = htmlspecialchars(trim((string)$f['quest']), ENT_QUOTES, 'UTF-8');
                    $a = $this->rewriteHtmlMedia(trim((string)$f['answer']), $uploadDir, $assetsCopied);
                    $faqHtml .= '<details style="margin-bottom: 1rem;"><summary><strong>' . $q . '</strong></summary><div style="margin-top: .5rem;">' . $a . '</div></details>' . "\n";
                }
                $faqHtml .= '</div>';

                $exists = $this->db->fetchOne('SELECT `id` FROM {pages} WHERE `slug` = :s LIMIT 1', ['s' => 'faq']);
                if ($exists === null) {
                    $this->db->execute(
                        'INSERT INTO {pages} (`slug`, `title`, `description`, `content`, `in_menu`, `is_active`, `sort_order`)
                         VALUES (\'faq\', \'Вопросы и ответы\', \'Часто задаваемые вопросы\', :c, 1, 1, 90)',
                        ['c' => $faqHtml]
                    );
                } else {
                    $this->db->execute('UPDATE {pages} SET `content` = :c WHERE `id` = :id', ['c' => $faqHtml, 'id' => (int)$exists['id']]);
                }
                $pagesImported++;
                $logs[] = 'Импортирован раздел FAQ (' . count($rows) . ' вопросов) -> /faq';
                if ($this->createRedirects) {
                    $redirectsCreated += $this->addRedirect('/faq/', '/faq');
                }
            }
        }

        return new ImportResult(
            pagesImported: $pagesImported,
            postsImported: $postsImported,
            assetsCopied: $assetsCopied,
            redirectsCreated: $redirectsCreated,
            logs: $logs,
            errors: $errors
        );
    }

    private function syncDownCategories(int &$redirectsCreated): array
    {
        $result = [];
        $defId = $this->ensureFileCategory('documents', 'Документы СНТ', 'Общие документы товарищества', 10);
        $result[0] = ['id' => $defId, 'slug' => 'documents', 'old_cpu' => ''];

        if (!$this->tableExists($this->prefix . '_down_cat')) {
            return $result;
        }

        $stmt = $this->pdo()->query("SELECT * FROM `{$this->prefix}_down_cat` ORDER BY `posit` ASC, `catid` ASC");
        foreach ($stmt ? $stmt->fetchAll() : [] as $cat) {
            $oldId = (int)$cat['catid'];
            $oldCpu = trim((string)$cat['catcpu']);
            $slug = mb_substr($this->cleanSlug($oldCpu, 'down-cat-' . $oldId), 0, 191);
            $title = mb_substr(trim(html_entity_decode((string)$cat['catname'], ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?: 'Раздел #' . $oldId, 0, 500);
            $descr = trim((string)($cat['catdesc'] ?: $cat['descript']));
            $sortOrder = (int)($cat['posit'] ?? 50);

            $newId = $this->ensureFileCategory($slug, $title, $descr, $sortOrder);
            $result[$oldId] = ['id' => $newId, 'slug' => $slug, 'old_cpu' => $oldCpu];

            if ($this->createRedirects && $oldCpu !== '') {
                $redirectsCreated += $this->addRedirect("/down/{$oldCpu}/", "/files/{$slug}");
            }
        }

        return $result;
    }

    private function ensureFileCategory(string $slug, string $title, string $descr, int $sortOrder): int
    {
        $row = $this->db->fetchOne('SELECT `id` FROM {file_categories} WHERE `slug` = :s LIMIT 1', ['s' => $slug]);
        if ($row !== null) {
            $this->db->execute(
                'UPDATE {file_categories} SET `title` = :t, `description` = :d, `sort_order` = :o WHERE `id` = :id',
                ['t' => $title, 'd' => $descr, 'o' => $sortOrder, 'id' => (int)$row['id']]
            );
            return (int)$row['id'];
        }

        $this->db->execute(
            'INSERT INTO {file_categories} (`slug`, `title`, `description`, `sort_order`, `is_active`) VALUES (:s, :t, :d, :o, 1)',
            ['s' => $slug, 't' => $title, 'd' => $descr, 'o' => $sortOrder]
        );
        $inserted = $this->db->fetchOne('SELECT `id` FROM {file_categories} WHERE `slug` = :s LIMIT 1', ['s' => $slug]);
        return (int)($inserted['id'] ?? 1);
    }

    private function copyDocumentFile(string $relPath, string $destDir, int &$assetsCopied): ?array
    {
        $cleanRel = ltrim($relPath, '/');
        $candidate = realpath($this->sourceDir . '/' . $cleanRel);
        if ($candidate === false || !str_starts_with($candidate, $this->sourceDir) || !is_file($candidate)) {
            return null;
        }

        $origName = basename($candidate);
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $safeName = 'doc_' . substr(md5($candidate), 0, 8) . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $origName);
        $destPath = $destDir . '/' . $safeName;

        if (!is_file($destPath) && copy($candidate, $destPath)) {
            $assetsCopied++;
        }

        if (!is_file($destPath)) {
            return null;
        }

        return [
            'url'  => '/uploads/imported/files/' . $safeName,
            'name' => $origName,
            'ext'  => $ext,
            'size' => (int)filesize($destPath),
        ];
    }

    private function readDanneoConfig(string $cfgFile): array
    {
        $code = (string)file_get_contents($cfgFile);
        $extract = static function (string $var) use ($code): string {
            if (preg_match('/\$' . preg_quote($var, '/') . '\s*=\s*[\'"]([^\'"]*)[\'"]\s*;/', $code, $m)) {
                return $m[1];
            }
            return '';
        };

        $dbname = $extract('namebase');
        if ($dbname === '') {
            throw new RuntimeException('Не удалось прочитать имя БД ($namebase) из core/config.php');
        }

        return [
            'host'   => $extract('hostname') ?: 'localhost',
            'user'   => $extract('nameuser'),
            'pass'   => $extract('password'),
            'dbname' => $dbname,
            'prefix' => $extract('basepref') ?: 'dn156',
        ];
    }

    private function detectArticleModules(): array
    {
        $stmt = $this->pdo()->query("SHOW TABLES LIKE '{$this->prefix}_%_cat'");
        $catTables = $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
        $knownNames = ['news' => 'Новости', 'article' => 'Статьи', 'tips' => 'Советы'];
        $modules = [];
        foreach ($catTables as $catTable) {
            if (!preg_match('/^' . preg_quote($this->prefix, '/') . '_([a-z0-9_]+)_cat$/i', (string)$catTable, $m)) {
                continue;
            }
            $mod = $m[1];
            if (in_array($mod, ['photos', 'video', 'faq', 'down', 'firm', 'firms'], true)) {
                continue;
            }
            if ($this->tableExists("{$this->prefix}_{$mod}")) {
                $cols = $this->pdo()->query("SHOW COLUMNS FROM `{$this->prefix}_{$mod}` LIKE 'textshort'")?->fetchAll() ?: [];
                if (!empty($cols)) {
                    $modules[$mod] = $knownNames[$mod] ?? ucfirst($mod);
                }
            }
        }
        return $modules;
    }

    private function fetchCategoriesMap(string $mod): array
    {
        $map = [];
        $stmt = $this->pdo()->query("SELECT `catid`, `catcpu`, `catname` FROM `{$this->prefix}_{$mod}_cat`");
        foreach ($stmt ? $stmt->fetchAll() : [] as $c) {
            $map[(int)$c['catid']] = [
                'slug'  => $this->cleanSlug((string)$c['catcpu'], $mod . '-cat-' . $c['catid']),
                'title' => (string)$c['catname'],
            ];
        }
        return $map;
    }

    private function syncModuleCategories(string $mod, string $defaultTitle): array
    {
        $result = [];
        $defSlug = $this->cleanSlug($mod, 'mod-' . $mod);
        $defId = $this->ensureBlogCategory($defSlug, $defaultTitle, '', 10);
        $result[0] = ['id' => $defId, 'slug' => $defSlug, 'old_cpu' => ''];
        $stmt = $this->pdo()->query("SELECT * FROM `{$this->prefix}_{$mod}_cat` ORDER BY `posit` ASC, `catid` ASC");
        foreach ($stmt ? $stmt->fetchAll() : [] as $cat) {
            $oldId = (int)$cat['catid'];
            $oldCpu = trim((string)$cat['catcpu']);
            $slug = $this->cleanSlug($oldCpu, $mod . '-cat-' . $oldId);
            $title = mb_substr(trim(html_entity_decode((string)$cat['catname'], ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?: $defaultTitle, 0, 500);
            $descr = mb_substr(trim((string)$cat['descript'] ?: (string)$cat['catdesc']), 0, 255);
            $newId = $this->ensureBlogCategory($slug, $title, $descr, (int)($cat['posit'] ?? 0));
            $result[$oldId] = ['id' => $newId, 'slug' => $slug, 'old_cpu' => $oldCpu];
            if ($this->createRedirects && $oldCpu !== '') {
                $this->addRedirect("/{$mod}/{$oldCpu}", "/news/{$slug}");
            }
        }
        return $result;
    }

    private function ensureBlogCategory(string $slug, string $title, string $descr, int $sortOrder): int
    {
        $row = $this->db->fetchOne('SELECT `id` FROM {blog_categories} WHERE `slug` = :s LIMIT 1', ['s' => $slug]);
        if ($row !== null) {
            return (int)$row['id'];
        }
        $this->db->execute(
            'INSERT INTO {blog_categories} (`slug`, `title`, `description`, `sort_order`) VALUES (:s, :t, :d, :o)',
            ['s' => $slug, 't' => $title, 'd' => $descr, 'o' => $sortOrder]
        );
        $inserted = $this->db->fetchOne('SELECT `id` FROM {blog_categories} WHERE `slug` = :s LIMIT 1', ['s' => $slug]);
        return (int)($inserted['id'] ?? 1);
    }

    private function rewriteHtmlMedia(string $html, string $uploadDir, int &$assetsCopied): string
    {
        if ($html === '' || (!str_contains($html, '<img') && !str_contains($html, 'up/'))) {
            return $html;
        }
        $doc = HTMLDocument::createFromString('<div>' . $html . '</div>', LIBXML_NOERROR);
        $wrapper = $doc->querySelector('div');
        if ($wrapper === null) {
            return $html;
        }
        foreach ($wrapper->querySelectorAll('img[src]') as $img) {
            $src = trim((string)$img->getAttribute('src'));
            $newUrl = $this->copyAsset($src, $uploadDir, $assetsCopied);
            if ($newUrl !== '') {
                $img->setAttribute('src', $newUrl);
            }
        }
        return trim($wrapper->innerHTML);
    }

    private function copyAsset(string $relOrUrl, string $uploadDir, int &$assetsCopied): string
    {
        $clean = trim($relOrUrl);
        if ($clean === '' || str_starts_with($clean, 'data:')) {
            return '';
        }
        $parsedPath = parse_url($clean, PHP_URL_PATH);
        if (!is_string($parsedPath) || $parsedPath === '') {
            return '';
        }
        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            $host = (string)parse_url($clean, PHP_URL_HOST);
            $siteFolder = basename($this->sourceDir);
            if ($host !== '' && !str_contains($host, $siteFolder) && !str_starts_with($parsedPath, '/up/')) {
                return '';
            }
        }
        $relPath = ltrim($parsedPath, '/');
        $candidate = realpath($this->sourceDir . '/' . $relPath);
        if ($candidate === false || !str_starts_with($candidate, $this->sourceDir) || !is_file($candidate)) {
            return '';
        }
        $ext = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));
        $safeName = 'dn_' . substr(md5($candidate), 0, 8) . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($candidate));
        $destPath = $uploadDir . '/' . $safeName;
        if (!is_file($destPath) && copy($candidate, $destPath)) {
            $assetsCopied++;
            if (in_array($ext, ['jpg', 'jpeg', 'png'], true) && method_exists($this->optimizer, 'optimize')) {
                try {
                    $this->optimizer->optimize($destPath);
                } catch (\Throwable) {
                }
            }
        }
        return is_file($destPath) ? '/uploads/imported/' . $safeName : '';
    }

    private function extractSerializedImages(string $raw): array
    {
        $raw = trim($raw);
        if ($raw === '') {
            return [];
        }
        $data = @unserialize($raw, ['allowed_classes' => false]);
        if (!is_array($data)) {
            return [];
        }
        $urls = [];
        foreach ($data as $item) {
            if (is_string($item) && $item !== '') {
                $urls[] = $item;
            } elseif (is_array($item) && !empty($item['image'])) {
                $urls[] = (string)$item['image'];
            }
        }
        return $urls;
    }

    private function addRedirect(string $sourcePath, string $targetUrl): int
    {
        $sourcePath = '/' . ltrim($sourcePath, '/');
        if ($sourcePath === $targetUrl || mb_strlen($sourcePath) > 255) {
            return 0;
        }
        return $this->db->execute(
            'INSERT IGNORE INTO {redirects} (`source_path`, `target_url`, `status_code`, `is_active`) VALUES (:s, :t, 301, 1)',
            ['s' => $sourcePath, 't' => $targetUrl]
        );
    }

    private function cleanSlug(string $raw, string $fallback): string
    {
        $raw = preg_replace('/\.html?$/i', '', trim($raw)) ?? '';
        $slug = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9_-]+/', '-', $raw), '-'));
        return mb_substr($slug !== '' ? $slug : $fallback, 0, 250);
    }

    private function tableExists(string $table): bool
    {
        $stmt = $this->pdo()->prepare('SHOW TABLES LIKE :t');
        $stmt->execute(['t' => $table]);
        return $stmt->fetchColumn() !== false;
    }

    private function pdo(): PDO
    {
        if ($this->extPdo === null) {
            throw new RuntimeException('Драйвер Danneo не инициализирован.');
        }
        return $this->extPdo;
    }

    private function resolveUploadsDir(): string
    {
        return is_dir($this->rootDir . '/public/uploads')
            ? $this->rootDir . '/public/uploads'
            : $this->rootDir . '/uploads';
    }
}
