<?php

declare(strict_types=1);

/**
 * Регистрация сервисов и контроллеров в DI-контейнере u38 CMS
 * Файл: config/services.php
 */

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Container;
use App\Core\Database;
use App\Core\EventDispatcher;
use App\Core\Migrator;
use App\Core\Router;
use App\Core\View;
use App\Modules\Admin\AdminAlbumsController;
use App\Modules\Admin\AdminAnalyticsController;
use App\Modules\Admin\AdminAuditController;
use App\Modules\Admin\AdminBackupController;
use App\Modules\Admin\AdminBlocksController;
use App\Modules\Admin\AdminBlogController;
use App\Modules\Admin\AdminCommentController;
use App\Modules\Admin\AdminFeedbackController;
use App\Modules\Admin\AdminMediaController;
use App\Modules\Admin\AdminMenuController;
use App\Modules\Admin\AdminMigrationController;
use App\Modules\Admin\AdminPagesController;
use App\Modules\Admin\AdminRedirectController;
use App\Modules\Admin\AdminReferenceController;
use App\Modules\Admin\AdminSettingsController;
use App\Modules\Admin\AdminUpdateController;
use App\Services\UpdateService;
use App\Modules\Admin\AdminUploadController;
use App\Modules\Admin\AdminUsersController;
use App\Modules\Albums\AlbumController;
use App\Modules\Albums\AlbumRepository;
use App\Modules\Auth\AuthController;
use App\Modules\Blocks\BlockService;
use App\Modules\Blog\BlogController;
use App\Modules\Blog\BlogRepository;
use App\Modules\Admin\AdminContentTypesController;
use App\Modules\ContentTypes\ContentTypeController;
use App\Modules\ContentTypes\ContentTypeRepository;
use App\Modules\Blog\FeedController;
use App\Modules\Admin\AdminFilesController;
use App\Modules\Files\FileController;
use App\Modules\Files\FileRepository;
use App\Modules\Comments\CommentController;
use App\Modules\Feedback\FeedbackController;
use App\Modules\Menu\MenuService;
use App\Modules\Pages\PageController;
use App\Modules\Pages\PageRepository;
use App\Modules\Reference\ReferenceController;
use App\Modules\Reference\ReferenceRepository;
use App\Modules\Search\SearchController;
use App\Modules\Search\SearchService;
use App\Modules\Seo\SeoController;
use App\Services\AuditService;
use App\Services\CommentService;
use App\Services\ImageOptimizer;
use App\Services\SchemaService;
use App\Services\TotpService;
use App\Services\TrafficService;
use App\Modules\Admin\AdminModulesController;
use App\Services\ModuleManager;

