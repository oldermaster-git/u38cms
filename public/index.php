<?php

declare(strict_types=1);

define('ROOT_DIR', dirname(__DIR__));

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
use App\Core\Database;
use App\Core\EventDispatcher;
use App\Core\Router;
use App\Core\View;
use App\Modules\Pages\PageController;
use App\Modules\Pages\PageRepository;

$config = require ROOT_DIR . '/config/config.php';

$container = new Container();
$container->set('config', fn() => $config);
$container->set(Database::class, fn() => new Database($config['db']));
$container->set(EventDispatcher::class, fn() => new EventDispatcher());
$container->set(View::class, fn() => new View(ROOT_DIR . '/templates', $config));
$container->set(Router::class, fn() => new Router());

$container->set(PageRepository::class, fn(Container $c) => new PageRepository($c->get(Database::class)));
$container->set(PageController::class, fn(Container $c) => new PageController(
    $c->get(PageRepository::class),
    $c->get(View::class),
    $c->get(EventDispatcher::class)
));

/** @var Router $router */
$router = $container->get(Router::class);
$router->get('/', [PageController::class, 'home']);
$router->get('/{slug}', [PageController::class, 'show']);

$app = new App($container);
$app->run();