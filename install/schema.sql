-- phpMyAdmin SQL Dump
-- version 5.1.1deb5ubuntu1
-- https://www.phpmyadmin.net/
--
-- Хост: localhost
-- Время создания: Дек 23 2026 г., 17:36
-- Версия сервера: 8.0.46-0ubuntu0.22.04.6
-- Версия PHP: 8.1.2-1ubuntu2.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

--
-- База данных: `u38base`
--

-- --------------------------------------------------------

--
-- Структура таблицы `{table}albums`
--

CREATE TABLE `{table}albums` (
  `id` int UNSIGNED NOT NULL,
  `slug` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `cover` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `sort_order` int NOT NULL DEFAULT '50',
  `is_active` tinyint NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `{table}album_photos`
--

CREATE TABLE `{table}album_photos` (
  `id` int UNSIGNED NOT NULL,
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
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `{table}analytics_daily`
--

CREATE TABLE `{table}analytics_daily` (
  `id` int UNSIGNED NOT NULL,
  `visit_date` date NOT NULL,
  `path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `views` int UNSIGNED NOT NULL DEFAULT '1',
  `unique_visitors` int UNSIGNED NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `{table}analytics_daily`
--

-- --------------------------------------------------------

--
-- Структура таблицы `{table}audit_log`
--

CREATE TABLE `{table}audit_log` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` int UNSIGNED DEFAULT NULL,
  `username` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'system',
  `action` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `details` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `{table}blocks`
--

CREATE TABLE `{table}blocks` (
  `id` int UNSIGNED NOT NULL,
  `slug` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `position` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'none',
  `visibility` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'all',
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int NOT NULL DEFAULT '0',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `{table}blocks`
--

INSERT INTO `{table}blocks` (`id`, `slug`, `position`, `visibility`, `title`, `content`, `is_active`, `sort_order`, `updated_at`) VALUES
(1, 'footer_info', 'footer_top', 'all', 'Дополнительный текст в подвале', '<p style=\"text-align: center; margin: 0;\">Минималистичная модульная CMS на чистом PHP 8.5 без сторонних зависимостей</p>', 1, 0, '2026-12-23 10:35:50'),
(5, 'comments_blog', 'after_content', 'home,blog_index', 'Последние комментарии блога', '<h3>Последние комментарии блога</h3>\n[latest_comments:blog:5]', 0, 20, '2026-12-23 10:31:52');

-- --------------------------------------------------------

--
-- Структура таблицы `{table}blog_categories`
--

CREATE TABLE `{table}blog_categories` (
  `id` int UNSIGNED NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `sort_order` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `{table}blog_posts`
--

CREATE TABLE `{table}blog_posts` (
  `id` int UNSIGNED NOT NULL,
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
  `published_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- --------------------------------------------------------

--
-- --------------------------------------------------------

--
-- Структура таблицы `{table}comments`
--

CREATE TABLE `{table}comments` (
  `id` int UNSIGNED NOT NULL,
  `entity_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'blog',
  `entity_id` int UNSIGNED NOT NULL,
  `parent_id` int UNSIGNED DEFAULT NULL,
  `author_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `author_email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('pending','approved','spam') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `{table}ctypes`
--

CREATE TABLE `{table}ctypes` (
  `id` int UNSIGNED NOT NULL,
  `slug` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `has_categories` tinyint NOT NULL DEFAULT '1',
  `has_comments` tinyint NOT NULL DEFAULT '1',
  `has_cover` tinyint NOT NULL DEFAULT '1',
  `sort_order` int NOT NULL DEFAULT '50',
  `is_active` tinyint NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `{table}ctype_categories`
--

CREATE TABLE `{table}ctype_categories` (
  `id` int UNSIGNED NOT NULL,
  `ctype_id` int UNSIGNED NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `sort_order` int NOT NULL DEFAULT '50',
  `is_active` tinyint NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `{table}ctype_items`
--

CREATE TABLE `{table}ctype_items` (
  `id` int UNSIGNED NOT NULL,
  `ctype_id` int UNSIGNED NOT NULL,
  `category_id` int UNSIGNED DEFAULT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `excerpt` text COLLATE utf8mb4_unicode_ci,
  `content` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `cover` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `views` int UNSIGNED NOT NULL DEFAULT '0',
  `is_active` tinyint NOT NULL DEFAULT '1',
  `published_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `{table}feedback`
--

CREATE TABLE `{table}feedback` (
  `id` int UNSIGNED NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `{table}files`
--

CREATE TABLE `{table}files` (
  `id` int UNSIGNED NOT NULL,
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
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `{table}file_categories`
--

CREATE TABLE `{table}file_categories` (
  `id` int UNSIGNED NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `sort_order` int NOT NULL DEFAULT '50',
  `is_active` tinyint NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `{table}login_attempts`
--

CREATE TABLE `{table}login_attempts` (
  `id` int UNSIGNED NOT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `attempted_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `{table}menu_items`
--

CREATE TABLE `{table}menu_items` (
  `id` int UNSIGNED NOT NULL,
  `parent_id` int UNSIGNED DEFAULT NULL,
  `location` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'header',
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `url` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `target_blank` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `{table}menu_items`
--

INSERT INTO `{table}menu_items` (`id`, `parent_id`, `location`, `title`, `url`, `sort_order`, `is_active`, `target_blank`) VALUES
(1, NULL, 'header', 'Главная', '/', 10, 1, 0),
(2, NULL, 'header', 'Блог', '/blog', 20, 1, 0),
(3, NULL, 'header', 'Статьи', '/reference', 30, 1, 0),
(4, NULL, 'header', 'Альбомы', '/albums', 40, 1, 0),
(5, NULL, 'header', 'Файлы', '/files', 50, 1, 0);

-- --------------------------------------------------------

--
-- Структура таблицы `{table}migrations`
--

CREATE TABLE `{table}migrations` (
  `id` int UNSIGNED NOT NULL,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int UNSIGNED NOT NULL,
  `executed_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `{table}migrations`
--

INSERT INTO `{table}migrations` (`id`, `migration`, `batch`, `executed_at`) VALUES
(1, '2026_01_01_000001_create_pages_table', 1, '2026-12-21 13:23:56'),
(4, '2026_12_22_000001_create_menu_items_table', 2, '2026-12-22 00:16:16'),
(5, '2026_12_22_000002_create_blocks_table', 3, '2026-12-22 00:46:14'),
(7, '2026_12_22_000004_create_feedback_table', 5, '2026-12-22 02:20:19'),
(8, '2026_12_22_000005_create_position_blocks', 6, '2026-12-22 03:00:00'),
(9, '2026_12_24_000001_expand_title_and_slug_columns', 7, '2026-12-24 10:00:00'),
(10, '2026_12_27_160000_home_widgets', 8, '2026-12-27 16:00:00');

-- --------------------------------------------------------

--
-- Структура таблицы `{table}pages`
--

CREATE TABLE `{table}pages` (
  `id` int UNSIGNED NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `content` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `in_menu` tinyint(1) NOT NULL DEFAULT '1',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `{table}pages`
--

INSERT INTO `{table}pages` (`id`, `slug`, `title`, `description`, `content`, `in_menu`, `is_active`, `sort_order`) VALUES
(1, 'home', 'Добро пожаловать', 'u38 CMS — лёгкая модульная система управления сайтом на PHP 8.5+', '<p>Ваш сайт успешно установлен и работает на <strong>u38 CMS</strong>.</p>\r\n<p>Это быстрая, чистая и понятная система управления сайтом на PHP 8.5+ без глобальных переменных, тяжёлых зависимостей и многотысячных монолитных файлов.</p>\r\n<ul>\r\n    <li><strong>Чистая архитектура:</strong> строгая типизация, роутер, репозитории и модульность.</li>\r\n    <li><strong>Безопасность по умолчанию:</strong> PDO с подготовленными запросами и защита от XSS.</li>\r\n    <li><strong>Всё готово к работе:</strong> перейдите в панель управления (<code>/admin</code>), чтобы настроить разделы, меню и наполнить сайт контентом.</li>\r\n</ul>', 1, 1, 1);

-- --------------------------------------------------------

--
-- Структура таблицы `{table}redirects`
--

CREATE TABLE `{table}redirects` (
  `id` int UNSIGNED NOT NULL,
  `source_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `target_url` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_code` smallint UNSIGNED NOT NULL DEFAULT '301',
  `hits` int UNSIGNED NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `{table}reference_articles`
--

CREATE TABLE `{table}reference_articles` (
  `id` int UNSIGNED NOT NULL,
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
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `{table}reference_categories`
--

CREATE TABLE `{table}reference_categories` (
  `id` int UNSIGNED NOT NULL,
  `parent_id` int UNSIGNED DEFAULT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `sort_order` int NOT NULL DEFAULT '50',
  `is_active` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `{table}users`
--

CREATE TABLE `{table}users` (
  `id` int UNSIGNED NOT NULL,
  `username` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','author','user') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `totp_secret` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `totp_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `last_login_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `{table}home_widgets`
--

CREATE TABLE IF NOT EXISTS `{table}home_widgets` (
  `id` int UNSIGNED NOT NULL,
  `slug` varchar(50) NOT NULL,
  `title` varchar(191) NOT NULL,
  `items_limit` int UNSIGNED NOT NULL DEFAULT '5',
  `sort_order` int NOT NULL DEFAULT '10',
  `is_active` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `{table}home_widgets`
--

INSERT IGNORE INTO `{table}home_widgets` (`id`, `slug`, `title`, `items_limit`, `sort_order`, `is_active`) VALUES
(1, 'content', 'Основной текст и SEO главной', 1, 5, 1),
(2, 'blog', 'Последние новости', 5, 10, 1),
(3, 'files', 'Свежие файлы', 5, 20, 1),
(4, 'reference', 'Новое в статьях', 5, 30, 1),
(5, 'albums', 'Свежие фото', 4, 40, 1);

--
-- Индексы таблицы `{table}home_widgets`
--
ALTER TABLE `{table}home_widgets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_home_widget_slug` (`slug`);

--
-- AUTO_INCREMENT для таблицы `{table}home_widgets`
--
ALTER TABLE `{table}home_widgets`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `{table}albums`
--
ALTER TABLE `{table}albums`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_album_slug` (`slug`),
  ADD KEY `idx_album_sort` (`is_active`,`sort_order`,`id`);

--
-- Индексы таблицы `{table}album_photos`
--
ALTER TABLE `{table}album_photos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_photo_album` (`album_id`,`is_active`,`sort_order`,`id`),
  ADD KEY `idx_photo_slug` (`slug`);

--
-- Индексы таблицы `{table}analytics_daily`
--
ALTER TABLE `{table}analytics_daily`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_date_path` (`visit_date`,`path`),
  ADD KEY `idx_visit_date` (`visit_date`);

--
-- Индексы таблицы `{table}audit_log`
--
ALTER TABLE `{table}audit_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_created` (`created_at`),
  ADD KEY `idx_user` (`user_id`);

--
-- Индексы таблицы `{table}blocks`
--
ALTER TABLE `{table}blocks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_slug` (`slug`),
  ADD KEY `idx_position_active` (`position`,`is_active`,`sort_order`);

--
-- Индексы таблицы `{table}blog_categories`
--
ALTER TABLE `{table}blog_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_cat_slug` (`slug`);

--
-- Индексы таблицы `{table}blog_posts`
--
ALTER TABLE `{table}blog_posts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_post_slug` (`slug`),
  ADD KEY `idx_cat_active` (`category_id`,`is_active`,`published_at`),
  ADD KEY `idx_author` (`author_id`);

--
--
--
-- Индексы таблицы `{table}comments`
--
ALTER TABLE `{table}comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_parent` (`parent_id`),
  ADD KEY `idx_created` (`created_at`),
  ADD KEY `idx_entity_status` (`entity_type`,`entity_id`,`status`);

--
-- Индексы таблицы `{table}ctypes`
--
ALTER TABLE `{table}ctypes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_ctype_slug` (`slug`);

--
-- Индексы таблицы `{table}ctype_categories`
--
ALTER TABLE `{table}ctype_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_ctype_cat` (`ctype_id`,`slug`),
  ADD KEY `idx_ctype_cat_sort` (`ctype_id`,`is_active`,`sort_order`);

--
-- Индексы таблицы `{table}ctype_items`
--
ALTER TABLE `{table}ctype_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_ctype_item` (`ctype_id`,`slug`),
  ADD KEY `idx_ctype_items` (`ctype_id`,`category_id`,`is_active`,`published_at`);

--
-- Индексы таблицы `{table}feedback`
--
ALTER TABLE `{table}feedback`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_read_created` (`is_read`,`created_at`);

--
-- Индексы таблицы `{table}files`
--
ALTER TABLE `{table}files`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_files_cat` (`category_id`,`is_active`,`sort_order`,`id`),
  ADD KEY `idx_files_slug` (`slug`);

--
-- Индексы таблицы `{table}file_categories`
--
ALTER TABLE `{table}file_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_file_cat_slug` (`slug`),
  ADD KEY `idx_file_cat_sort` (`is_active`,`sort_order`);

--
-- Индексы таблицы `{table}login_attempts`
--
ALTER TABLE `{table}login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ip_time` (`ip_address`,`attempted_at`);

--
-- Индексы таблицы `{table}menu_items`
--
ALTER TABLE `{table}menu_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_parent_sort` (`parent_id`,`sort_order`),
  ADD KEY `idx_menu_location_sort` (`location`,`is_active`,`sort_order`);

--
-- Индексы таблицы `{table}migrations`
--
ALTER TABLE `{table}migrations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `migration` (`migration`);

--
-- Индексы таблицы `{table}pages`
--
ALTER TABLE `{table}pages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_slug` (`slug`);

--
-- Индексы таблицы `{table}redirects`
--
ALTER TABLE `{table}redirects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_source_path` (`source_path`),
  ADD KEY `idx_active` (`is_active`);

--
-- Индексы таблицы `{table}reference_articles`
--
ALTER TABLE `{table}reference_articles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_ref_article_slug` (`slug`),
  ADD KEY `idx_ref_art_cat` (`category_id`,`is_active`,`sort_order`,`published_at`);

--
-- Индексы таблицы `{table}reference_categories`
--
ALTER TABLE `{table}reference_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_ref_cat_parent_slug` (`parent_id`,`slug`),
  ADD KEY `idx_ref_cat_sort` (`parent_id`,`is_active`,`sort_order`);

--
-- Индексы таблицы `{table}users`
--
ALTER TABLE `{table}users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_username` (`username`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `{table}albums`
--
ALTER TABLE `{table}albums`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `{table}album_photos`
--
ALTER TABLE `{table}album_photos`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `{table}analytics_daily`
--
ALTER TABLE `{table}analytics_daily`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `{table}audit_log`
--
ALTER TABLE `{table}audit_log`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `{table}blocks`
--
ALTER TABLE `{table}blocks`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `{table}blog_categories`
--
ALTER TABLE `{table}blog_categories`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `{table}blog_posts`
--
ALTER TABLE `{table}blog_posts`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
--
-- AUTO_INCREMENT для таблицы `{table}comments`
--
ALTER TABLE `{table}comments`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `{table}ctypes`
--
ALTER TABLE `{table}ctypes`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `{table}ctype_categories`
--
ALTER TABLE `{table}ctype_categories`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `{table}ctype_items`
--
ALTER TABLE `{table}ctype_items`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `{table}feedback`
--
ALTER TABLE `{table}feedback`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `{table}files`
--
ALTER TABLE `{table}files`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `{table}file_categories`
--
ALTER TABLE `{table}file_categories`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `{table}login_attempts`
--
ALTER TABLE `{table}login_attempts`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `{table}menu_items`
--
ALTER TABLE `{table}menu_items`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `{table}migrations`
--
ALTER TABLE `{table}migrations`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `{table}pages`
--
ALTER TABLE `{table}pages`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `{table}redirects`
--
ALTER TABLE `{table}redirects`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `{table}reference_articles`
--
ALTER TABLE `{table}reference_articles`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `{table}reference_categories`
--
ALTER TABLE `{table}reference_categories`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `{table}users`
--
ALTER TABLE `{table}users`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Ограничения внешнего ключа сохраненных таблиц
--

--
--
-- Ограничения внешнего ключа таблицы `{table}menu_items`
--
ALTER TABLE `{table}menu_items`
  ADD CONSTRAINT `fk_menu_parent` FOREIGN KEY (`parent_id`) REFERENCES `{table}menu_items` (`id`) ON DELETE CASCADE;
COMMIT;
