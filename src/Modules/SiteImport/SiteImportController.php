<?php

declare(strict_types=1);

namespace App\Modules\SiteImport;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Database;
use App\Core\View;
use App\Modules\Menu\MenuService;
use App\Modules\SiteImport\Drivers\DanneoDriver;
use App\Modules\SiteImport\Drivers\InstantCmsDriver;
use App\Modules\SiteImport\Drivers\StaticHtmlDriver;
use App\Services\AuditService;
use App\Services\ImageOptimizer;
use App\Services\TotpService;

final class SiteImportController
{
    private readonly Database $db;
    private readonly Auth $auth;
    private readonly View $view;
    private readonly ImageOptimizer $optimizer;
    private readonly Cache $cache;
    private readonly string $rootDir;

    public function __construct(
        ?Database $db = null,
        ?Auth $auth = null,
        ?View $view = null,
        ?ImageOptimizer $optimizer = null,
        ?Cache $cache = null,
        ?string $rootDir = null
    ) {
        $this->rootDir = $rootDir ?? (defined('ROOT_DIR') ? ROOT_DIR : dirname(__DIR__, 3));
        $config = require $this->rootDir . '/config/config.php';

        $this->db = $db ?? new Database($config['db']);
        $this->auth = $auth ?? new Auth($config, $this->db, new TotpService(), new AuditService($this->db));
        $this->optimizer = $optimizer ?? new ImageOptimizer();
        $this->cache = $cache ?? new Cache($this->rootDir . '/storage/cache');

        if ($view !== null) {
            $this->view = $view;
        } else {
            $menu = new MenuService($this->db);
            $uri = $_SERVER['REQUEST_URI'] ?? '/admin/site-import';
            $this->view = new View($this->rootDir . '/templates', $config + array(
                'auth'        => $this->auth,
                'menuTree'    => $menu->getTree($uri, 'header'),
                'footerMenu'  => $menu->getTree($uri, 'footer'),
                'sidebarMenu' => $menu->getTree($uri, 'sidebar'),
            ));
        }
    }

    public function index(): string
    {
        $this->requireAdmin();

        return $this->view->render('siteimport/form', array(
            'title'  => 'Миграция и импорт сайтов',
            'csrf'   => $this->auth->csrfToken(),
            'form'   => $this->defaultForm(),
            'scan'   => null,
            'result' => null,
            'error'  => null,
        ), 'admin/layout');
    }

    public function scan(): string
    {
        $this->requireAdmin();
        $this->checkCsrf();

        $form = $this->extractForm();
        $scan = null;
        $error = null;

        try {
            $driver = $this->createDriver($form);
            $scan = $driver->scan();
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        return $this->view->render('siteimport/form', array(
            'title'  => 'Миграция и импорт сайтов',
            'csrf'   => $this->auth->csrfToken(),
            'form'   => $form,
            'scan'   => $scan,
            'result' => null,
            'error'  => $error,
        ), 'admin/layout');
    }

    public function run(): string
    {
        $this->requireAdmin();
        $this->checkCsrf();

        $form = $this->extractForm();
        $result = null;
        $error = null;

        try {
            $driver = $this->createDriver($form);
            $result = $driver->import();
            $this->cache->clear();
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        return $this->view->render('siteimport/form', array(
            'title'  => 'Миграция и импорт сайтов',
            'csrf'   => $this->auth->csrfToken(),
            'form'   => $form,
            'scan'   => null,
            'result' => $result,
            'error'  => $error,
        ), 'admin/layout');
    }

    /**
     * @param array<string, mixed> $form
     */
    private function createDriver(array $form): ImportDriverInterface
    {
        $driver = match ($form['driver']) {
            'static_html' => new StaticHtmlDriver($this->db, $this->optimizer, $this->rootDir),
            'danneo'      => new DanneoDriver($this->db, $this->optimizer, $this->rootDir),
            default       => throw new \RuntimeException('Неизвестный драйвер импорта: ' . $form['driver']),
            'instantcms'  => new InstantCmsDriver($this->db, $this->optimizer, $this->rootDir),
        };

        $driver->configure($form);
        return $driver;
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultForm(): array
    {
        return array(
            'driver'           => 'danneo',
            'source_dir'       => dirname($this->rootDir) . '/shvejmash.ru',
            'content_selector' => 'main, article, #content, .content, body',
            'slug_prefix'      => '',
            'strip_nav_footer' => true,
            'create_redirects' => true,
            'add_to_menu'      => false,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function extractForm(): array
    {
        return array(
            'driver'           => (string)($_POST['driver'] ?? 'static_html'),
            'source_dir'       => trim((string)($_POST['source_dir'] ?? '')),
            'content_selector' => trim((string)($_POST['content_selector'] ?? 'body')),
            'slug_prefix'      => trim((string)($_POST['slug_prefix'] ?? '')),
            'strip_nav_footer' => isset($_POST['strip_nav_footer']),
            'create_redirects' => isset($_POST['create_redirects']),
            'add_to_menu'      => isset($_POST['add_to_menu']),
        );
    }

    private function requireAdmin(): void
    {
        if (!$this->auth->isAdmin()) {
            header('Location: /admin/login');
            exit;
        }
    }

    private function checkCsrf(): void
    {
        if (!$this->auth->verifyCsrf($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Ошибка безопасности (CSRF).');
        }
    }
}
