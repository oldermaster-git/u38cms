<?php

declare(strict_types=1);

/**
 * Менеджер модулей u38 CMS: включение/выключение и установка из удалённого каталога u38.ru
 * Файл: src/Services/ModuleManager.php
 */

namespace App\Services;

use App\Core\Cache;
use App\Core\Database;
use RuntimeException;
use ZipArchive;

final class ModuleManager
{
    private const CATALOG_URL = 'https://u38.ru' . '/dist/modules.json';

    /** @var array<string, bool>|null */
    private ?array $states = null;

    public function __construct(
        private readonly Database $db,
        private readonly Cache $cache,
        private readonly string $rootDir
    ) {}

    /**
     * Встроенные модули системы (системные помечены core => true и не отключаются)
     * @return array<string, array{title: string, description: string, version: string, core: bool, admin_url?: string}>
     */
    public function getBuiltInModules(): array
    {
        $vFile = $this->rootDir . '/core/version.php';
        $ver = is_file($vFile) ? (string)(require $vFile) : '1.1.0';

        return [
            'pages' => [
                'title'       => 'Страницы и Устав',
                'description' => 'Базовый модуль статических страниц, главной страницы и лицензии.',
                'version'     => $ver,
                'core'        => true,
                'admin_url'   => '/admin',
            ],
            'blog' => [
                'title'       => 'Блог, категории и теги',
                'description' => 'Публикация статей, рубрикатор, облако тегов и генерация RSS-ленты (/feed.xml).',
                'version'     => $ver,
                'core'        => false,
                'admin_url'   => '/admin/blog',
            ],
            'reference' => [
                'title'       => 'Двухуровневый статьи',
                'description' => 'База знаний и документация с вложенными разделами и виджетом на главной.',
                'version'     => $ver,
                'core'        => false,
                'admin_url'   => '/admin/reference',
            ],
            'albums' => [
                'title'       => 'Фотоальбомы и галереи',
                'description' => 'Фотогалереи с автоконвертацией в WebP, обложками и лайтбоксом 1:1.',
                'version'     => $ver,
                'core'        => false,
                'admin_url'   => '/admin/albums',
            ],
            'files' => [
                'title'       => 'Каталог файлов',
                'description' => 'Файловый архив с категориями, счётчиком скачиваний и описаниями релизов.',
                'version'     => $ver,
                'core'        => false,
                'admin_url'   => '/admin/files',
            ],
            'comments' => [
                'title'       => 'Древовидные комментарии',
                'description' => 'Обсуждения к статьям, файлам и фото с премодерацией, антиспамом и баном по IP.',
                'version'     => $ver,
                'core'        => false,
                'admin_url'   => '/admin/comments',
            ],
            'feedback' => [
                'title'       => 'Обратная связь (Заявки)',
                'description' => 'Публичная форма обратной связи (/feedback) и журнал входящих сообщений в админке.',
                'version'     => $ver,
                'core'        => false,
                'admin_url'   => '/admin/feedback',
            ],
            'ctypes' => [
                'title'       => 'Конструктор типов контента',
                'description' => 'Создание и клонирование пользовательских разделов (каталоги, объявления, портфолио).',
                'version'     => $ver,
                'core'        => false,
                'admin_url'   => '/admin/ctypes',
            ],
            'search' => [
                'title'       => 'Поиск по сайту',
                'description' => 'Полнотекстовый поиск по страницам, блогу, статьям, альбомам и файлам (/search).',
                'version'     => $ver,
                'core'        => false,
            ],
        ];
    }

