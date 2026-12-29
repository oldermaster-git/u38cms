<?php
declare(strict_types=1);

define('ROOT_DIR', __DIR__);

spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }
    $rel = str_replace('\\', '/', substr($class, 4)) . '.php';
    $file = ROOT_DIR . '/src/' . $rel;
    if (is_file($file)) {
        require $file;
    }
});

if (!is_file(ROOT_DIR . '/config/config.php')) {
    header('Location: /install.php');
    exit;
}

$config = require ROOT_DIR . '/config/config.php';
$container = new \App\Core\Container();
$registerServices = require ROOT_DIR . '/config/services.php';
$registerServices($container, $config, ROOT_DIR . '/config/config.php');

$app = new \App\Core\App($container, $config, ROOT_DIR);
$app->run();
