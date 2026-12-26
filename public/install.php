<?php
declare(strict_types=1);

// Укажите точное имя вашего файла конфига в папке config/ (например, config.php или app.php)
$configPath = dirname(__DIR__) . '/config/config.php';
$schemaPath = dirname(__DIR__) . '/install/schema.sql';

if (file_exists($configPath)) {
    http_response_code(403);
    exit('u38 CMS уже установлена. Удалите public/install.php для безопасности.');
}

$errors = [];
$checks = [
    'PHP >= 8.2'       => version_compare(PHP_VERSION, '8.2.0', '>='),
    'PDO MySQL'        => extension_loaded('pdo_mysql'),
    'ZipArchive'       => extension_loaded('zip'),
    'Права на config/' => is_writable(dirname($configPath)),
];

$canInstall = !in_array(false, $checks, true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canInstall) {
    $dbHost     = trim((string)($_POST['db_host'] ?? '127.0.0.1'));
    $dbName     = trim((string)($_POST['db_name'] ?? ''));
    $dbUser     = trim((string)($_POST['db_user'] ?? ''));
    $dbPass     = (string)($_POST['db_pass'] ?? '');
    $prefix     = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($_POST['db_prefix'] ?? 'u38_'));
    $siteName   = trim((string)($_POST['site_name'] ?? 'Мой сайт на u38 CMS'));
    $adminUser  = trim((string)($_POST['admin_user'] ?? 'admin'));
    $adminEmail = trim((string)($_POST['admin_email'] ?? ''));
    $adminPass  = (string)($_POST['admin_pass'] ?? '');

    if ($dbName === '' || $dbUser === '' || !preg_match('/^[a-zA-Z0-9_]{3,60}$/', $adminUser) || strlen($adminPass) < 6) {
        $errors[] = 'Проверьте поля: логин (3–60 символов, латиница/цифры/_), пароль — минимум 6 символов.';
    }

    if ($errors === []) {
        try {
            $dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";
            $pdo = new PDO($dsn, $dbUser, $dbPass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);

            if (!file_exists($schemaPath)) {
                throw new RuntimeException('Файл install/schema.sql не найден.');
            }

            // 1. Разворачиваем таблицы с подстановкой префикса {table}
            $rawSql = (string)file_get_contents($schemaPath);
            $sql = str_replace('{table}', $prefix, $rawSql);
            $pdo->exec($sql);

            // 2. Создаем первого администратора в таблице {table}users
            $hash = password_hash($adminPass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                "INSERT INTO `{$prefix}users` (`username`, `email`, `password_hash`, `role`, `is_active`, `created_at`) 
                 VALUES (?, ?, ?, 'admin', 1, NOW())"
            );
            $stmt->execute([$adminUser, $adminEmail, $hash]);

            // 3. Генерируем конфиг строго в вашей структуре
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
                'maintenance' => [
                    'enabled' => 0,
                    'message' => 'На сайте проводятся плановые технические работы. Скоро мы вернёмся в обычном режиме.',
                    'key'     => '',
                ],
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
            file_put_contents($configPath, $configContent, LOCK_EX);

            // 4. Самоудаление инсталлятора
            @unlink(__FILE__);

            header('Location: /admin');
            exit;
        } catch (Throwable $e) {
            $errors[] = 'Ошибка установки: ' . $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Установка u38 CMS</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 540px; margin: 40px auto; padding: 0 16px; color: #111; }
        .box { border: 1px solid #ddd; padding: 20px; border-radius: 6px; margin-bottom: 20px; }
        label { display: block; margin-top: 12px; font-weight: 600; font-size: 14px; }
        input { width: 100%; padding: 8px; margin-top: 4px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
        button { margin-top: 20px; width: 100%; padding: 10px; background: #111; color: #fff; border: 0; border-radius: 4px; cursor: pointer; font-size: 15px; }
        .ok { color: #0a7b34; } .fail { color: #c00; } .err { background: #fee; border: 1px solid #c00; padding: 10px; margin-bottom: 16px; border-radius: 4px; }
    </style>
</head>
<body>
    <h1>Установка u38 CMS</h1>

    <div class="box">
        <strong>Проверка сервера:</strong>
        <ul>
            <?php foreach ($checks as $label => $passed): ?>
                <li class="<?= $passed ? 'ok' : 'fail' ?>"><?= htmlspecialchars($label) ?>: <?= $passed ? 'OK' : 'Ошибка' ?></li>
            <?php endforeach; ?>
        </ul>
    </div>

    <?php if ($errors !== []): ?>
        <div class="err"><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
    <?php endif; ?>

    <?php if ($canInstall): ?>
    <form method="post" class="box">
        <h3>База данных</h3>
        <label>Хост БД <input type="text" name="db_host" value="<?= htmlspecialchars($_POST['db_host'] ?? '127.0.0.1') ?>" required></label>
        <label>Имя базы данных <input type="text" name="db_name" value="<?= htmlspecialchars($_POST['db_name'] ?? '') ?>" required></label>
        <label>Пользователь БД <input type="text" name="db_user" value="<?= htmlspecialchars($_POST['db_user'] ?? '') ?>" required></label>
        <label>Пароль БД <input type="password" name="db_pass"></label>
        <label>Префикс таблиц <input type="text" name="db_prefix" value="<?= htmlspecialchars($_POST['db_prefix'] ?? 'u38_') ?>" required></label>

        <h3>Сайт и администратор</h3>
        <label>Название сайта <input type="text" name="site_name" value="<?= htmlspecialchars($_POST['site_name'] ?? 'Мой сайт на u38 CMS') ?>" required></label>
        <label>Логин администратора <input type="text" name="admin_user" value="<?= htmlspecialchars($_POST['admin_user'] ?? 'admin') ?>" pattern="[a-zA-Z0-9_]{3,60}" required></label>
        <label>Email администратора <input type="email" name="admin_email" value="<?= htmlspecialchars($_POST['admin_email'] ?? '') ?>"></label>
        <label>Пароль администратора <input type="password" name="admin_pass" minlength="6" required></label>

        <button type="submit">Установить u38 CMS</button>
    </form>
    <?php endif; ?>
</body>
</html>
