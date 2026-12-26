<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Container;
use App\Core\Database;
use App\Core\View;
use App\Modules\SiteImport\SiteImportController;
use App\Services\ImageOptimizer;

return static function (Container $container): void {
    $container->set(SiteImportController::class, static fn(Container $c) => new SiteImportController(
        $c->get(Database::class),
        $c->get(Auth::class),
        $c->get(View::class),
        $c->get(ImageOptimizer::class),
        $c->get(Cache::class),
        ROOT_DIR
    ));
};
