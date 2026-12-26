<?php

declare(strict_types=1);

namespace App\Modules\SiteImport;

final class ImportResult
{
    /**
     * @param list<string> $logs
     * @param list<string> $errors
     */
    public function __construct(
        public readonly int $pagesImported = 0,
        public readonly int $postsImported = 0,
        public readonly int $assetsCopied = 0,
        public readonly int $redirectsCreated = 0,
        public readonly array $logs = [],
        public readonly array $errors = [],
    ) {}
}
