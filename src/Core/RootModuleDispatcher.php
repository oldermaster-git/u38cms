<?php
declare(strict_types=1);

namespace App\Core;

use App\Modules\Blog\BlogController;
use App\Modules\Pages\PageController;
use App\Modules\Reference\ReferenceController;

final class RootModuleDispatcher
{
    public function __construct(
        private readonly PageController $pages,
        private readonly BlogController $blog,
        private readonly ReferenceController $reference,
        private readonly string $rootDir
    ) {}

    public function singleSegment(string $slug): ?string
    {
        $pageHtml = $this->pages->show($slug);
        if ($pageHtml !== null) {
            return $pageHtml;
        }

        $rootModule = $this->getRootModule();
        if ($rootModule === 'blog') {
            return $this->blog->show('*', $slug);
        }
        if ($rootModule === 'reference') {
            return $this->reference->show($slug);
        }

        return null;
    }

    public function twoSegments(string $first, string $second): ?string
    {
        $rootModule = $this->getRootModule();
        if ($rootModule === 'blog') {
            return $this->blog->show($first, $second);
        }
        if ($rootModule === 'reference') {
            return $this->reference->category($first, $second);
        }

        return null;
    }

    private function getRootModule(): string
    {
        $fFile = $this->rootDir . '/config/features.php';
        if (is_file($fFile)) {
            $cf = require $fFile;
            if (is_array($cf)) {
                return (string)($cf['root_module'] ?? 'none');
            }
        }
        return 'none';
    }
}
