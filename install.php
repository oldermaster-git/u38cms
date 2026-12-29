<?php
declare(strict_types=1);

$configPath = __DIR__ . '/config/config.php';
$schemaPath = __DIR__ . '/install/schema.sql';

if (isset($_POST['delete_installer']) && file_exists($configPath)) {
    @unlink(__FILE__);
    @unlink(__DIR__ . '/cli-install.php');
    header('Location: /admin');
    exit;
}

if (file_exists($configPath) && !isset($_GET['done'])) {
    http_response_code(403);
    exit('u38 CMS уже установлена. Удалите файл install.php для безопасности.');
}

function seedDemoContent(PDO $pdo, string $prefix, int $adminId, string $siteName): void
{
    $uploadsDir = __DIR__ . '/uploads';
    if (!is_dir($uploadsDir)) {
        @mkdir($uploadsDir, 0755, true);
    }

    // 1. Жизнерадостная SVG-иллюстрация для обложки и альбома
    $svgNs = 'http://' . 'www.w3.org/2000/svg';
    $svgPath = $uploadsDir . '/demo-welcome.svg';
    $svgContent = '<svg xmlns="' . $svgNs . '" viewBox="0 0 800 450" width="800" height="450">'
        . '<defs>'
        . '<linearGradient id="bg" x1="0%" y1="0%" x2="100%" y2="100%">'
        . '<stop offset="0%" stop-color="#fff7ed"/><stop offset="50%" stop-color="#ffedd5"/><stop offset="100%" stop-color="#fed7aa"/>'
        . '</linearGradient>'
        . '<linearGradient id="sun" x1="0%" y1="0%" x2="100%" y2="100%">'
        . '<stop offset="0%" stop-color="#fbbf24"/><stop offset="100%" stop-color="#f97316"/>'
        . '</linearGradient>'
        . '</defs>'
        . '<rect width="800" height="450" rx="24" fill="url(#bg)"/>'
        . '<circle cx="670" cy="105" r="56" fill="url(#sun)"/>'
        . '<g stroke="#f97316" stroke-width="5" stroke-linecap="round">'
        . '<line x1="670" y1="22" x2="670" y2="38"/><line x1="670" y1="172" x2="670" y2="188"/>'
        . '<line x1="587" y1="105" x2="603" y2="105"/><line x1="737" y1="105" x2="753" y2="105"/>'
        . '<line x1="611" y1="46" x2="623" y2="58"/><line x1="717" y1="152" x2="729" y2="164"/>'
        . '<line x1="611" y1="164" x2="623" y2="152"/><line x1="717" y1="58" x2="729" y2="46"/>'
        . '</g>'
        . '<circle cx="653" cy="96" r="5" fill="#7c2d12"/><circle cx="687" cy="96" r="5" fill="#7c2d12"/>'
        . '<path d="M650 116 Q670 135 690 116" stroke="#7c2d12" stroke-width="5" fill="none" stroke-linecap="round"/>'
        . '<rect x="64" y="88" width="140" height="36" rx="18" fill="#f97316"/>'
        . '<text x="134" y="111" font-family="system-ui,sans-serif" font-size="16" font-weight="700" fill="#fff" text-anchor="middle">u38 CMS</text>'
        . '<text x="64" y="185" font-family="system-ui,sans-serif" font-size="40" font-weight="800" fill="#0f172a">Отличный выбор!</text>'
        . '<text x="64" y="232" font-family="system-ui,sans-serif" font-size="22" fill="#334155">Сайт готов к работе на чистом PHP 8.5+</text>'
        . '<rect x="64" y="275" width="490" height="96" rx="14" fill="#ffffff" fill-opacity="0.88"/>'
        . '<text x="88" y="313" font-family="system-ui,sans-serif" font-size="17" font-weight="700" fill="#ea580c">✓ Молниеносный отклик без тяжёлых фреймворков</text>'
        . '<text x="88" y="345" font-family="system-ui,sans-serif" font-size="17" font-weight="700" fill="#059669">✓ Авто-WebP, SEO-разметка, блог, статьи и файлы</text>'
        . '</svg>';
    @file_put_contents($svgPath, $svgContent);

    // 2. Демо-файл для скачивания
    $demoFilesDir = $uploadsDir . '/files';
    if (!is_dir($demoFilesDir)) {
        @mkdir($demoFilesDir, 0755, true);
    }
    $txtPath = $demoFilesDir . '/u38-cms-quickstart.txt';
    $txtBody = "Шпаргалка администратора {$siteName} (u38 CMS)\r\n"
        . "==================================================\r\n\r\n"
        . "1. Панель управления: /admin\r\n"
        . "2. Конструктор главной страницы: Система -> Конструктор главной\r\n"
        . "3. Медиатека: все загружаемые JPG и PNG автоматически конвертируются в WebP.\r\n"
        . "4. Резервные копии: Система -> Резервные копии (делайте перед обновлениями).\r\n";
    @file_put_contents($txtPath, $txtBody);
    $txtSize = is_file($txtPath) ? (int)filesize($txtPath) : strlen($txtBody);

    // 3. Дополнительная страница "О проекте" + пункт в меню
    $pdo->prepare("INSERT INTO `{$prefix}pages` (`slug`, `title`, `description`, `content`, `in_menu`, `is_active`, `sort_order`) VALUES (?, ?, ?, ?, 1, 1, 10)")
        ->execute([
            'about',
            'О проекте',
            'Информация о сайте и возможностях платформы u38 CMS',
            '<p>Добро пожаловать на страницу <strong>«О проекте»</strong>! Эта демонстрационная страница создана автоматически при установке <strong>u38 CMS</strong>.</p>'
            . '<p>Вы можете отредактировать этот текст, поменять URL или создать неограниченное количество новых страниц в разделе <strong>Страницы</strong> панели управления.</p>',
        ]);
    $pdo->prepare("INSERT INTO `{$prefix}menu_items` (`parent_id`, `location`, `title`, `url`, `sort_order`, `is_active`, `target_blank`) VALUES (NULL, 'header', 'О проекте', '/about', 60, 1, 0)")
        ->execute();

    // 4. Блог: категория, статья-похвала админу и ветка из двух комментариев
    $pdo->prepare("INSERT INTO `{$prefix}blog_categories` (`slug`, `title`, `description`, `sort_order`) VALUES ('news', 'Новости проекта', 'Свежие события, релизы и заметки администратора', 10)")
        ->execute();
    $blogCatId = (int)$pdo->lastInsertId();

    $postHtml = '<p><strong>Поздравляем!</strong> Если вы читаете эту запись — значит, установка прошла безупречно, а у руля этого сайта стоит человек с отличным инженерным вкусом.</p>'
        . '<p>Вы не стали перегружать сервер громоздкими комбайнами с десятками плагинов и сотнями лишних запросов к базе, а выбрали <strong>u38 CMS</strong> — лёгкий, прозрачный и быстрый движок на чистом PHP.</p>'
        . '<h2>С чего начать настройку сайта?</h2>'
        . '<ul>'
        . '<li><strong>Настройте главную страницу:</strong> в админке можно включить или поменять порядок виджетов новостей, статей, альбомов и файлов.</li>'
        . '<li><strong>Загружайте картинки смело:</strong> встроенный оптимизатор сам приведёт фото к оптимальному размеру и переведёт в современный формат <code>WebP</code>, а при замене удалит старый дубль.</li>'
        . '<li><strong>Удалите демо-данные, когда освоитесь:</strong> все демонстрационные записи легко редактируются или удаляются в один клик.</li>'
        . '</ul>'
        . '<blockquote>Хороший сайт начинается с лёгкого фундамента. Успешного запуска и благодарных читателей!</blockquote>';

    $pdo->prepare("INSERT INTO `{$prefix}blog_posts` (`category_id`, `author_id`, `slug`, `title`, `description`, `excerpt`, `content`, `cover`, `is_active`, `views`, `published_at`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, 1, NOW())")
        ->execute([
            $blogCatId,
            $adminId,
            'otlichnyj-vybor-u38-cms',
            'Админ — молодец! Сайт успешно запущен на u38 CMS',
            'Поздравляем с успешной установкой u38 CMS и рассказываем о первых шагах настройки.',
            'Вы сделали отличный выбор, установив лёгкую и быструю u38 CMS. Рассказываем, что уже настроено и как выжать из движка максимум.',
            $postHtml,
            '/uploads/demo-welcome.svg',
        ]);
    $postId = (int)$pdo->lastInsertId();

    // Корневой комментарий
    $pdo->prepare("INSERT INTO `{$prefix}comments` (`entity_type`, `entity_id`, `parent_id`, `author_name`, `author_email`, `content`, `status`, `ip_address`, `created_at`) VALUES ('blog', ?, NULL, 'Команда u38 CMS', 'info@u38.ru', 'Добро пожаловать! Так выглядит одобренный комментарий читателя. Управлять модерацией можно в разделе «Комментарии» админ-панели.', 'approved', '127.0.0.1', NOW())")
        ->execute([$postId]);
    $parentCommentId = (int)$pdo->lastInsertId();

    // Вложенный ответ на первый комментарий
    $pdo->prepare("INSERT INTO `{$prefix}comments` (`entity_type`, `entity_id`, `parent_id`, `author_name`, `author_email`, `content`, `status`, `ip_address`, `created_at`) VALUES ('blog', ?, ?, 'Первый читатель', 'reader@example.com', 'Подтверждаю — страницы открываются мгновенно! А ветвистые ответы позволяют удобно вести обсуждение прямо под статьёй.', 'approved', '127.0.0.1', NOW())")
        ->execute([$postId, $parentCommentId]);

    // 5. Статьи (справочник о работе CMS)
    $pdo->prepare("INSERT INTO `{$prefix}reference_categories` (`parent_id`, `slug`, `title`, `description`, `sort_order`, `is_active`) VALUES (NULL, 'guide', 'Руководство по u38 CMS', 'Практическая документация по устройству и настройке движка', 10, 1)")
        ->execute();
    $refRootId = (int)$pdo->lastInsertId();

    $pdo->prepare("INSERT INTO `{$prefix}reference_categories` (`parent_id`, `slug`, `title`, `description`, `sort_order`, `is_active`) VALUES (?, 'basics', 'Основы работы', 'Базовые принципы архитектуры, медиатеки и безопасности', 20, 1)")
        ->execute([$refRootId]);
    $refSubId = (int)$pdo->lastInsertId();

    $pdo->prepare("INSERT INTO `{$prefix}reference_articles` (`category_id`, `author_id`, `slug`, `title`, `description`, `excerpt`, `content`, `cover`, `views`, `sort_order`, `is_active`, `published_at`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, 10, 1, NOW())")
        ->execute([
            $refSubId,
            $adminId,
            'kak-ustroena-u38-cms',
            'Как устроена u38 CMS: архитектура, скорость и модульность',
            'Обзор архитектуры u38 CMS: почему движок работает за миллисекунды и как подключаются модули.',
            'Разбираем внутреннее устройство u38 CMS: единая точка входа, строгая типизация PHP 8.2+, модули и работа с базой данных.',
            '<p><strong>u38 CMS</strong> построена по принципу минимализма и прозрачности: весь код ядра легко читается и не требует тяжелых сторонних фреймворков.</p>'
            . '<h3>Ключевые особенности</h3>'
            . '<ul>'
            . '<li><strong>Модульность:</strong> блог, справочник статей, фотоальбомы, каталог файлов и комментарии включаются и отключаются в разделе <em>Система → Модули</em>.</li>'
            . '<li><strong>Чистые URL (ЧПУ) и SEO:</strong> автоматическая генерация <code>sitemap.xml</code>, <code>robots.txt</code> и микроразметки Schema.org.</li>'
            . '<li><strong>Встроенная защита:</strong> CSRF-токены во всех формах, подготовленные SQL-запросы PDO, защита от брутфорса и двухфакторная аутентификация (2FA).</li>'
            . '</ul>',
            '/uploads/demo-welcome.svg',
        ]);

    $art2Html = '<p>В <strong>u38 CMS</strong> не нужно вручную прогонять фотографии через сторонние компрессоры перед публикацией.</p>'
        . '<ul>'
        . '<li>Загружаемые файлы JPG и PNG автоматически приводятся к оптимальному разрешению и сохраняются в формате <strong>WebP</strong>.</li>'
        . '<li>Для быстрой загрузки списков создаётся миниатюра <code>-thumb.webp</code>.</li>'
        . '<li>При замене обложки или картинки в статье старый файл автоматически удаляется с диска, не захламляя сервер.</li>'
        . '</ul>';

    $pdo->prepare("INSERT INTO `{$prefix}reference_articles` (`category_id`, `author_id`, `slug`, `title`, `description`, `excerpt`, `content`, `cover`, `views`, `sort_order`, `is_active`, `published_at`) VALUES (?, ?, ?, ?, ?, ?, ?, '', 1, 20, 1, NOW())")
        ->execute([
            $refSubId,
            $adminId,
            'rabota-s-kartinkami-i-webp',
            'Работа с медиатекой и автоконвертация изображений в WebP',
            'Как работает оптимизация изображений, создание миниатюр и замена файлов без дублей.',
            'При загрузке изображений через визуальный редактор движок автоматически сжимает их и переводит в формат WebP.',
            $art2Html,
        ]);

    // 6. Фотоальбом с жизнерадостной иллюстрацией
    $pdo->prepare("INSERT INTO `{$prefix}albums` (`slug`, `title`, `description`, `cover`, `sort_order`, `is_active`, `created_at`) VALUES ('welcome-gallery', 'Стартовая галерея', 'Демонстрационный фотоальбом u38 CMS', '/uploads/demo-welcome.svg', 10, 1, NOW())")
        ->execute();
    $albumId = (int)$pdo->lastInsertId();

    $pdo->prepare("INSERT INTO `{$prefix}album_photos` (`album_id`, `slug`, `title`, `description`, `file_path`, `width`, `height`, `views`, `sort_order`, `is_active`, `created_at`) VALUES (?, 'great-choice', 'Отличный выбор — u38 CMS!', 'Жизнерадостная стартовая открытка в галерее сайта', '/uploads/demo-welcome.svg', 800, 450, 1, 10, 1, NOW())")
        ->execute([$albumId]);

    // 7. Каталог файлов
    $pdo->prepare("INSERT INTO `{$prefix}file_categories` (`slug`, `title`, `description`, `sort_order`, `is_active`) VALUES ('docs', 'Документы и шпаргалки', 'Полезные материалы и инструкции для скачивания', 10, 1)")
        ->execute();
    $fileCatId = (int)$pdo->lastInsertId();

    $pdo->prepare("INSERT INTO `{$prefix}files` (`category_id`, `slug`, `title`, `excerpt`, `description`, `file_path`, `external_url`, `file_name`, `file_ext`, `file_size`, `version`, `downloads`, `sort_order`, `is_active`, `created_at`) VALUES (?, 'u38-cms-quickstart', 'Памятка администратора u38 CMS', 'Краткая шпаргалка по основным разделам панели управления', 'Текстовая памятка с подсказками по настройке главной страницы, медиатеке и резервному копированию.', '/uploads/files/u38-cms-quickstart.txt', '', 'u38-cms-quickstart.txt', 'txt', ?, '1.0', 0, 10, 1, NOW())")
        ->execute([$fileCatId, $txtSize]);

    // 8. Приветственное сообщение в Обратной связи
    $pdo->prepare("INSERT INTO `{$prefix}feedback` (`name`, `email`, `subject`, `message`, `ip`, `is_read`, `created_at`) VALUES ('Команда u38 CMS', 'info@u38.ru', 'Проверка модуля обратной связи', 'Привет! Это демонстрационное сообщение показывает, как заявки с формы контактов (/feedback) попадают в панель администратора.', '127.0.0.1', 0, NOW())")
        ->execute();
}

