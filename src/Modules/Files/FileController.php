<?php

declare(strict_types=1);

namespace App\Modules\Files;

use App\Core\Auth;
use App\Core\View;
use App\Services\CommentService;
use App\Services\SchemaService;

final class FileController
{
    public function __construct(
        private readonly FileRepository $repo,
        private readonly View $view,
        private readonly Auth $auth,
        private readonly CommentService $comments,
        private readonly SchemaService $schema,
        private readonly string $rootDir
    ) {}

    public function index(): string
    {
        $years = $this->repo->getAvailableYears();
        $reqYear = isset($_GET['year']) ? (int)$_GET['year'] : 0;
        $curYear = !empty($years) ? (in_array($reqYear, $years, true) ? $reqYear : $years[0]) : null;

        $title = $curYear !== null ? 'Документы и файлы за ' . $curYear . ' год' : 'Каталог файлов';
        $desc  = 'Архивы, документы и файлы для скачивания';

        $this->schema->setBreadcrumbs([['name' => 'Файлы', 'url' => '/files']]);
        $this->schema->addWebPage($title, $desc, 'CollectionPage', '/files');

        return $this->view->render('files/catalog', [
            'title'       => $title,
            'description' => $desc,
            'categories'  => $this->repo->getActiveCategories(),
            'currentCat'  => null,
            'years'       => $years,
            'currentYear' => $curYear,
            'files'       => $this->repo->getFiles(null, 500, $curYear),
        ]);
    }

    public function category(string $category): ?string
    {
        $cat = $this->repo->findCategoryBySlug($category);
        if (!$cat) {
            return null;
        }

        $catUrl = '/files/' . $cat['slug'];
        $this->schema->setBreadcrumbs([
            ['name' => 'Файлы', 'url' => '/files'],
            ['name' => (string)$cat['title'], 'url' => $catUrl],
        ]);
        $this->schema->addWebPage((string)$cat['title'], (string)($cat['description'] ?? ''), 'CollectionPage', $catUrl);

        return $this->view->render('files/catalog', [
            'title'       => $cat['title'],
            'description' => $cat['description'] ?? '',
            'categories'  => $this->repo->getActiveCategories(),
            'currentCat'  => $cat,
            'years'       => [],
            'currentYear' => null,
            'files'       => $this->repo->getFiles((int)$cat['id'], 500),
        ]);
    }

    public function show(string $param): ?string
    {
        $file = $this->repo->findItemByParam($param);
        if (!$file) {
            return null;
        }

        $commentsTree = $this->comments->getApprovedTree('file', (int)$file['id']);
        $catUrl = '/files/' . ($file['category_slug'] ?? 'documents');
        $itemUrl = '/files/item/' . (int)$file['id'] . '-' . $file['slug'];

        $breadcrumbs = [
            ['name' => 'Файлы', 'url' => '/files'],
            ['name' => (string)($file['category_title'] ?? 'Документы'), 'url' => $catUrl],
            ['name' => (string)$file['title'], 'url' => $itemUrl],
        ];
        $this->schema->setBreadcrumbs($breadcrumbs);
        $this->schema->addWebPage((string)$file['title'], (string)($file['excerpt'] ?? ''), 'ItemPage', $itemUrl);

        $commentFlash = $_SESSION['comment_flash'] ?? null;
        unset($_SESSION['comment_flash']);

        return $this->view->render('files/item', [
            'title'        => $file['title'],
            'description'  => $file['excerpt'] ?? '',
            'item'         => $file,
            'breadcrumbs'  => $breadcrumbs,
            'commentsTree' => $commentsTree,
            'commentFlash' => $commentFlash,
            'csrf'         => $this->auth->csrfToken(),
        ]);
    }

    public function download(string $id): ?string
    {
        $file = $this->repo->findById((int)$id);
        if (!$file) {
            return null;
        }

        $this->repo->incrementDownloads((int)$file['id']);

        if (!empty($file['external_url'])) {
            header('Location: ' . $file['external_url'], true, 302);
            exit;
        }

        $relPath = (string)($file['file_path'] ?? '');
        $fullPath = $this->rootDir . $relPath;
        if ($relPath === '' || !is_file($fullPath)) {
            http_response_code(404);
            exit('Файл не найден на сервере');
        }

        $downloadName = !empty($file['file_name']) ? (string)$file['file_name'] : basename($fullPath);
        $mime = mime_content_type($fullPath) ?: 'application/octet-stream';

        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . str_replace('"', '', $downloadName) . '"');
        header('Content-Length: ' . filesize($fullPath));
        readfile($fullPath);
        exit;
    }

    public function showByCategory(string $category, string $param): ?string
    {
        return $this->show($param);
    }
}