return static function (Container $container, array $config, string $configPath): void {
    // Ядро системы
    $container->set('config', fn() => $config);
    $container->set(Database::class, fn() => new Database($config['db']));
    $container->set(EventDispatcher::class, fn() => new EventDispatcher());
    $container->set(Router::class, fn() => new Router());
    $container->set(Cache::class, fn() => new Cache(ROOT_DIR . '/storage/cache'));
    $container->set(Migrator::class, fn(Container $c) => new Migrator(
        $c->get(Database::class),
        ROOT_DIR . '/database/migrations'
    ));
    $container->set(TotpService::class, fn() => new TotpService());
    $container->set(AuditService::class, fn(Container $c) => new AuditService($c->get(Database::class)));
    $container->set(Auth::class, fn(Container $c) => new Auth(
        $config,
        $c->get(Database::class),
        $c->get(TotpService::class),
        $c->get(AuditService::class)
    ));

    // Сервисы модулей
    $container->set(MenuService::class, fn(Container $c) => new MenuService($c->get(Database::class)));
    $container->set(BlockService::class, fn(Container $c) => new BlockService(
        $c->get(Database::class),
        $c->get(SchemaService::class),
        $c->get(CommentService::class)
    ));
    $container->set(SearchService::class, fn(Container $c) => new SearchService($c->get(Database::class)));
    $container->set(ImageOptimizer::class, fn() => new ImageOptimizer());
    $container->set(TrafficService::class, fn(Container $c) => new TrafficService($c->get(Database::class)));
    $container->set(CommentService::class, fn(Container $c) => new CommentService(
        $c->get(Database::class),
        $c->get(EventDispatcher::class)
    ));

    $container->set(SchemaService::class, fn(Container $c) => new SchemaService(
        $config,
        $c->get(EventDispatcher::class)
    ));
    $container->set(ContentTypeRepository::class, fn(Container $c) => new ContentTypeRepository($c->get(Database::class)));
$container->set(ContentTypeController::class, fn(Container $c) => new ContentTypeController(
    $c->get(ContentTypeRepository::class),
    $c->get(View::class),
    $c->get(Auth::class),
    $c->get(CommentService::class),
    $c->get(SchemaService::class)
));
$container->set(AdminContentTypesController::class, fn(Container $c) => new AdminContentTypesController(
    $c->get(Database::class),
    $c->get(View::class),
    $c->get(Auth::class)
));

    // Шаблонизатор с глобальными данными и хелперами
    $container->set(View::class, function (Container $c) use ($config): View {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $menu = $c->get(MenuService::class);

        return new View(
            ROOT_DIR . '/templates',
            $config + [
                'auth'            => $c->get(Auth::class),
                'schema'          => $c->get(SchemaService::class),
                'menuTree'        => $menu->getTree($uri, 'header'),
                'footerMenu'      => $menu->getTree($uri, 'footer'),
                'sidebarMenu'     => $menu->getTree($uri, 'sidebar'),
                'block'           => fn(string $slug): string => $c->get(BlockService::class)->render($slug),
                'blocks'          => fn(string $position): string => $c->get(BlockService::class)->renderPosition($position),
                'parseShortcodes' => fn(string $html): string => $c->get(BlockService::class)->parseShortcodes($html),
                'availableBlocks' => fn(): array => $c->get(BlockService::class)->getAll(),
            ]
        );
    });
    // Репозитории и публичные контроллеры
    $container->set(PageRepository::class, fn(Container $c) => new PageRepository($c->get(Database::class)));
    $container->set(PageController::class, fn(Container $c) => new PageController(
        $c->get(PageRepository::class),
        $c->get(View::class),
        $c->get(EventDispatcher::class),
        $c->get(SchemaService::class)
    ));

        $container->set(AlbumRepository::class, fn(Container $c) => new AlbumRepository($c->get(Database::class)));
    $container->set(AlbumController::class, fn(Container $c) => new AlbumController(
        $c->get(AlbumRepository::class),
        $c->get(View::class),
        $c->get(Auth::class),
        $c->get(CommentService::class),
        $c->get(SchemaService::class)
    ));
    $container->set(FileRepository::class, fn(Container $c) => new FileRepository($c->get(Database::class)));
$container->set(FileController::class, fn(Container $c) => new FileController(
    $c->get(FileRepository::class),
    $c->get(View::class),
    $c->get(Auth::class),
    $c->get(CommentService::class),
    $c->get(SchemaService::class),
    ROOT_DIR
));
$container->set(AdminFilesController::class, fn(Container $c) => new AdminFilesController(
    $c->get(Database::class),
    $c->get(View::class),
    $c->get(Auth::class),
    $c->get(ImageOptimizer::class) === null ? ROOT_DIR : ROOT_DIR
));
    $container->set(AdminAlbumsController::class, fn(Container $c) => new AdminAlbumsController(
        $c->get(Database::class),
        $c->get(View::class),
        $c->get(Auth::class),
        $c->get(ImageOptimizer::class),
        ROOT_DIR
    ));

    $container->set(ReferenceRepository::class, fn(Container $c) => new ReferenceRepository($c->get(Database::class)));
    $container->set(ReferenceController::class, fn(Container $c) => new ReferenceController(
        $c->get(ReferenceRepository::class),
        $c->get(View::class),
        $c->get(Auth::class),
        $c->get(CommentService::class),
        $c->get(SchemaService::class)
    ));
    $container->set(AdminReferenceController::class, fn(Container $c) => new AdminReferenceController(
        $c->get(Database::class),
        $c->get(View::class),
        $c->get(Auth::class),
        $c->get(ReferenceRepository::class)
    ));
    // Вывод настраиваемых блоков на главной странице из таблицы {home_widgets}
    $container->get(EventDispatcher::class)->on('page.before_render', function (stdClass $event) use ($container): void {
        if (($event->page->slug ?? '') !== 'home') {
            return;
        }

        $db = $container->get(Database::class);
        $view = $container->get(View::class);
        $e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        try {
            $widgets = $db->fetchAll('SELECT * FROM {home_widgets} WHERE `is_active` = 1 ORDER BY `sort_order` ASC, `id` ASC');
        } catch (\Throwable) {
            return;
        }

        foreach ($widgets as $w) {
            $slug  = (string) ($w['slug'] ?? '');
            $title = (string) ($w['title'] ?? '');
            $limit = max(1, (int) ($w['items_limit'] ?? 5));

            // 1. Последние новости (Блог)
            if ($slug === 'blog' && \App\Services\ModuleManager::active('blog')) {
                try {
                    $posts = $db->fetchAll(
                        'SELECT `title`, `slug`, `excerpt`, `content`, `cover`, `published_at` FROM {blog_posts} WHERE `is_active` = 1 AND `published_at` <= NOW() ORDER BY `published_at` DESC LIMIT ' . $limit
                    );
                    if (!empty($posts)) {
                        $html = '<section class="home-widget home-widget-blog" style="margin-top:2rem;">';
                        if ($title !== '') {
                            $html .= '<h2>' . $e($title) . '</h2>';
                        }

                        if ($limit === 1) {
                            $p = $posts[0];
                            $date = !empty($p['published_at']) ? date('d.m.Y', strtotime((string)$p['published_at'])) : '';
                            $html .= '<div style="border-top:1px solid #e2e8f0;padding-top:1.2rem;">';
                            $html .= '<h3 style="margin:0 0 6px;"><a href="/blog/' . $e((string)$p['slug']) . '" style="text-decoration:none;">' . $e((string)$p['title']) . '</a></h3>';
                            if ($date !== '') {
                                $html .= '<div style="color:#64748b;font-size:0.88rem;margin-bottom:14px;">' . $date . '</div>';
                            }
                            if (!empty($p['cover'])) {
                                $html .= '<img src="' . $e((string)$p['cover']) . '" alt="' . $e((string)$p['title']) . '" style="max-width:100%;height:auto;border-radius:8px;margin-bottom:16px;display:block;">';
                            }
                            $html .= '<div class="blog-full-content">' . (string)($p['content'] ?? '') . '</div>';
                            $html .= '</div>';
                        } else {
                            $html .= '<div style="display:flex;flex-direction:column;gap:16px;">';
                            foreach ($posts as $p) {
                                $date = !empty($p['published_at']) ? date('d.m.Y', strtotime((string)$p['published_at'])) : '';
                                $html .= '<div style="display:flex;gap:16px;align-items:flex-start;padding-bottom:16px;border-bottom:1px solid #e2e8f0;">';
                                if (!empty($p['cover'])) {
                                    $html .= '<a href="/blog/' . $e((string)$p['slug']) . '" style="flex-shrink:0;">';
                                    $html .= '<img src="' . $e((string)$p['cover']) . '" alt="' . $e((string)$p['title']) . '" style="width:130px;height:82px;object-fit:contain;background:#f8fafc;padding:4px;border-radius:8px;display:block;border:1px solid #e2e8f0;">';
                                    $html .= '</a>';
                                }
                                $html .= '<div style="min-width:0;flex:1;">';
                                $html .= '<a href="/blog/' . $e((string)$p['slug']) . '" style="font-size:1.08rem;font-weight:600;text-decoration:none;">' . $e((string)$p['title']) . '</a>';
                                if ($date !== '') {
                                    $html .= '<div style="color:#64748b;font-size:0.84rem;margin:4px 0;">' . $date . '</div>';
                                }
                                if (!empty($p['excerpt'])) {
                                    $html .= '<p style="margin:6px 0 0;color:#334155;font-size:0.95rem;">' . $e((string)$p['excerpt']) . '</p>';
                                }
                                $html .= '</div></div>';
                            }
                            $html .= '</div>';
                        }
                        $html .= '</section>';
                        $event->extraHtml .= $html;
                    }
                } catch (\Throwable) {
                }
            }
            // 2. Свежие файлы
            if ($slug === 'files' && \App\Services\ModuleManager::active('files')) {
                try {
                    $files = $db->fetchAll(
                        'SELECT `title`, `slug`, `created_at` FROM {files} WHERE `is_active` = 1 ORDER BY `created_at` DESC, `id` DESC LIMIT ' . $limit
                    );
                    if (!empty($files)) {
                        $html = '<section class="home-widget home-widget-files" style="margin-top:2rem;">';
                        $html .= '<h2>' . $e($title) . '</h2><ul style="list-style:none;padding:0;margin:0;">';
                        foreach ($files as $f) {
                            $date = !empty($f['created_at']) ? date('d.m.Y', strtotime((string)$f['created_at'])) : '';
                            $html .= '<li style="padding:8px 0;border-bottom:1px solid #e2e8f0;display:flex;justify-content:space-between;gap:12px;">';
                            $html .= '<a href="/files/' . $e((string)$f['slug']) . '">' . $e((string)$f['title']) . '</a>';
                            if ($date !== '') {
                                $html .= '<span style="color:#64748b;font-size:0.88rem;white-space:nowrap;">' . $date . '</span>';
                            }
                            $html .= '</li>';
                        }
                        $html .= '</ul></section>';
                        $event->extraHtml .= $html;
                    }
                } catch (\Throwable) {
                }
            }

            // 3. Статьи (родной шаблон)
            if ($slug === 'reference' && \App\Services\ModuleManager::active('reference') && class_exists(ReferenceRepository::class)) {
                try {
                    $articles = $container->get(ReferenceRepository::class)->getLatestArticles($limit);
                    if (!empty($articles)) {
                        $event->extraHtml .= $view->render('reference/home_widget', [
                            'articles' => $articles,
                            'title'    => $title,
                        ], null);
                    }
                } catch (\Throwable) {
                }
            }

            // 4. Фотоальбомы (родной шаблон)
            if ($slug === 'albums' && \App\Services\ModuleManager::active('albums') && class_exists(AlbumRepository::class)) {
                try {
                    $photos = $container->get(AlbumRepository::class)->getLatestPhotos($limit);
                    if (!empty($photos)) {
                        $event->extraHtml .= $view->render('albums/home_widget', [
                            'photos' => $photos,
                            'title'  => $title,
                        ], null);
                    }
                } catch (\Throwable) {
                }
            }
        }
    });

    $container->set(\App\Modules\Blog\TagService::class, fn($c) => new \App\Modules\Blog\TagService(
    $c->get(\App\Core\Database::class)
));

    $container->set(BlogRepository::class, fn(Container $c) => new BlogRepository($c->get(Database::class)));
    $container->set(BlogController::class, fn($c) => new BlogController(
        $c->get(BlogRepository::class),
        $c->get(PageRepository::class),
        $c->get(View::class),
        $c->get(EventDispatcher::class),
        $c->get(Auth::class),
        $c->get(CommentService::class),
        $c->get(SchemaService::class)
    ));

    $container->set(AuthController::class, fn(Container $c) => new AuthController(
        $c->get(Auth::class),
        $c->get(Database::class),
        $c->get(View::class),
        $c->get(AuditService::class),
        $config
    ));

    $container->set(FeedController::class, fn(Container $c) => new FeedController(
        $c->get(Database::class),
        $config
    ));

    $container->set(CommentController::class, fn(Container $c) => new CommentController(
        $c->get(Auth::class),
        $c->get(CommentService::class)
    ));

    $container->set(SearchController::class, fn(Container $c) => new SearchController(
        $c->get(SearchService::class),
        $c->get(View::class)
    ));

    $container->set(SeoController::class, fn(Container $c) => new SeoController($c->get(Database::class)));

    $container->set(FeedbackController::class, fn(Container $c) => new FeedbackController(
        $c->get(Database::class),
        $c->get(View::class),
        $c->get(Auth::class),
        $c->get(EventDispatcher::class)
    ));
    // Контроллеры панели администратора
    $container->set(AdminPagesController::class, fn(Container $c) => new AdminPagesController(
        $c->get(Auth::class),
        $c->get(PageRepository::class),
        $c->get(View::class),
        $c->get(Database::class)
    ));

    $container->set(AdminBlogController::class, fn(Container $c) => new AdminBlogController(
        $c->get(Auth::class),
        $c->get(BlogRepository::class),
        $c->get(View::class),
        $c->get(Database::class),
        $c->get(AuditService::class)
    ));
    $container->set(AdminCommentController::class, fn(Container $c) => new AdminCommentController(
        $c->get(Auth::class),
        $c->get(Database::class),
        $c->get(View::class)
    ));
    $container->set(AdminMenuController::class, fn(Container $c) => new AdminMenuController(
        $c->get(Database::class),
        $c->get(View::class),
        $c->get(Auth::class),
        $c->get(MenuService::class)
    ));
    $container->set(AdminBlocksController::class, fn(Container $c) => new AdminBlocksController(
        $c->get(Database::class),
        $c->get(View::class),
        $c->get(Auth::class),
        $c->get(BlockService::class)
    ));
    $container->set(AdminFeedbackController::class, fn(Container $c) => new AdminFeedbackController(
        $c->get(Auth::class),
        $c->get(Database::class),
        $c->get(View::class)
    ));
    $container->set(AdminMediaController::class, fn(Container $c) => new AdminMediaController(
        $c->get(Auth::class),
        $c->get(Database::class),
        $c->get(View::class),
        $c->get(ImageOptimizer::class),
        ROOT_DIR
    ));
    $container->set(AdminUploadController::class, fn(Container $c) => new AdminUploadController(
        $c->get(Auth::class),
        $c->get(ImageOptimizer::class),
        ROOT_DIR
    ));
    $container->set(AdminRedirectController::class, fn(Container $c) => new AdminRedirectController(
        $c->get(Auth::class),
        $c->get(Database::class),
        $c->get(View::class)
    ));
    $container->set(AdminAnalyticsController::class, fn(Container $c) => new AdminAnalyticsController(
        $c->get(Auth::class),
        $c->get(Database::class),
        $c->get(View::class)
    ));
    $container->set(AdminUsersController::class, fn(Container $c) => new AdminUsersController(
        $c->get(Auth::class),
        $c->get(Database::class),
        $c->get(View::class),
        $c->get(TotpService::class),
        $c->get(AuditService::class),
        $config,
        $configPath . '/config/config.php'
    ));
    $container->set(AdminAuditController::class, fn(Container $c) => new AdminAuditController(
        $c->get(Auth::class),
        $c->get(Database::class),
        $c->get(View::class)
    ));
    $container->set(AdminBackupController::class, fn(Container $c) => new AdminBackupController(
        $c->get(Auth::class),
        $c->get(Database::class),
        $c->get(View::class),
        ROOT_DIR
    ));
    $container->set(AdminMigrationController::class, fn(Container $c) => new AdminMigrationController(
        $c->get(Migrator::class),
        $c->get(View::class),
        $c->get(Auth::class)
    ));
    $container->set(AdminSettingsController::class, fn(Container $c) => new AdminSettingsController(
        $c->get(Auth::class),
        $c->get(View::class),
        $c->get(Cache::class),
        $config,
        $configPath . '/config/config.php'
    ));
        $container->set(UpdateService::class, fn(Container $c) => new UpdateService(
        $c->get(Database::class),
        $c->get(Migrator::class),
        $c->get(Cache::class),
        ROOT_DIR
    ));
    $container->set(AdminUpdateController::class, fn(Container $c) => new AdminUpdateController(
        $c->get(Auth::class),
        $c->get(View::class),
        $c->get(UpdateService::class),
        $c->get(AuditService::class)
    ));
        $container->set(ModuleManager::class, fn(Container $c) => new ModuleManager(
        $c->get(Database::class),
        $c->get(Cache::class),
        ROOT_DIR
    ));
    $container->set(AdminModulesController::class, fn(Container $c) => new AdminModulesController(
        $c->get(Auth::class),
        $c->get(View::class),
        $c->get(ModuleManager::class),
        $c->get(AuditService::class),
        $c->get(UpdateService::class)
    ));

    // Автоматическая регистрация сервисов внешних скачанных модулей (src/Modules/*/services.php)
    foreach (glob(ROOT_DIR . '/src/Modules/*/services.php') ?: [] as $extServiceFile) {
        $modKey = strtolower(basename(dirname($extServiceFile)));
        if (ModuleManager::active($modKey, ROOT_DIR)) {
            (require $extServiceFile)($container, $config);
        }
    }

    // Регистрация маршрутов приложения
    $registerRoutes = require ROOT_DIR . '/config/routes.php';
    $registerRoutes($container->get(Router::class));
};
