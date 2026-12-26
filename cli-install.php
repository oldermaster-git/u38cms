#!/usr/bin/env php
<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

$opts = getopt('', [
    'db-host::', 'db-name:', 'db-user:', 'db-pass::', 'db-prefix::',
    'site-name::', 'site-url::', 'admin-user::', 'admin-email::', 'admin-pass:',
]);

$configPath = __DIR__ . '/config/config.php';
$schemaPath = __DIR__ . '/install/schema.sql';

if (is_file($configPath)) {
    fwrite(STDERR, "u38 CMS is already installed.\n");
    exit(1);
}

$dbHost     = trim((string)($opts['db-host'] ?? '127.0.0.1'));
$dbName     = trim((string)($opts['db-name'] ?? ''));
$dbUser     = trim((string)($opts['db-user'] ?? ''));
$dbPass     = (string)($opts['db-pass'] ?? '');
$prefix     = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($opts['db-prefix'] ?? 'u38_'));
$siteName   = trim((string)($opts['site-name'] ?? 'Мой сайт на u38 CMS'));
$siteUrl    = rtrim(trim((string)($opts['site-url'] ?? '')), '/');
$adminUser  = trim((string)($opts['admin-user'] ?? 'admin'));
$adminEmail = trim((string)($opts['admin-email'] ?? ''));
$adminPass  = (string)($opts['admin-pass'] ?? '');

if ($dbName === '' || $dbUser === '' || strlen($adminPass) < 6) {
    fwrite(STDERR, "Missing required arguments.\n");
    exit(1);
}

if (!preg_match('/^[a-zA-Z0-9_]{3,60}$/', $adminUser)) {
    $adminUser = 'admin';
}

try {
    $pdo = new PDO("mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $sql = str_replace('{table}', $prefix, (string)file_get_contents($schemaPath));
    $pdo->exec($sql);

    $hash = password_hash($adminPass, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO `{$prefix}users` (`username`, `email`, `password_hash`, `role`, `is_active`, `created_at`) VALUES (?, ?, ?, 'admin', 1, NOW())");
    $stmt->execute([$adminUser, $adminEmail, $hash]);

    $configData = [
        'site_name' => $siteName,
        'site_url'  => $siteUrl,
        'db' => ['host' => $dbHost, 'name' => $dbName, 'user' => $dbUser, 'pass' => $dbPass, 'charset' => 'utf8mb4', 'prefix' => $prefix],
        'admin' => ['login' => $adminUser, 'password_hash' => $hash],
        'allow_registration' => true,
        'maintenance' => ['enabled' => 0, 'message' => 'На сайте проводятся плановые технические работы. Скоро мы вернёмся в обычном режиме.', 'key' => ''],
        'antispam' => ['words' => ['онлайн казино', '1xbet', 'melbet', 'mostbet', 'pin-up', 'viagra', 'porn', 'xxx'], 'ips' => []],
        'notifications' => ['on_comment' => 1, 'on_feedback' => 1, 'email_enabled' => 0, 'email_to' => $adminEmail, 'email_mode' => 'smtp', 'smtp_host' => '', 'smtp_port' => 465, 'smtp_user' => '', 'smtp_pass' => '', 'max_enabled' => 0, 'max_token' => '', 'max_target_type' => 'user_id', 'max_chat_id' => ''],
        'site_description' => '',
        'schema_org_type'  => 'Organization',
        'schema_org_name'  => $siteName,
        'schema_org_logo'  => '',
        'schema_same_as'   => [],
    ];

    if (!is_dir(dirname($configPath))) {
        mkdir(dirname($configPath), 0755, true);
    }
    file_put_contents($configPath, "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($configData, true) . ";\n", LOCK_EX);

    @unlink(__FILE__);
    @unlink(__DIR__ . '/install.php');
    @unlink(__DIR__ . '/public/install.php');
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
