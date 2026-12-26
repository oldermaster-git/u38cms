<?php

declare(strict_types=1);

use App\Core\Router;
use App\Modules\SiteImport\SiteImportController;

return static function (Router $router): void {
    $router->get('/admin/site-import', array(SiteImportController::class, 'index'));
    $router->post('/admin/site-import/scan', array(SiteImportController::class, 'scan'));
    $router->post('/admin/site-import/run', array(SiteImportController::class, 'run'));
};
