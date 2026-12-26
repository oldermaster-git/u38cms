<?php

declare(strict_types=1);

/**
 * Контроллер публичной страницы поиска по сайту
 * Файл: src/Modules/Search/SearchController.php
 */

namespace App\Modules\Search;

use App\Core\View;

final class SearchController
{
    public function __construct(
        private readonly SearchService $searchService,
        private readonly View $view
    ) {}

    public function index(): string
    {
        $query = trim((string)($_GET['q'] ?? ''));
        $results = $query !== '' ? $this->searchService->search($query) : [];

        return $this->view->render('search/list', [
            'title'       => $query !== '' ? 'Поиск: ' . $query : 'Поиск по сайту',
            'description' => 'Поиск по страницам и статьям сайта',
            'query'       => $query,
            'results'     => $results,
        ]);
    }
}
