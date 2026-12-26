<?php

declare(strict_types=1);

/**
 * Публичный контроллер универсальных клонируемых разделов
 * Файл: src/Modules/ContentTypes/ContentTypeController.php
 */

namespace App\Modules\ContentTypes;

use App\Core\Auth;
use App\Core\View;
use App\Services\CommentService;
use App\Services\SchemaService;

final class ContentTypeController
{
    public function __construct(
        private readonly ContentTypeRepository $repo,
        private readonly View $view,
        private readonly Auth $auth,
        private readonly CommentService $comments,
        private readonly SchemaService $schema
    ) {}

    private function detectCtypeSlug(): string
    {
        $path = trim((string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'), '/');
        return explode('/', $path)[0] ?? '';
    }

    public function list(): ?string
    {
        $ctype = $this->repo->findTypeBySlug($this->detectCtypeSlug());
        if (!$ctype) {
            return null;
        }

        $baseUrl = '/' . $ctype['slug'];
        $this->schema->setBreadcrumbs([
            ['name' => (string)$ctype['title'], 'url' => $baseUrl],
        ]);
        $this->schema->addWebPage((string)$ctype['title'], (string)$ctype['description'], 'CollectionPage', $baseUrl);

        return $this->view->render('ctypes/list', [
            'title'       => $ctype['title'],
            'description' => $ctype['description'],
            'ctype'       => $ctype,
            'categories'  => !empty($ctype['has_categories']) ? $this->repo->getCategories((int)$ctype['id']) : [],
            'currentCat'  => null,
            'items'       => $this->repo->getItems((int)$ctype['id']),
        ]);
    }

    public function category(string $catSlug): ?string
    {
        $ctype = $this->repo->findTypeBySlug($this->detectCtypeSlug());
        if (!$ctype || empty($ctype['has_categories'])) {
            return null;
        }

        $cat = $this->repo->findCategory((int)$ctype['id'], $catSlug);
        if (!$cat) {
            return null;
        }

        $baseUrl = '/' . $ctype['slug'];
        $catUrl = $baseUrl . '/cat/' . $cat['slug'];
        $this->schema->setBreadcrumbs([
            ['name' => (string)$ctype['title'], 'url' => $baseUrl],
            ['name' => (string)$cat['title'], 'url' => $catUrl],
        ]);
        $this->schema->addWebPage((string)$cat['title'], (string)($cat['description'] ?? ''), 'CollectionPage', $catUrl);

        return $this->view->render('ctypes/list', [
            'title'       => $cat['title'],
            'description' => $cat['description'] ?? '',
            'ctype'       => $ctype,
            'categories'  => $this->repo->getCategories((int)$ctype['id']),
            'currentCat'  => $cat,
            'items'       => $this->repo->getItems((int)$ctype['id'], (int)$cat['id']),
        ]);
    }

    public function show(string $itemSlug): ?string
    {
        $ctype = $this->repo->findTypeBySlug($this->detectCtypeSlug());
        if (!$ctype) {
            return null;
        }

        $entry = $this->repo->findItem((int)$ctype['id'], $itemSlug);
        if (!$entry) {
            return null;
        }

        $this->repo->incrementViews((int)$entry['id']);
        $hasComments = !empty($ctype['has_comments']);
        $commentsTree = $hasComments ? $this->comments->getApprovedTree('ctype', (int)$entry['id']) : [];

        $baseUrl = '/' . $ctype['slug'];
        $breadcrumbs = [['name' => (string)$ctype['title'], 'url' => $baseUrl]];
        if (!empty($entry['category_slug']) && !empty($ctype['has_categories'])) {
            $breadcrumbs[] = ['name' => (string)$entry['category_title'], 'url' => $baseUrl . '/cat/' . $entry['category_slug']];
        }
        $itemUrl = $baseUrl . '/' . $entry['slug'];
        $breadcrumbs[] = ['name' => (string)$entry['title'], 'url' => $itemUrl];

        $this->schema->setBreadcrumbs($breadcrumbs);
        $this->schema->addWebPage((string)$entry['title'], (string)($entry['excerpt'] ?? ''), 'Article', $itemUrl);

        $commentFlash = $_SESSION['comment_flash'] ?? null;
        unset($_SESSION['comment_flash']);

        return $this->view->render('ctypes/item', [
            'title'        => $entry['title'],
            'description'  => $entry['excerpt'] ?? '',
            'ctype'        => $ctype,
            'entry'        => $entry,
            'breadcrumbs'  => $breadcrumbs,
            'hasComments'  => $hasComments,
            'commentsTree' => $commentsTree,
            'commentFlash' => $commentFlash,
            'csrf'         => $this->auth->csrfToken(),
        ]);
    }
}
