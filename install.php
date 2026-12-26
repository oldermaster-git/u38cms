<?php
declare(strict_types=1);

$configPath = __DIR__ . '/config/config.php';
$schemaPath = __DIR__ . '/install/schema.sql';

// Если нажали кнопку удаления инсталлятора после успешной установки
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
    $dbHost     = trim((string)($_POST['db_host'] ?? '127.0.0.1'));
    $dbName     = trim((string)($_POST['db_name'] ?? ''));
    $dbUser     = trim((string)($_POST['db_user'] ?? ''));
    $dbPass     = (string)($_POST['db_pass'] ?? '');
    $prefix     = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($_POST['db_prefix'] ?? 'u38_'));
    $siteName   = trim((string)($_POST['site_name'] ?? 'Мой сайт на u38 CMS'));
    $adminUser  = trim((string)($_POST['admin_user'] ?? 'admin'));
    $adminEmail = trim((string)($_POST['admin_email'] ?? ''));
    $adminPass  = (string)($_POST['admin_pass'] ?? '');
    $forceDrop  = !empty($_POST['force_drop']);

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

            // Проверяем, есть ли уже таблицы с этим префиксом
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

                // 2. Создаем первого администратора в таблице {table}users
                $hash = password_hash($adminPass, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare(
                    "INSERT INTO `{$prefix}users` (`username`, `email`, `password_hash`, `role`, `is_active`, `created_at`) 
                     VALUES (?, ?, ?, 'admin', 1, NOW())"
                );
                $stmt->execute([$adminUser, $adminEmail, $hash]);

                // 3. Генерируем config/config.php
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
        .check-row { display: flex; align-items: center; gap: 8px; margin-top: 14px; padding: 10px; background: #fffbeb; border: 1px solid #f59e0b; border-radius: 6px; font-size: 14px; cursor: pointer; }
        .check-row input { width: auto; margin: 0; }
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
            <h2 style="margin-top:0;color:#065f46;">u38 CMS успешно установлена!</h2>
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
                    <li class="<?= $passed ? 'ok' : 'fail' ?>"><?= htmlspecialchars($label) ?>: <?= $passed ? 'OK' : 'Ошибка' ?></li>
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
            <label>Пароль БД
                <div class="pass-wrap">
                    <input type="password" id="dbPass" name="db_pass" value="<?= htmlspecialchars($keepDbPass) ?>">
                    <button type="button" class="pass-toggle" onclick="togglePass('dbPass')" title="Показать/скрыть пароль">👁</button>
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
                    <button type="button" class="pass-toggle" onclick="togglePass('adminPass')" title="Показать/скрыть пароль">👁</button>
                </div>
            </label>

            <button type="submit">Установить u38 CMS</button>
        </form>
        <?php endif; ?>
    <?php endif; ?>

    <script>
    function togglePass(id) {
        const el = document.getElementById(id);
        if (el) el.type = el.type === 'password' ? 'text' : 'password';
    }
    </script>
</body>
</html>