    /**
     * Возвращает все локально установленные модули (встроенные + скачанные в src/Modules/*)
     * @return array<string, array<string, mixed>>
     */
    /**
     * Возвращает все локально установленные модули (встроенные + скачанные в src/Modules/*)
     * @return array<string, array<string, mixed>>
     */
    public function getInstalledModules(): array
    {
        $dirMap = [
            'pages'     => 'Pages',
            'blog'      => 'Blog',
            'reference' => 'Reference',
            'albums'    => 'Albums',
            'files'     => 'Files',
            'comments'  => 'Comments',
            'feedback'  => 'Feedback',
            'ctypes'    => 'ContentTypes',
            'search'    => 'Search',
        ];

        $modules = [];
        foreach ($this->getBuiltInModules() as $key => $meta) {
            $folder = $dirMap[$key] ?? ucfirst($key);
            if (!is_dir($this->rootDir . '/src/Modules/' . $folder)) {
                continue; // Модуль был физически удалён с диска
            }
            $modules[$key] = $meta + [
                'key'     => $key,
                'enabled' => $this->isEnabled($key),
                'custom'  => false,
            ];
        }

        // Сканируем внешние модули, у которых есть манифест src/Modules/{Name}/module.json
        $modulesDir = $this->rootDir . '/src/Modules';
        if (is_dir($modulesDir)) {
            foreach (scandir($modulesDir) ?: [] as $dir) {
                if ($dir === '.' || $dir === '..' || !is_dir($modulesDir . '/' . $dir)) {
                    continue;
                }
                $manifestPath = $modulesDir . '/' . $dir . '/module.json';
                if (!is_file($manifestPath)) {
                    continue;
                }
                $data = json_decode((string)file_get_contents($manifestPath), true);
                if (!is_array($data)) {
                    continue;
                }
                $key = strtolower(preg_replace('/[^a-z0-9_-]/i', '', (string)($data['key'] ?? $dir)) ?: $dir);
                if (isset($modules[$key])) {
                    continue;
                }
                $modules[$key] = [
                    'key'         => $key,
                    'dir'         => $dir,
                    'title'       => (string)($data['title'] ?? $dir),
                    'description' => (string)($data['description'] ?? ''),
                    'version'     => (string)($data['version'] ?? '1.0.0'),
                    'core'        => false,
                    'custom'      => true,
                    'admin_url'   => (string)($data['admin_url'] ?? ''),
                    'enabled'     => $this->isEnabled($key),
                ];
            }
        }

        return $modules;
    }

    /**
     * Проверяет, включён ли модуль (быстрый статический хелпер для routes.php и templates)
     */
    public static function active(string $key, ?string $rootDir = null): bool
    {
        $key = strtolower(trim($key));
        if (in_array($key, ['pages', 'admin', 'auth', 'menu', 'blocks', 'seo'], true)) {
            return true;
        }
        $base = $rootDir ?? (defined('ROOT_DIR') ? ROOT_DIR : dirname(__DIR__, 2));
        $file = $base . '/config/modules.php';
        if (!is_file($file)) {
            return true;
        }
        $states = require $file;
        if (!is_array($states)) {
            return true;
        }
        return $states[$key] ?? true;
    }

    public function isEnabled(string $key): bool
    {
        $builtIn = $this->getBuiltInModules();
        if (!empty($builtIn[$key]['core'])) {
            return true;
        }
        $states = $this->loadStates();
        return $states[$key] ?? true;
    }

