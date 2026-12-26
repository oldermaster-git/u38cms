<?php

declare(strict_types=1);

/**
 * Публичный контроллер справочника (каталог 2 уровней и просмотр статей)
 * Файл: src/Modules/Reference/ReferenceController.php
 */

namespace App\Modules\Reference;

use App\Core\Auth;
use App\Core\View;
use App\Services\CommentService;
use App\Services\SchemaService;

final class ReferenceController
{
    public function __construct(
        private readonly ReferenceRepository $repo,
        private readonly View $view,
        private readonly Auth $auth,
        private readonly CommentService $comments,
        private readonly SchemaService $schema
    ) {}

    public function index(): string
    {
        $this->schema->setBreadcrumbs([
            ['name' => 'Справочник', 'url' => '/reference'],
        ]);
        $this->schema->addWebPage('Справочник', 'Каталог разделов и справочных материалов', 'CollectionPage', '/reference');

        return $this->view->render('reference/catalog', [
            'title'       => 'Справочник',
            'description' => 'Каталог разделов и справочных материалов',
            'tree'        => $this->repo->getCategoryTree(),
            'currentCat'  => null,
            'articles'    => $this->repo->getLatestArticles(15),
        ]);
    }

    public function category(string $parent, ?string $child = null): ?string
    {
        // Если пришёл запрос вида /reference/article-slug.html
        if ($child === null && str_ends_with($parent, '.html')) {
            return $this->show(substr($parent, 0, -5));
        }

        // Если пришёл запрос вида /reference/category/article-slug.html
        if ($child !== null && str_ends_with($child, '.html')) {
            return $this->show(substr($child, 0, -5));
        }

        $cat = $this->repo->findCategoryByPath($parent, $child);
        if (!$cat) {
            // Если категория не найдена и это 1-й уровень (/reference/slug) — пробуем открыть статью
            if ($child === null) {
                return $this->show($parent);
            }
            return null;
        }

        $breadcrumbs = [['name' => 'Справочник', 'url' => '/reference']];
        if (!empty($cat['parent'])) {
            $breadcrumbs[] = ['name' => $cat['parent']['title'], 'url' => '/reference/' . $cat['parent']['slug']];
            $catUrl = '/reference/' . $cat['parent']['slug'] . '/' . $cat['slug'];
        } else {
            $catUrl = '/reference/' . $cat['slug'];
        }
        $breadcrumbs[] = ['name' => $cat['title'], 'url' => $catUrl];

        $this->schema->setBreadcrumbs($breadcrumbs);
        $this->schema->addWebPage((string)$cat['title'], (string)($cat['description'] ?? ''), 'CollectionPage', $catUrl);

        $catIds = [(int)$cat['id']];
        foreach ($cat['children'] ?? [] as $sub) {
            $catIds[] = (int)$sub['id'];
        }

        return $this->view->render('reference/catalog', [
            'title'       => $cat['title'],
            'description' => $cat['description'] ?? '',
            'tree'        => $this->repo->getCategoryTree(),
            'currentCat'  => $cat,
            'articles'    => $this->repo->getArticlesByCategoryIds($catIds),
        ]);
    }

    public function show(string $slug): ?string
    {
        if (str_ends_with($slug, '.html')) {
            $slug = substr($slug, 0, -5);
        }

        $article = $this->repo->findArticleBySlug($slug);
        if (!$article) {
            return null;
        }

        $this->repo->incrementViews((int)$article['id']);
        $commentsTree = $this->comments->getApprovedTree('reference', (int)$article['id']);

        $breadcrumbs = [['name' => 'Справочник', 'url' => '/reference']];
        if (!empty($article['parent_slug'])) {
            $breadcrumbs[] = ['name' => $article['parent_title'], 'url' => '/reference/' . $article['parent_slug']];
            $catUrl = '/reference/' . $article['parent_slug'] . '/' . $article['category_slug'];
        } else {
            $catUrl = '/reference/' . $article['category_slug'];
        }
        $breadcrumbs[] = ['name' => $article['category_title'], 'url' => $catUrl];

        $artUrl = '/reference/' . $article['slug'] . '.html';
        $breadcrumbs[] = ['name' => $article['title'], 'url' => $artUrl];

        $this->schema->setBreadcrumbs($breadcrumbs);
        $this->schema->addWebPage((string)$article['title'], (string)$article['description'], 'Article', $artUrl);

        $commentFlash = $_SESSION['comment_flash'] ?? null;
        unset($_SESSION['comment_flash']);

        return $this->view->render('reference/show', [
            'title'        => $article['title'],
            'description'  => $article['description'],
            'article'      => $article,
            'breadcrumbs'  => $breadcrumbs,
            'commentsTree' => $commentsTree,
            'commentFlash' => $commentFlash,
            'csrf'         => $this->auth->csrfToken(),
        ]);
    }
}
