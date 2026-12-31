<?php

declare(strict_types=1);

/**
 * Карта маршрутов публичной части и панели администратора u38 CMS
 * Файл: config/routes.php
 */

use App\Core\Router;
use App\Modules\Admin\AdminAlbumsController;
use App\Modules\Admin\AdminAnalyticsController;
use App\Modules\Admin\AdminAuditController;
use App\Modules\Admin\AdminBackupController;
use App\Modules\Admin\AdminBlocksController;
use App\Modules\Admin\AdminBlogController;
use App\Modules\Admin\AdminCommentController;
use App\Modules\Admin\AdminFeatureSettingsController;
use App\Core\RootModuleDispatcher;
use App\Modules\Admin\AdminContentTypesController;
use App\Modules\Admin\AdminFeedbackController;
use App\Modules\Admin\AdminFilesController;
use App\Modules\Admin\AdminMediaController;
use App\Modules\Admin\AdminMenuController;
use App\Modules\Admin\AdminMigrationController;
use App\Modules\Admin\AdminModulesController;
use App\Modules\Admin\AdminPagesController;
use App\Modules\Admin\AdminRedirectController;
use App\Modules\Admin\AdminReferenceController;
use App\Modules\Admin\AdminSettingsController;
use App\Modules\Admin\AdminUpdateController;
use App\Modules\Admin\AdminUploadController;
use App\Modules\Admin\AdminUsersController;
use App\Modules\Albums\AlbumController;
use App\Modules\Auth\AuthController;
use App\Modules\Blog\BlogController;
use App\Modules\Blog\FeedController;
use App\Modules\Comments\CommentController;
use App\Modules\ContentTypes\ContentTypeController;
use App\Modules\Feedback\FeedbackController;
use App\Modules\Files\FileController;
use App\Modules\Pages\PageController;
use App\Modules\Reference\ReferenceController;
use App\Modules\Search\SearchController;
use App\Modules\Seo\SeoController;
use App\Services\ModuleManager;

