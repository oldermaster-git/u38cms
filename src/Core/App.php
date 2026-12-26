<?php

declare(strict_types=1);

namespace App\Core;

use App\Services\TrafficService;

final class App
{
    public function __construct(private readonly Container $container) {}

    public function run(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri    = $_SERVER['REQUEST_URI'] ?? '/';
        $path   = '/' . trim(parse_url($uri, PHP_URL_PATH) ?: '/', '/');

        /** @var Cache $cache */
        $cache = $this->container->get(Cache::class);
        $isAdmin = str_starts_with($path, '/admin');

        if ($isAdmin && $method === 'POST') {
            $cache->clear();
        }

        $isSystemPath = $isAdmin
            || str_starts_with($path, '/api/')
            || $path === '/feed.xml'
            || $path === '/sitemap.xml'
            || $path === '/robots.txt';

        $this->container->get(Auth::class);
        $isGuest = empty($_SESSION['u38_user_id']);

        // Режим обслуживания (Maintenance Mode) из config/config.php
        $cfgFile = ROOT_DIR . '/config/config.php';
        $cfg = is_file($cfgFile) ? (require $cfgFile) : [];
        $maint = $cfg['maintenance'] ?? [];
        if (!empty($maint['enabled']) && !$isAdmin && $path !== '/login' && $path !== '/logout') {
            $secret = trim((string)($maint['key'] ?? ''));
            if ($secret !== '' && isset($_GET['preview']) && hash_equals($secret, (string)$_GET['preview'])) {
                setcookie('u38_maint_bypass', hash('sha256', $secret), time() + 86400 * 30, '/');
                header('Location: ' . (parse_url($uri, PHP_URL_PATH) ?: '/'));
                exit;
            }
            $hasBypass = $secret !== ''
                && isset($_COOKIE['u38_maint_bypass'])
                && hash_equals(hash('sha256', $secret), (string)$_COOKIE['u38_maint_bypass']);

            if ($isGuest && !$hasBypass) {
                $this->renderMaintenance($cfg, $maint);
                return;
            }
        }

        /** @var TrafficService $traffic */
        $traffic = $this->container->get(TrafficService::class);

        if (!$isSystemPath && $method === 'GET') {
            $traffic->handleRedirect($path);
        }

        $isDynamicPage = $isSystemPath
            || $path === '/feedback'
            || $path === '/login'
            || $path === '/register'
            || (bool)preg_match('#^/news/[^/]+/[^/]+$#', $path);

        $canCache = $isGuest && !$isDynamicPage && $method === 'GET' && empty($_GET);

        if ($canCache) {
            $cachedHtml = $cache->get('page:' . $path);
            if ($cachedHtml !== null) {
                $traffic->trackVisit($path);
                header('X-u38-Cache: HIT');
                echo $cachedHtml;
                return;
            }
        }

        /** @var Router $router */
        $router = $this->container->get(Router::class);
        $match = $router->match($method, $uri);

        if ($match === null) {
            $this->notFound();
            return;
        }

        [$handler, $params] = $match;
        [$controllerClass, $action] = $handler;

        $controller = $this->container->get($controllerClass);
        $response = $controller->$action(...$params);

        if ($response === null) {
            $this->notFound();
            return;
        }

        if (!$isSystemPath && $method === 'GET') {
            $traffic->trackVisit($path);
        }

        if ($canCache && is_string($response)) {
            $cache->set('page:' . $path, $response, 3600);
            header('X-u38-Cache: MISS');
        }

        echo $response;
    }

    private function renderMaintenance(array $cfg, array $maint): void
    {
        http_response_code(503);
        header('Retry-After: 3600');
        header('Content-Type: text/html; charset=utf-8');
        $site = htmlspecialchars((string)($cfg['site_name'] ?? 'Сайт'), ENT_QUOTES, 'UTF-8');
        $text = nl2br(htmlspecialchars((string)($maint['message'] ?? 'На сайте проводятся плановые технические работы. Скоро мы вернёмся.'), ENT_QUOTES, 'UTF-8'));
        echo '<!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $site . ' — технические работы</title><style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;color:#0f172a;padding:20px}.box{max-width:480px;background:#fff;padding:36px 32px;border-radius:14px;box-shadow:0 10px 25px rgba(15,23,42,.08);text-align:center}h1{margin:0 0 12px;font-size:1.45rem}p{margin:0;color:#475569;line-height:1.6;font-size:1rem}.tag{display:inline-block;margin-bottom:14px;padding:4px 12px;background:#e0f2fe;color:#0369a1;border-radius:99px;font-size:.82rem;font-weight:600}</style></head><body><div class="box"><div class="tag">Технические работы</div><h1>' . $site . '</h1><p>' . $text . '</p></div></body></html>';
    }

    private function notFound(): void
    {
        http_response_code(404);
        /** @var View $view */
        $view = $this->container->get(View::class);
        echo $view->render('404', ['title' => 'Страница не найдена']);
    }
}