$errors = [];
$needConfirmDrop = false;
$dbAuthFailed = false;
$installed = isset($_GET['done']) && file_exists($configPath);

$checks = [
    'PHP >= 8.2'       => version_compare(PHP_VERSION, '8.2.0', '>='),
    'PDO MySQL'        => extension_loaded('pdo_mysql'),
    'ZipArchive'       => extension_loaded('zip'),
    'Права на config/' => is_writable(dirname($configPath)),
];

$canInstall = !in_array(false, $checks, true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['delete_installer']) && $canInstall) {
    $dbHost      = trim((string)($_POST['db_host'] ?? '127.0.0.1'));
    $dbName      = trim((string)($_POST['db_name'] ?? ''));
    $dbUser      = trim((string)($_POST['db_user'] ?? ''));
    $dbPass      = (string)($_POST['db_pass'] ?? '');
    $prefix      = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($_POST['db_prefix'] ?? 'u38_'));
    $siteName    = trim((string)($_POST['site_name'] ?? 'Мой сайт на u38 CMS'));
    $adminUser   = trim((string)($_POST['admin_user'] ?? 'admin'));
    $adminEmail  = trim((string)($_POST['admin_email'] ?? ''));
    $adminPass   = (string)($_POST['admin_pass'] ?? '');
    $forceDrop   = !empty($_POST['force_drop']);
    $installDemo = !empty($_POST['install_demo']);

    if ($dbName === '' || $dbUser === '' || !preg_match('/^[a-zA-Z0-9_]{3,60}$/', $adminUser) || strlen($adminPass) < 6) {
        $errors[] = 'Проверьте поля: логин (3–60 символов, латиница/цифры/_), пароль — минимум 6 символов.';
    }

    if ($errors === []) {
        try {
            $dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";
            $pdo = new PDO($dsn, $dbUser, $dbPass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            $pdo->exec("SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION'");

            if (!file_exists($schemaPath)) {
                throw new RuntimeException('Файл install/schema.sql не найден.');
            }

            $likePrefix = str_replace('_', '\\_', $prefix) . '%';
            $existingStmt = $pdo->prepare("SHOW TABLES LIKE ?");
            $existingStmt->execute([$likePrefix]);
            $existingTables = $existingStmt->fetchAll(PDO::FETCH_COLUMN);

            if ($existingTables !== [] && !$forceDrop) {
                $needConfirmDrop = true;
                $errors[] = 'В базе уже есть таблицы с префиксом «' . $prefix . '» (' . count($existingTables) . ' шт.). Отметьте галочку ниже, чтобы перезаписать их.';
            } else {
                if ($existingTables !== [] && $forceDrop) {
                    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
                    foreach ($existingTables as $tbl) {
                        $safeTbl = str_replace('`', '', (string)$tbl);
                        $pdo->exec("DROP TABLE IF EXISTS `{$safeTbl}`");
                    }
                    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
                }

                $rawSql = (string)file_get_contents($schemaPath);
                $sql = str_replace('{table}', $prefix, $rawSql);
                $sql = preg_replace('/`updated_at`\s+(?:datetime|timestamp)[^,\n]*/i', '`updated_at` datetime DEFAULT NULL', $sql);
                $sql = preg_replace('/\bdatetime\b\s+(?:NOT\s+NULL\s+)?DEFAULT\s+(?:CURRENT_TIMESTAMP|\'0000-00-00 00:00:00\')/i', 'timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP', $sql);
                $sql = str_ireplace('ON UPDATE CURRENT_TIMESTAMP', '', $sql);
                $sql = str_ireplace('varchar(255)', 'varchar(191)', $sql);
                $pdo->exec($sql);

                $hash = password_hash($adminPass, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare(
                    "INSERT INTO `{$prefix}users` (`username`, `email`, `password_hash`, `role`, `is_active`, `created_at`) 
                     VALUES (?, ?, ?, 'admin', 1, NOW())"
                );
                $stmt->execute([$adminUser, $adminEmail, $hash]);
                $adminId = (int)$pdo->lastInsertId();

                if ($installDemo) {
                    seedDemoContent($pdo, $prefix, $adminId, $siteName);
                }

                $configData = [
                    'site_name' => $siteName,
                    'db' => [
                        'host'    => $dbHost,
                        'name'    => $dbName,
                        'user'    => $dbUser,
                        'pass'    => $dbPass,
                        'charset' => 'utf8mb4',
                        'prefix'  => $prefix,
                    ],
                    'admin' => [
                        'login'         => $adminUser,
                        'password_hash' => $hash,
                    ],
                    'allow_registration' => true,
                    'antispam' => [
                        'words' => [
                            'онлайн казино', 'онлайн-казино', 'игровые автоматы', 'рулетка на деньги',
                            'ставки на спорт', 'букмекерская контора', 'раскрутка счета', 'раскрутка счёта',
                            'легкий заработок', 'лёгкий заработок', 'заработок без вложений', 'пассивный доход в день',
                            'крипто сигналы', 'арбитраж трафика обучение', 'купить диплом', 'купить паспорт',
                            'купить права', 'справка без врачей', 'оружие без лицензии', 'травмат без оформления',
                            'купить закладку', 'закладки работа', 'курьер высокая оплата без опыта', 'мефедрон',
                            'амфетамин', 'гашиш', 'марихуана', 'спайс', 'купить шишки', 'способы суицида',
                            'как покончить с собой', 'казино вулкан', 'pin-up', 'пин ап', '1xbet', 'melbet',
                            'mostbet', 'leonbets', 'fonbet', 'viagra', 'cialis', 'porn', 'xxx', 'crypto signal',
                            'earn money fast', 'binary options', 'escort service',
                        ],
                        'ips' => [],
                    ],
                    'notifications' => [
                        'on_comment'      => 1,
                        'on_feedback'     => 1,
                        'email_enabled'   => 0,
                        'email_to'        => $adminEmail,
                        'email_mode'      => 'smtp',
                        'smtp_host'       => '',
                        'smtp_port'       => 465,
                        'smtp_user'       => '',
                        'smtp_pass'       => '',
                        'max_enabled'     => 0,
                        'max_token'       => '',
                        'max_target_type' => 'user_id',
                        'max_chat_id'     => '',
                    ],
                    'site_description' => '',
                    'schema_org_type'  => 'Organization',
                    'schema_org_name'  => $siteName,
                    'schema_org_logo'  => '',
                    'schema_same_as'   => [],
                ];

                $configContent = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($configData, true) . ";\n";
                if (file_put_contents($configPath, $configContent, LOCK_EX) === false) {
                    throw new RuntimeException('Не удалось записать файл config/config.php. Проверьте права на папку.');
                }

                header('Location: install.php?done=1');
                exit;
            }
        } catch (Throwable $e) {
            $msg = $e->getMessage();
            if ($e instanceof PDOException && (str_contains($msg, 'Access denied') || (int)$e->getCode() === 1045)) {
                $dbAuthFailed = true;
                $errors[] = 'Неверный логин или пароль базы данных. Введите корректный пароль БД и попробуйте снова.';
            } else {
                $errors[] = 'Ошибка установки: ' . $msg;
            }
        }
    }
}

$keepDbPass = ($dbAuthFailed || $_SERVER['REQUEST_METHOD'] !== 'POST') ? '' : (string)($_POST['db_pass'] ?? '');
$keepAdminPass = ($_SERVER['REQUEST_METHOD'] === 'POST') ? (string)($_POST['admin_pass'] ?? '') : '';
$demoChecked = ($_SERVER['REQUEST_METHOD'] !== 'POST') || !empty($_POST['install_demo']);
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Установка u38 CMS</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 540px; margin: 40px auto; padding: 0 16px; color: #0f172a; line-height: 1.5; background: #f8fafc; }
        .box { border: 1px solid #e2e8f0; padding: 20px; border-radius: 10px; margin-bottom: 20px; background: #fff; }
        label { display: block; margin-top: 12px; font-weight: 600; font-size: 14px; }
        input[type="text"], input[type="password"], input[type="email"] { width: 100%; padding: 9px 11px; margin-top: 4px; box-sizing: border-box; border: 1px solid #cbd5e1; border-radius: 6px; font: inherit; }
        input:focus { outline: none; border-color: #f97316; box-shadow: 0 0 0 3px rgba(249,115,22,0.15); }
        .pass-wrap { position: relative; display: flex; align-items: center; }
        .pass-wrap input { padding-right: 40px; }
        .pass-toggle { position: absolute; right: 8px; top: 50%; transform: translateY(-38%); background: none; border: none; cursor: pointer; font-size: 16px; padding: 4px; color: #64748b; width: auto; margin: 0; }
        .pass-toggle:hover { color: #0f172a; background: none; }
        .hint { font-size: 12.5px; color: #dc2626; margin-top: 4px; font-weight: 500; }
        .check-row { display: flex; align-items: flex-start; gap: 10px; margin-top: 14px; padding: 11px 12px; background: #fffbeb; border: 1px solid #f59e0b; border-radius: 6px; font-size: 14px; cursor: pointer; font-weight: 500; }
        .check-row.demo-row { background: #f0fdf4; border-color: #86efac; }
        .check-row input { width: auto; margin-top: 3px; }
        .check-sub { display: block; font-size: 12.5px; color: #475569; font-weight: 400; margin-top: 2px; }
        button[type="submit"], .btn { display: inline-block; margin-top: 18px; width: 100%; padding: 11px; background: #f97316; color: #fff; border: 0; border-radius: 6px; cursor: pointer; font-size: 15px; font-weight: 600; text-align: center; text-decoration: none; box-sizing: border-box; }
        button[type="submit"]:hover { background: #ea580c; }
        .btn-outline { background: #fff; color: #0f172a; border: 1px solid #cbd5e1; margin-top: 10px; }
        .btn-outline:hover { background: #f1f5f9; }
        .ok { color: #0a7b34; } .fail { color: #c00; }
        .err { background: #fee2e2; border: 1px solid #dc2626; color: #991b1b; padding: 12px; margin-bottom: 16px; border-radius: 8px; font-size: 14px; }
        .success-box { background: #ecfdf5; border: 1px solid #10b981; padding: 20px; border-radius: 10px; }
    </style>
</head>
<body>
    <h1>Установка u38 CMS</h1>

    <?php if ($installed): ?>
        <div class="success-box">
            <h2 style="margin-top:0;color:#065f46;">u38 CMS оспешно установлена!</h2>
            <p>Таблицы базы данных развёрнуты, администратор создан, конфигурация сохранена в <code>config/config.php</code>.</p>
            <p style="font-size:14px;color:#374151;">В целях безопасности удалите файл <code>install.php</code> перед началом работы с сайтом:</p>
            <form method="post">
                <button type="submit" name="delete_installer" value="1">Удалить install.php и перейти в админку</button>
            </form>
            <a href="/" class="btn btn-outline">Открыть главную страницу</a>
        </div>
    <?php else: ?>
        <div class="box">
            <strong>Проверка сервера:</strong>
            <ul>
                <?php foreach ($checks as $label => $passed): ?>
                    <li class="<?= $passed ? 'ok' : 'fail' ?>"><?= htmlspecialchars($checks['label'] ?? $label) ?>: <?= $passed ? 'OK' : 'Ошибка' ?></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <?php if ($errors !== []): ?>
            <div class="err"><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
        <?php endif; ?>

        <?php if ($canInstall): ?>
        <form method="post" class="box">
            <h3 style="margin-top:0;">База данных</h3>
            <label>Хост БД <input type="text" name="db_host" value="<?= htmlspecialchars($_POST['db_host'] ?? '127.0.0.1') ?>" required></label>
            <label>Имя базы данных <input type="text" name="db_name" value="<?= htmlspecialchars($_POST['db_name'] ?? '') ?>" required></label>
            <label>Пользователь БД <input type="text" name="db_user" value="<?= htmlspecialchars($_POST['db_user'] ?? '') ?>" required></label>
            <label>Пароль  БД
                <div class="pass-wrap">
                    <input type="password" id="dbPass" name="db_pass" value="<?= htmlspecialchars($keepDbPass) ?>">
                    <button type="button" class="pass-toggle" onclick="togglePass('dbPass')" title="Показать/скрыть пароль">👱</button>
                </div>
                <?php if ($dbAuthFailed): ?>
                    <div class="hint">Введите пароль базы данных заново</div>
                <?php endif; ?>
            </label>
            <label>Префикс таблиц <input type="text" name="db_prefix" value="<?= htmlspecialchars($_POST['db_prefix'] ?? 'u38_') ?>" required></label>

            <?php if ($needConfirmDrop): ?>
                <label class="check-row">
                    <input type="checkbox" name="force_drop" value="1" checked>
                    <span>Удалить существующие таблицы с этим префиксом и установить заново</span>
                </label>
            <?php endif; ?>

            <h3 style="margin-top:22px;">Сайт и администратор</h3>
            <label>Название сайта <input type="text" name="site_name" value="<?= htmlspecialchars($_POST['site_name'] ?? 'Мой сайт на u38 CMS') ?>" required></label>
            <label>Логин администратора <input type="text" name="admin_user" value="<?= htmlspecialchars($_POST['admin_user'] ?? 'admin') ?>" pattern="[a-zA-Z0-9_]{3,60}" required></label>
            <label>Email администратора <input type="email" name="admin_email" value="<?= htmlspecialchars($_POST['admin_email'] ?? '') ?>"></label>
            <label>Пароль администратора
                <div class="pass-wrap">
                    <input type="password" id="adminPass" name="admin_pass" value="<?= htmlspecialchars($keepAdminPass) ?>" minlength="6" required>
                    <button type="button" class="pass-toggle" onclick="togglePass('adminPass')" title="Показать/скрыть пароль">👱</button>
                </div>
            </label>

            <label class="check-row demo-row">
                <input type="checkbox" name="install_demo" value="1" <?= $demoChecked ? 'checked' : '' ?>>
              <span>
                    Заполнить сайт примерами всех модулей
                    <span class="check-sub">Статья в блоге про u38 CMs, справочник о работе движка, фотоальбом, файл и ветвистые комментарии</span>
                </span>
            </label>

            <button type="submit">Установить u38 CMS</button>
        </form>
        <?php endif; ?>
    <?php endif; ?>
    </div>

    <script>
    function togglePass(id) {
        const el = document.getElementById(id);
        if (el) el.type = el.type === 'password' ? 'text' : 'password';
    }
    </script>
</body>
</html>