return static function (Router $router): void {
    // Технические маршруты SEO
    $router->get('/robots.txt', [SeoController::class, 'robots']);
    $router->get('/sitemap.xml', [SeoController::class, 'sitemap']);

    // Пользовательские маршруты (имеют высший приоритет и не затираются при обновлении)
    if (is_file(dirname(__DIR__) . '/config/custom_routes.php')) {
        (require dirname(__DIR__) . '/config/custom_routes.php')($router);
    }

    // Вход, 2FA, выход и публичная регистрация
    $router->get('/admin/login', [AuthController::class, 'loginForm']);
    $router->post('/admin/login', [AuthController::class, 'login']);
    $router->get('/admin/login/cancel-2fa', [AuthController::class, 'cancel2fa']);
    $router->get('/admin/logout', [AuthController::class, 'logout']);

    $router->get('/login', [AuthController::class, 'loginForm']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->get('/logout', [AuthController::class, 'logout']);
    $router->get('/register', [AuthController::class, 'registerForm']);
    $router->post('/register', [AuthController::class, 'register']);

    // Админка: страницы и устав (ядро)
    $router->get('/admin', [AdminPagesController::class, 'dashboard']);
    $router->post('/admin/home-widgets', [AdminPagesController::class, 'saveHomeWidgets']);
    $router->get('/admin/pages', [AdminPagesController::class, 'index']);
    $router->get('/admin/pages/create', [AdminPagesController::class, 'createForm']);
    $router->post('/admin/pages/create', [AdminPagesController::class, 'store']);
    $router->get('/admin/pages/edit/{id}', [AdminPagesController::class, 'editForm']);
    $router->post('/admin/pages/edit/{id}', [AdminPagesController::class, 'update']);
    $router->post('/admin/pages/delete/{id}', [AdminPagesController::class, 'delete']);
    $router->get('/admin/manual', [AdminPagesController::class, 'manual']);

    // Админка: управление модулями (ядро)
    $router->get('/admin/modules', [AdminModulesController::class, 'index']);
    $router->post('/admin/modules/toggle', [AdminModulesController::class, 'toggle']);
    $router->post('/admin/modules/install', [AdminModulesController::class, 'install']);
    $router->post('/admin/modules/delete', [AdminModulesController::class, 'delete']);

    // Админка: меню, блоки и медиаменеджер (ядро)
    $router->get('/admin/menu', [AdminMenuController::class, 'index']);
    $router->get('/admin/menu/form', [AdminMenuController::class, 'form']);
    $router->post('/admin/menu/save', [AdminMenuController::class, 'save']);
    $router->post('/admin/menu/delete', [AdminMenuController::class, 'delete']);

    $router->get('/admin/blocks', [AdminBlocksController::class, 'index']);
    $router->get('/admin/blocks/form', [AdminBlocksController::class, 'form']);
    $router->post('/admin/blocks/save', [AdminBlocksController::class, 'save']);
    $router->post('/admin/blocks/delete', [AdminBlocksController::class, 'delete']);
    $router->post('/admin/blocks/presets', [AdminBlocksController::class, 'savePresets']);

    $router->get('/admin/media', [AdminMediaController::class, 'index']);
        $router->get('/admin/media/json', [AdminMediaController::class, 'listJson']);
    $router->post('/admin/media/optimize', [AdminMediaController::class, 'optimize']);
    $router->post('/admin/media/delete', [AdminMediaController::class, 'delete']);
    $router->post('/admin/upload/image', [AdminUploadController::class, 'image']);

    // Админка: редиректы, аналитика, пользователи, аудит, миграции, бэкапы, настройки, обновления (ядро)
    $router->get('/admin/redirects', [AdminRedirectController::class, 'index']);
    $router->post('/admin/redirects/store', [AdminRedirectController::class, 'store']);
    $router->post('/admin/redirects/toggle', [AdminRedirectController::class, 'toggle']);
    $router->post('/admin/redirects/delete', [AdminRedirectController::class, 'delete']);

    $router->get('/admin/analytics', [AdminAnalyticsController::class, 'index']);
    $router->post('/admin/analytics/clear', [AdminAnalyticsController::class, 'clear']);

    $router->get('/admin/users', [AdminUsersController::class, 'index']);
    $router->post('/admin/users/store', [AdminUsersController::class, 'store']);
    $router->post('/admin/users/role', [AdminUsersController::class, 'updateRole']);
    $router->post('/admin/users/toggle', [AdminUsersController::class, 'toggleActive']);
    $router->post('/admin/users/enable-2fa', [AdminUsersController::class, 'enable2fa']);
    $router->post('/admin/users/disable-2fa', [AdminUsersController::class, 'disable2fa']);
    $router->post('/admin/users/toggle-registration', [AdminUsersController::class, 'toggleRegistration']);
    $router->post('/admin/users/delete', [AdminUsersController::class, 'delete']);

    $router->get('/admin/audit', [AdminAuditController::class, 'index']);
    $router->post('/admin/audit/clear', [AdminAuditController::class, 'clear']);

    $router->get('/admin/migrations', [AdminMigrationController::class, 'index']);
    $router->post('/admin/migrations/create', [AdminMigrationController::class, 'create']);
    $router->post('/admin/migrations/cleanup', [AdminMigrationController::class, 'cleanup']);
    $router->post('/admin/migrations/up', [AdminMigrationController::class, 'up']);
    $router->post('/admin/migrations/down', [AdminMigrationController::class, 'down']);

    $router->get('/admin/backups', [AdminBackupController::class, 'index']);
    $router->post('/admin/backups/create', [AdminBackupController::class, 'create']);
    $router->get('/admin/backups/download', [AdminBackupController::class, 'download']);
    $router->post('/admin/backups/restore', [AdminBackupController::class, 'restore']);
    $router->post('/admin/backups/delete', [AdminBackupController::class, 'delete']);

    $router->get('/admin/themes', [\App\Modules\Admin\AdminThemesController::class, 'index']);
    $router->post('/admin/themes/create', [\App\Modules\Admin\AdminThemesController::class, 'create']);
    $router->post('/admin/themes/activate', [\App\Modules\Admin\AdminThemesController::class, 'activate']);
    $router->post('/admin/themes/override', [\App\Modules\Admin\AdminThemesController::class, 'override']);
    $router->post('/admin/themes/save', [\App\Modules\Admin\AdminThemesController::class, 'save']);

    $router->get('/admin/settings', [AdminSettingsController::class, 'index']);
    $router->post('/admin/settings', [AdminSettingsController::class, 'save']);
    $router->post('/admin/settings/test-notify', [AdminSettingsController::class, 'testNotify']);
    $router->get('/admin/cache/clear', [AdminSettingsController::class, 'clearCache']);

    $router->get('/admin/update', [AdminUpdateController::class, 'index']);
    $router->post('/admin/update/install', [AdminUpdateController::class, 'install']);
    $router->post('/admin/update/dismiss-template-notice', [AdminUpdateController::class, 'dismissTemplateNotice']);
    $router->post('/admin/update/build-release', [AdminUpdateController::class, 'buildRelease']);
    $router->post('/admin/update/build-aps', [AdminUpdateController::class, 'buildAps']);
    $router->post('/admin/update/run-build', [AdminUpdateController::class, 'runBuild']);

    // =========================================================================
    // ПОДКЛЮЧАЕМЫЕ МОДУЛИ (работают только если включены в Система -> Модули)
    // =========================================================================

    if (ModuleManager::active('blog')) {
        $router->get('/feed.xml', [FeedController::class, 'rss']);
        $router->get('/admin/blog', [AdminBlogController::class, 'posts']);
        $router->get('/admin/blog/create', [AdminBlogController::class, 'createPostForm']);
        $router->post('/admin/blog/create', [AdminBlogController::class, 'storePost']);
        $router->get('/admin/blog/edit/{id}', [AdminBlogController::class, 'editPostForm']);
        $router->post('/admin/blog/edit/{id}', [AdminBlogController::class, 'updatePost']);
        $router->post('/admin/blog/delete/{id}', [AdminBlogController::class, 'deletePost']);
        $router->get('/admin/blog/categories', [AdminBlogController::class, 'categories']);
        $router->get('/admin/blog/categories/edit/{id}', [AdminBlogController::class, 'editCategoryForm']);
        $router->post('/admin/blog/categories/save', [AdminBlogController::class, 'saveCategory']);
        $router->post('/admin/blog/categories/delete/{id}', [AdminBlogController::class, 'deleteCategory']);

        $router->get('/blog', [BlogController::class, 'index']);
        $router->get('/blog/{category}', [BlogController::class, 'category']);
        $router->get('/blog/{category}/{slug}', [BlogController::class, 'show']);
    }

    if (ModuleManager::active('comments')) {
        $router->get('/admin/comments', [AdminCommentController::class, 'index']);
        $router->get('/admin/comments/settings', [AdminFeatureSettingsController::class, 'index']);
        $router->post('/admin/comments/settings', [AdminFeatureSettingsController::class, 'save']);
        $router->post('/admin/comments/status', [AdminCommentController::class, 'status']);
        $router->post('/admin/comments/delete', [AdminCommentController::class, 'delete']);
        $router->post('/admin/comments/bulk-delete', [AdminCommentController::class, 'bulkDelete']);
        $router->post('/admin/comments/ban-ip', [AdminCommentController::class, 'banIp']);

        $router->post('/comments/add', [CommentController::class, 'store']);
    }

    if (ModuleManager::active('feedback')) {
        $router->get('/admin/feedback', [AdminFeedbackController::class, 'index']);
        $router->post('/admin/feedback/read', [AdminFeedbackController::class, 'markRead']);
        $router->post('/admin/feedback/delete', [AdminFeedbackController::class, 'delete']);
        $router->get('/feedback', [FeedbackController::class, 'form']);
        $router->post('/feedback', [FeedbackController::class, 'send']);
    }

    if (ModuleManager::active('reference')) {
        $router->get('/admin/reference', [AdminReferenceController::class, 'index']);
        $router->get('/admin/reference/form', [AdminReferenceController::class, 'form']);
        $router->post('/admin/reference/save', [AdminReferenceController::class, 'save']);
        $router->post('/admin/reference/delete', [AdminReferenceController::class, 'delete']);
        $router->get('/admin/reference/categories', [AdminReferenceController::class, 'categories']);
        $router->post('/admin/reference/categories/save', [AdminReferenceController::class, 'saveCategory']);
        $router->post('/admin/reference/categories/delete', [AdminReferenceController::class, 'deleteCategory']);

        $router->get('/reference', [ReferenceController::class, 'index']);
        $router->get('/reference/{parent}', [ReferenceController::class, 'category']);
        $router->get('/reference/{parent}/{child}', [ReferenceController::class, 'category']);
    }

    if (ModuleManager::active('albums')) {
        $router->get('/admin/albums', [AdminAlbumsController::class, 'index']);
        $router->get('/admin/albums/form', [AdminAlbumsController::class, 'form']);
        $router->post('/admin/albums/save', [AdminAlbumsController::class, 'save']);
        $router->post('/admin/albums/delete', [AdminAlbumsController::class, 'delete']);
        $router->get('/admin/albums/photos', [AdminAlbumsController::class, 'photos']);
        $router->post('/admin/albums/photos/upload', [AdminAlbumsController::class, 'uploadPhotos']);
        $router->post('/admin/albums/photos/save', [AdminAlbumsController::class, 'savePhoto']);
        $router->post('/admin/albums/photos/delete', [AdminAlbumsController::class, 'deletePhoto']);

        $router->get('/albums', [AlbumController::class, 'index']);
        $router->get('/albums/{slug}', [AlbumController::class, 'album']);
        $router->get('/photos/{param}', [AlbumController::class, 'photo']);
    }

    if (ModuleManager::active('files')) {
        $router->get('/admin/files', [AdminFilesController::class, 'index']);
        $router->get('/admin/files/form', [AdminFilesController::class, 'form']);
        $router->post('/admin/files/save', [AdminFilesController::class, 'save']);
        $router->post('/admin/files/delete', [AdminFilesController::class, 'delete']);
        $router->get('/admin/files/categories', [AdminFilesController::class, 'categories']);
        $router->post('/admin/files/categories/save', [AdminFilesController::class, 'saveCategory']);
        $router->post('/admin/files/categories/delete', [AdminFilesController::class, 'deleteCategory']);

        $router->get('/files', [FileController::class, 'index']);
        $router->get('/files/download/{id}', [FileController::class, 'download']);
        $router->get('/files/item/{param}', [FileController::class, 'show']);
        $router->get('/files/{category}', [FileController::class, 'category']);
        $router->get('/files/{category}/{param}', [FileController::class, 'showByCategory']);
    }

    if (ModuleManager::active('search')) {
        $router->get('/search', [SearchController::class, 'index']);
    }

    if (ModuleManager::active('ctypes')) {
        $router->get('/admin/ctypes', [AdminContentTypesController::class, 'index']);
        $router->post('/admin/ctypes/save', [AdminContentTypesController::class, 'saveType']);
        $router->post('/admin/ctypes/delete', [AdminContentTypesController::class, 'deleteType']);
        $router->get('/admin/ctypes/items', [AdminContentTypesController::class, 'items']);
        $router->get('/admin/ctypes/item-form', [AdminContentTypesController::class, 'itemForm']);
        $router->post('/admin/ctypes/item-save', [AdminContentTypesController::class, 'saveItem']);
        $router->post('/admin/ctypes/item-delete', [AdminContentTypesController::class, 'deleteItem']);
        $router->get('/admin/ctypes/categories', [AdminContentTypesController::class, 'categories']);
        $router->post('/admin/ctypes/categories/save', [AdminContentTypesController::class, 'saveCategory']);
        $router->post('/admin/ctypes/categories/delete', [AdminContentTypesController::class, 'deleteCategory']);

        try {
            $cfg = require dirname(__DIR__) . '/config/config.php';
            $dbCfg = $cfg['db'] ?? [];
            $pdo = new \PDO(
                sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $dbCfg['host'] ?? 'localhost', (int)($dbCfg['port'] ?? 3306), $dbCfg['name'] ?? '', $dbCfg['charset'] ?? 'utf8mb4'),
                (string)($dbCfg['user'] ?? ''),
                (string)($dbCfg['pass'] ?? ''),
                [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]
            );
            $prefix = (string)($dbCfg['prefix'] ?? 'u38_');
            $stmt = $pdo->query("SELECT `slug` FROM `{$prefix}ctypes` WHERE `is_active` = 1");
            foreach ($stmt ? $stmt->fetchAll(\PDO::FETCH_COLUMN) : [] as $rawSlug) {
                $ctSlug = preg_replace('/[^a-z0-9_-]/i', '', (string)$rawSlug);
                if ($ctSlug !== '') {
                    $router->get('/' . $ctSlug, [ContentTypeController::class, 'list']);
                    $router->get('/' . $ctSlug . '/cat/{catSlug}', [ContentTypeController::class, 'category']);
                    $router->get('/' . $ctSlug . '/{itemSlug}', [ContentTypeController::class, 'show']);
                }
            }
        } catch (\Throwable) {
        }
    }

    // Автоподключение маршрутов внешних скачанных модулей (src/Modules/*/routes.php)
    foreach (glob(dirname(__DIR__) . '/src/Modules/*/routes.php') ?: [] as $extRouteFile) {
        $modKey = strtolower(basename(dirname($extRouteFile)));
        if (ModuleManager::active($modKey)) {
            (require $extRouteFile)($router);
        }
    }

    // Публичные страницы и главная (/{slug} строго в самом конце!)
    $router->get('/license', [PageController::class, 'license']);
    $router->get('/', [PageController::class, 'home']);
    $featuresCfg = is_file(dirname(__DIR__) . '/config/features.php') ? require dirname(__DIR__) . '/config/features.php' : [];
    if (is_array($featuresCfg) && ($featuresCfg['root_module'] ?? 'none') !== 'none') {
        $router->get('/{first}/{second}', [RootModuleDispatcher::class, 'twoSegments']);
        $router->get('/{slug}', [RootModuleDispatcher::class, 'singleSegment']);
    } else {
        $router->get('/{slug}', [PageController::class, 'show']);
    }
};