    public function setEnabled(string $key, bool $enabled): void
    {
        $key = strtolower(preg_replace('/[^a-z0-9_-]/i', '', $key) ?? '');
        if ($key === '') {
            throw new RuntimeException('Некорректный идентификатор модуля.');
        }

        $builtIn = $this->getBuiltInModules();
        if (!empty($builtIn[$key]['core'])) {
            throw new RuntimeException('Системный модуль нельзя отключить.');
        }

        $states = $this->loadStates();
        $states[$key] = $enabled;
        $this->saveStates($states);
        $this->cache->clear();
    }
        /**
     * Полностью удаляет файлы модуля (и опционально его таблицы БД)
     */
    public function uninstall(string $key, bool $dropTables = false): void
    {
        $key = strtolower(preg_replace('/[^a-z0-9_-]/i', '', $key) ?? '');
        if ($key === '') {
            throw new RuntimeException('Некорректный идентификатор модуля.');
        }

        $builtIn = $this->getBuiltInModules();
        if (!empty($builtIn[$key]['core'])) {
            throw new RuntimeException('Системный модуль ядра удалить невозможно.');
        }

        // Карта путей и таблиц для встроенных модулей
        $map = [
            'blog' => [
                'paths'  => [
                    'src/Modules/Blog',
                    'src/Modules/Admin/AdminBlogController.php',
                    'templates/blog',
                    'templates/admin/blog_posts.php',
                    'templates/admin/blog_post_form.php',
                    'templates/admin/blog_categories.php',
                    'templates/admin/blog_category_form.php',
                ],
                'tables' => ['blog_posts', 'blog_categories'],
            ],
            'reference' => [
                'paths'  => [
                    'src/Modules/Reference',
                    'src/Modules/Admin/AdminReferenceController.php',
                    'templates/reference',
                    'templates/admin/reference.php',
                    'templates/admin/reference_form.php',
                    'templates/admin/reference_categories.php',
                ],
                'tables' => ['reference_articles', 'reference_categories'],
            ],
            'albums' => [
                'paths'  => [
                    'src/Modules/Albums',
                    'src/Modules/Admin/AdminAlbumsController.php',
                    'templates/albums',
                    'templates/admin/albums.php',
                    'templates/admin/album_form.php',
                    'templates/admin/album_photos.php',
                ],
                'tables' => ['album_photos', 'albums'],
            ],
            'files' => [
                'paths'  => [
                    'src/Modules/Files',
                    'src/Modules/Admin/AdminFilesController.php',
                    'templates/files',
                    'templates/admin/files.php',
                    'templates/admin/file_form.php',
                    'templates/admin/file_categories.php',
                ],
                'tables' => ['files', 'file_categories'],
            ],
            'comments' => [
                'paths'  => [
                    'src/Modules/Comments',
                    'src/Modules/Admin/AdminCommentController.php',
                    'templates/admin/comments.php',
                ],
                'tables' => ['comments', 'banned_ips'],
            ],
            'feedback' => [
                'paths'  => [
                    'src/Modules/Feedback',
                    'src/Modules/Admin/AdminFeedbackController.php',
                    'templates/feedback',
                    'templates/admin/feedback.php',
                ],
                'tables' => ['feedback'],
            ],
            'ctypes' => [
                'paths'  => [
                    'src/Modules/ContentTypes',
                    'src/Modules/Admin/AdminContentTypesController.php',
                    'templates/ctypes',
                    'templates/admin/ctypes.php',
                    'templates/admin/ctype_items.php',
                    'templates/admin/ctype_item_form.php',
                    'templates/admin/ctype_categories.php',
                ],
                'tables' => ['ctype_items', 'ctype_categories', 'ctypes'],
            ],
            'search' => [
                'paths'  => [
                    'src/Modules/Search',
                    'templates/search',
                ],
                'tables' => [],
            ],
        ];

        $pathsToDelete = [];
        $tablesToDrop  = [];

        if (isset($map[$key])) {
            $pathsToDelete = $map[$key]['paths'];
            $tablesToDrop  = $map[$key]['tables'];
        } else {
            // Внешний модуль из src/Modules/{Dir}
            $installed = $this->getInstalledModules();
            $dirName = (string)($installed[$key]['dir'] ?? ucfirst($key));
            $manifestFile = $this->rootDir . '/src/Modules/' . $dirName . '/module.json';
            if (is_file($manifestFile)) {
                $meta = json_decode((string)file_get_contents($manifestFile), true);
                if (is_array($meta)) {
                    $pathsToDelete = is_array($meta['paths'] ?? null) ? $meta['paths'] : ["src/Modules/{$dirName}", "templates/{$key}"];
                    $tablesToDrop  = is_array($meta['tables'] ?? null) ? $meta['tables'] : [];
                }
            } else {
                $pathsToDelete = ["src/Modules/{$dirName}", "templates/{$key}"];
            }
        }

        // Удаляем файлы и папки модуля
        foreach ($pathsToDelete as $rel) {
            $rel = trim((string)$rel, '/');
            if ($rel === '' || str_contains($rel, '..')) {
                continue;
            }
            $full = $this->rootDir . '/' . $rel;
            $this->deletePath($full);
        }

        // Опционально удаляем таблицы модуля из БД
        if ($dropTables && !empty($tablesToDrop)) {
            $this->db->execute('SET FOREIGN_KEY_CHECKS = 0');
            foreach ($tablesToDrop as $tbl) {
                $cleanTbl = preg_replace('/[^a-z0-9_]/i', '', (string)$tbl);
                if ($cleanTbl !== '') {
                    $this->db->execute("DROP TABLE IF EXISTS `{{$cleanTbl}}`");
                }
            }
            $this->db->execute('SET FOREIGN_KEY_CHECKS = 1');
        }

        // Убираем запись о модуле из config/modules.php
        $states = $this->loadStates();
        unset($states[$key]);
        $this->saveStates($states);
        $this->cache->clear();
    }

