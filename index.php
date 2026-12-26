<?php
/**
 * Единая точка входа u38 CMS
 * Файл: index.php
 */
declare(strict_types=1);

define('ROOT_DIR', __DIR__);

if (!is_file(ROOT_DIR . '/config/config.php') && is_file(ROOT_DIR . '/install.php')) {
    header('Location: /install.php', true, 302);
    exit;
}

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = ROOT_DIR . '/src/' . $relative . '.php';
    if (is_file($file)) {
        require $file;
    }
});

use App\Core\App;
use App\Core\Container;
use App\Core\Router;

$configPath = ROOT_DIR . '/config/config.php';
$config = require $configPath;

$container = new Container();
(require ROOT_DIR . '/config/services.php')($container, $config, $configPath);
(require ROOT_DIR . '/config/events.php')($container, $config);

/** @var Router $router */
$router = $container->get(Router::class);
(require ROOT_DIR . '/config/routes.php')($router);

(new App($container))->run();
