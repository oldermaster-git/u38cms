<?php

declare(strict_types=1);

namespace App\Modules\SiteImport;

interface ImportDriverInterface
{
    /**
     * @param array<string, mixed> $config
     */
    public function configure(array $config): void;

    /**
     * Предварительное сканирование источника (без записи в БД)
     * @return array{summary: string, items: list<array{source: string, title: string, target_slug: string}>, assets_count: int, warnings: list<string>}
     */
    public function scan(): array;

    /**
     * Выполнение переноса данных и файлов
     */
    public function import(): ImportResult;
}
