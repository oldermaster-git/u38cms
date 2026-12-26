<?php
declare(strict_types=1);

/**
 * Сборщик пакетов модулей u38 CMS и генератор каталога dist/modules.json
 * Файл: build_modules.php
 */

header('Content-Type: text/plain; charset=utf-8');

$rootDir = __DIR__;
$versionFile = $rootDir . '/core/version.php';

if (!is_file($versionFile)) {
    exit("Ошибка: не найден файл {$versionFile}\n");
}

$version = (string)(require $versionFile);
$distDir = $rootDir . '/dist';
$modulesOutDir = $distDir . '/modules';

if (!is_dir($modulesOutDir)) {
    mkdir($modulesOutDir, 0755, true);
}

$modulesSpec = [
    'blog' => [
        'title'       => 'Блог и рубрики',
        'description' => 'Публикация статей, рубрикатор и генерация RSS-ленты (/feed.xml).',
        'paths'       => [
            'src/Modules/Blog',
            'src/Modules/Admin/AdminBlogController.php',
            'templates/blog',
            'templates/admin/blog_posts.php',
            'templates/admin/blog_post_form.php',
            'templates/admin/blog_categories.php',
            'templates/admin/blog_category_form.php',
        ],
        'sql' => "CREATE TABLE IF NOT EXISTS `{table}blog_categories` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `sort_order` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_cat_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `{table}blog_posts` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` int UNSIGNED NOT NULL,
  `author_id` int UNSIGNED DEFAULT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `excerpt` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `cover` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `views` int UNSIGNED NOT NULL DEFAULT '0',
  `published_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_post_slug` (`slug`),
  KEY `idx_cat_active` (`category_id`,`is_active`,`published_at`),
  KEY `idx_author` (`author_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
    ],
    'reference' => [
        'title'       => 'Двухуровневый справочник',
        'description' => 'База знаний и документация с вложенными разделами и виджетом на главной.',
        'paths'       => [
            'src/Modules/Reference',
            'src/Modules/Admin/AdminReferenceController.php',
            'templates/reference',
            'templates/admin/reference.php',
            'templates/admin/reference_form.php',
            'templates/admin/reference_categories.php',
        ],
        'sql' => "CREATE TABLE IF NOT EXISTS `{table}reference_categories` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_id` int UNSIGNED DEFAULT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `sort_order` int NOT NULL DEFAULT '50',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_ref_cat_parent_slug` (`parent_id`,`slug`),
  KEY `idx_ref_cat_sort` (`parent_id`,`is_active`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `{table}reference_articles` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` int UNSIGNED NOT NULL,
  `author_id` int UNSIGNED DEFAULT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `excerpt` text COLLATE utf8mb4_unicode_ci,
  `content` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `cover` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `views` int UNSIGNED NOT NULL DEFAULT '0',
  `sort_order` int NOT NULL DEFAULT '50',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `published_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_ref_article_slug` (`slug`),
  KEY `idx_ref_art_cat` (`category_id`,`is_active`,`sort_order`,`published_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
    ],
    'albums' => [
        'title'       => 'Фотоальбомы и галереи',
        'description' => 'Фотогалереи с автоконвертацией в WebP, обложками и лайтбоксом 1:1.',
        'paths'       => [
            'src/Modules/Albums',
            'src/Modules/Admin/AdminAlbumsController.php',
            'templates/albums',
            'templates/admin/albums.php',
            'templates/admin/album_form.php',
            'templates/admin/album_photos.php',
        ],
        'sql' => "CREATE TABLE IF NOT EXISTS `{table}albums` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `cover` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `sort_order` int NOT NULL DEFAULT '50',
  `is_active` tinyint NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_album_slug` (`slug`),
  KEY `idx_album_sort` (`is_active`,`sort_order`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `{table}album_photos` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `album_id` int UNSIGNED NOT NULL,
  `slug` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `width` int UNSIGNED NOT NULL DEFAULT '0',
  `height` int UNSIGNED NOT NULL DEFAULT '0',
  `views` int UNSIGNED NOT NULL DEFAULT '0',
  `sort_order` int NOT NULL DEFAULT '50',
  `is_active` tinyint NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_photo_album` (`album_id`,`is_active`,`sort_order`,`id`),
  KEY `idx_photo_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
    ],
    'files' => [
        'title'       => 'Каталог файлов',
        'description' => 'Файловый архив с категориями, счётчиком скачиваний и описаниями релизов.',
        'paths'       => [
            'src/Modules/Files',
            'src/Modules/Admin/AdminFilesController.php',
            'templates/files',
            'templates/admin/files.php',
            'templates/admin/file_form.php',
            'templates/admin/file_categories.php',
        ],
        'sql' => "CREATE TABLE IF NOT EXISTS `{table}file_categories` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `sort_order` int NOT NULL DEFAULT '50',
  `is_active` tinyint NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_file_cat_slug` (`slug`),
  KEY `idx_file_cat_sort` (`is_active`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `{table}files` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` int UNSIGNED NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `excerpt` text COLLATE utf8mb4_unicode_ci,
  `description` mediumtext COLLATE utf8mb4_unicode_ci,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `external_url` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `file_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `file_ext` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `file_size` bigint UNSIGNED NOT NULL DEFAULT '0',
  `version` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `downloads` int UNSIGNED NOT NULL DEFAULT '0',
  `sort_order` int NOT NULL DEFAULT '50',
  `is_active` tinyint NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_files_cat` (`category_id`,`is_active`,`sort_order`,`id`),
  KEY `idx_files_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
    ],
    'comments' => [
        'title'       => 'Древовидные комментарии',
        'description' => 'Обсуждения к статьям, файлам и фото с премодерацией, антиспамом и баном по IP.',
        'paths'       => [
            'src/Modules/Comments',
            'src/Modules/Admin/AdminCommentController.php',
            'templates/admin/comments.php',
        ],
        'sql' => "CREATE TABLE IF NOT EXISTS `{table}comments` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `entity_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'blog',
  `entity_id` int UNSIGNED NOT NULL,
  `parent_id` int UNSIGNED DEFAULT NULL,
  `author_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `author_email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('pending','approved','spam') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_parent` (`parent_id`),
  KEY `idx_created` (`created_at`),
  KEY `idx_entity_status` (`entity_type`,`entity_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
    ],
    'feedback' => [
        'title'       => 'Обратная связь (Заявки)',
        'description' => 'Публичная форма обратной связи (/feedback) и журнал входящих сообщений в админке.',
        'paths'       => [
            'src/Modules/Feedback',
            'src/Modules/Admin/AdminFeedbackController.php',
            'templates/feedback',
            'templates/admin/feedback.php',
        ],
        'sql' => "CREATE TABLE IF NOT EXISTS `{table}feedback` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_read_created` (`is_read`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
    ],
    'ctypes' => [
        'title'       => 'Конструктор типов контента',
        'description' => 'Создание и клонирование пользовательских разделов (каталоги, объявления, портфолио).',
        'paths'       => [
            'src/Modules/ContentTypes',
            'src/Modules/Admin/AdminContentTypesController.php',
            'templates/ctypes',
            'templates/admin/ctypes.php',
            'templates/admin/ctype_items.php',
            'templates/admin/ctype_item_form.php',
            'templates/admin/ctype_categories.php',
        ],
        'sql' => "CREATE TABLE IF NOT EXISTS `{table}ctypes` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `has_categories` tinyint NOT NULL DEFAULT '1',
  `has_comments` tinyint NOT NULL DEFAULT '1',
  `has_cover` tinyint NOT NULL DEFAULT '1',
  `sort_order` int NOT NULL DEFAULT '50',
  `is_active` tinyint NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_ctype_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `{table}ctype_categories` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `ctype_id` int UNSIGNED NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `sort_order` int NOT NULL DEFAULT '50',
  `is_active` tinyint NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_ctype_cat` (`ctype_id`,`slug`),
  KEY `idx_ctype_cat_sort` (`ctype_id`,`is_active`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `{table}ctype_items` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `ctype_id` int UNSIGNED NOT NULL,
  `category_id` int UNSIGNED DEFAULT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `excerpt` text COLLATE utf8mb4_unicode_ci,
  `content` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `cover` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `views` int UNSIGNED NOT NULL DEFAULT '0',
  `is_active` tinyint NOT NULL DEFAULT '1',
  `published_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_ctype_item` (`ctype_id`,`slug`),
  KEY `idx_ctype_items` (`ctype_id`,`category_id`,`is_active`,`published_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
    ],
    'siteimport' => [
        'title'       => 'Импорт и миграция сайтов',
        'description' => 'Перенос одностраничников (HTML), Danneo CMS и InstantCMS в u38 CMS с копированием медиа и 301-редиректами.',
        'paths'       => [
            'src/Modules/SiteImport',
            'templates/siteimport',
        ],
        'sql' => '',
    ],
    'search' => [
        'title'       => 'Поиск по сайту',
        'description' => 'Полнотекстовый поиск по страницам, блогу, справочнику, альбомам и файлам (/search).',
        'paths'       => [
            'src/Modules/Search',
            'templates/search',
        ],
        'sql' => '',
    ],
];

// Автоподхват внешних модулей из src/Modules/*/module.json (если не описаны выше)
foreach (glob($rootDir . '/src/Modules/*/module.json') ?: [] as $manifestPath) {
    $meta = json_decode((string)file_get_contents($manifestPath), true);
    if (!is_array($meta) || empty($meta['key'])) {
        continue;
    }
    $mKey = strtolower((string)$meta['key']);
    if (isset($modulesSpec[$mKey])) {
        continue;
    }
    $modFolder = basename(dirname($manifestPath));
    $mPaths = ['src/Modules/' . $modFolder];
    if (is_dir($rootDir . '/templates/' . $mKey)) {
        $mPaths[] = 'templates/' . $mKey;
    }
    $modulesSpec[$mKey] = [
        'title'       => (string)($meta['title'] ?? $modFolder),
        'description' => (string)($meta['description'] ?? ''),
        'paths'       => $mPaths,
        'sql'         => is_file(dirname($manifestPath) . '/install.sql') ? (string)file_get_contents(dirname($manifestPath) . '/install.sql') : '',
    ];
}

$catalog = [];

foreach (glob("{$modulesOutDir}/*.zip") ?: [] as $oldZip) {
    @unlink($oldZip);
}

foreach ($modulesSpec as $key => $spec) {
    $zipName = "{$key}-{$version}.zip";
    $zipPath = "{$modulesOutDir}/{$zipName}";

    $zip = new ZipArchive();
    if ($zip->open($zipPath, ZipArchive::CREATE) !== true) {
        echo "Ошибка создания архива для модуля {$key}\n";
        continue;
    }

    $added = 0;
    foreach ($spec['paths'] as $relPath) {
        $fullPath = $rootDir . '/' . $relPath;
        if (is_file($fullPath)) {
            $zip->addFile($fullPath, $relPath);
            $added++;
        } elseif (is_dir($fullPath)) {
            $it = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($fullPath, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::LEAVES_ONLY
            );
            foreach ($it as $item) {
                if ($item->isFile()) {
                    $itemFull = $item->getPathname();
                    $itemRel  = str_replace('\\', '/', substr($itemFull, strlen($rootDir) + 1));
                    $zip->addFile($itemFull, $itemRel);
                    $added++;
                }
            }
        }
    }

    if (trim($spec['sql']) !== '') {
        $zip->addFromString('install.sql', trim($spec['sql']) . "\n");
    }

    $zip->close();

    if ($added === 0) {
        @unlink($zipPath);
        echo "Пропущен модуль {$key}: файлы не найдены\n";
        continue;
    }

    $sha256 = hash_file('sha256', $zipPath);
    $catalog[] = [
        'key'         => $key,
        'title'       => $spec['title'],
        'description' => $spec['description'],
        'version'     => $version,
        'package_url' => 'https://u38.ru' . '/dist/modules/' . $zipName,
        'sha256'      => $sha256,
    ];

    echo "Упакован модуль {$key} ({$added} файлов) -> {$zipName}\n";
}

$manifest = [
    'updated_at' => date('Y-m-d'),
    'modules'    => $catalog,
];

file_put_contents(
    "{$distDir}/modules.json",
    json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n"
);

echo "\nКаталог модулей успешно сформирован: {$distDir}/modules.json\n";