    private function deletePath(string $path): void
    {
        if (!file_exists($path) && !is_link($path)) {
            return;
        }
        if (is_file($path) || is_link($path)) {
            @unlink($path);
            return;
        }
        $items = scandir($path) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $this->deletePath($path . '/' . $item);
        }
        @rmdir($path);
    }

    /**
     * Загружает каталог доступных модулей с официального сайта u38.ru
     * @return array<int, array<string, mixed>>
     */
    public function fetchRemoteCatalog(bool $force = false): array
    {
        $cacheFile = $this->rootDir . '/storage/cache/remote_modules.json';

        if (!$force && is_file($cacheFile) && (time() - filemtime($cacheFile)) < 3600) {
            $raw = (string)file_get_contents($cacheFile);
        } else {
            $ctx = stream_context_create([
                'http' => [
                    'timeout'    => 6,
                    'user_agent' => 'u38-CMS-ModuleManager',
                ],
            ]);
            $raw = @file_get_contents(self::CATALOG_URL, false, $ctx);
            if ($raw === false) {
                return [];
            }
            if (is_dir(dirname($cacheFile))) {
                @file_put_contents($cacheFile, $raw);
            }
        }

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            return [];
        }

        $list = $data['modules'] ?? $data;
        return is_array($list) ? array_values(array_filter($list, 'is_array')) : [];
    }

    /**
     * Скачивает ZIP-архив модуля с u38.ru, проверяет SHA-256, распаковывает и накатывает SQL
     */
    public function installFromRemote(string $moduleKey): string
    {
        $catalog = $this->fetchRemoteCatalog(true);
        $target = null;

        foreach ($catalog as $item) {
            if (strtolower((string)($item['key'] ?? '')) === strtolower($moduleKey)) {
                $target = $item;
                break;
            }
        }

        if ($target === null) {
            throw new RuntimeException('Модуль не найден в официальном каталоге u38.ru.');
        }

        $packageUrl  = (string)($target['package_url'] ?? '');
        $expectedSha = (string)($target['sha256'] ?? '');
        $title       = (string)($target['title'] ?? $moduleKey);

        if ($packageUrl === '' || $expectedSha === '') {
            throw new RuntimeException('В каталоге u38.ru не указана ссылка на архив или контрольная сумма SHA-256.');
        }

        $ctx = stream_context_create(['http' => ['timeout' => 30]]);
        $zipData = @file_get_contents($packageUrl, false, $ctx);
        if ($zipData === false) {
            throw new RuntimeException('Не удалось скачать архив модуля с u38.ru.');
        }
        if (!hash_equals($expectedSha, hash('sha256', $zipData))) {
            throw new RuntimeException('Ошибка целостности пакета: SHA-256 не совпадает.');
        }

        $tmpDir = $this->rootDir . '/storage/cache';
        if (!is_dir($tmpDir)) {
            @mkdir($tmpDir, 0775, true);
        }
        $tmpZip = $tmpDir . '/u38_mod_' . bin2hex(random_bytes(6)) . '.zip';
        file_put_contents($tmpZip, $zipData);

        $zip = new ZipArchive();
        if ($zip->open($tmpZip) !== true) {
            @unlink($tmpZip);
            throw new RuntimeException('Не удалось открыть ZIP-архив модуля.');
        }

        $installSql = null;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = $zip->getNameIndex($i);
            if ($entry === false || str_contains($entry, '..')) {
                continue;
            }

            // Запрещаем перезаписывать конфигурацию и системное ядро
            if (
                $entry === 'config/config.php' ||
                $entry === 'index.php' ||
                $entry === 'install.php' ||
                str_starts_with($entry, 'src/Core/')
            ) {
                continue;
            }

            if ($entry === 'install.sql') {
                $stream = $zip->getStream($entry);
                if ($stream !== false) {
                    $installSql = (string)stream_get_contents($stream);
                    fclose($stream);
                }
                continue;
            }

            $targetPath = $this->rootDir . '/' . ltrim($entry, '/');
            if (str_ends_with($entry, '/')) {
                if (!is_dir($targetPath)) {
                    @mkdir($targetPath, 0755, true);
                }
                continue;
            }

            $parentDir = dirname($targetPath);
            if (!is_dir($parentDir)) {
                @mkdir($parentDir, 0755, true);
            }

            $stream = $zip->getStream($entry);
            if ($stream !== false) {
                file_put_contents($targetPath, stream_get_contents($stream));
                fclose($stream);
                @chmod($targetPath, 0644);
            }
        }

        $zip->close();
        @unlink($tmpZip);

        // Выполняем SQL-таблицы модуля с подстановкой префикса {table}
        if ($installSql !== null && trim($installSql) !== '') {
            $sql = $this->db->prefix($installSql);
            $this->db->pdo()->exec($sql);
        }

        $this->setEnabled(strtolower($moduleKey), true);

        return $title;
    }

    /**
     * @return array<string, bool>
     */
    private function loadStates(): array
    {
        if ($this->states !== null) {
            return $this->states;
        }
        $file = $this->rootDir . '/config/modules.php';
        if (!is_file($file)) {
            $this->states = [];
            return $this->states;
        }
        $data = require $file;
        $this->states = is_array($data) ? $data : [];
        return $this->states;
    }

    /**
     * @param array<string, bool> $states
     */
    private function saveStates(array $states): void
    {
        $this->states = $states;
        $file = $this->rootDir . '/config/modules.php';
        $lines = [
            "<?php",
            "declare(strict_types=1);",
            "// Состояние модулей u38 CMS (генерируется автоматически)",
            "return [",
        ];
        foreach ($states as $k => $v) {
            $lines[] = "    " . var_export((string)$k, true) . " => " . ($v ? 'true' : 'false') . ",";
        }
        $lines[] = "];\n";

        file_put_contents($file, implode("\n", $lines), LOCK_EX);
        if (function_exists('opcache_invalidate')) {
            opcache_invalidate($file, true);
        }
    }
}
