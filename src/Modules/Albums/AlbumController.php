<?php

declare(strict_types=1);

/**
 * Публичный контроллер фотоальбомов и страниц фотографий
 * Файл: src/Modules/Albums/AlbumController.php
 */

namespace App\Modules\Albums;

use App\Core\Auth;
use App\Core\View;
use App\Services\CommentService;
use App\Services\SchemaService;

final class AlbumController
{
    public function __construct(
        private readonly AlbumRepository $repo,
        private readonly View $view,
        private readonly Auth $auth,
        private readonly CommentService $comments,
        private readonly SchemaService $schema
    ) {}

    public function index(): string
    {
        $this->schema->setBreadcrumbs([
            ['name' => 'Фотоальбомы', 'url' => '/albums'],
        ]);
        $this->schema->addWebPage('Фотоальбомы', 'Галерея фотоальбомов и изображений', 'CollectionPage', '/albums');

        return $this->view->render('albums/list', [
            'title'        => 'Фотоальбомы',
            'description'  => 'Галерея фотоальбомов и изображений',
            'albums'       => $this->repo->getActiveAlbums(),
            'latestPhotos' => $this->repo->getLatestPhotos(8),
        ]);
    }

    public function album(string $slug): ?string
    {
        $album = $this->repo->findAlbumBySlug($slug);
        if (!$album) {
            return null;
        }

        $albumUrl = '/albums/' . $album['slug'];
        $this->schema->setBreadcrumbs([
            ['name' => 'Фотоальбомы', 'url' => '/albums'],
            ['name' => (string)$album['title'], 'url' => $albumUrl],
        ]);
        $this->schema->addWebPage((string)$album['title'], (string)($album['description'] ?? ''), 'ImageGallery', $albumUrl);

        return $this->view->render('albums/album', [
            'title'       => $album['title'],
            'description' => $album['description'] ?? '',
            'album'       => $album,
            'photos'      => $this->repo->getAlbumPhotos((int)$album['id']),
        ]);
    }

    public function photo(string $param): ?string
    {
        $photo = $this->repo->findPhotoByParam($param);
        if (!$photo) {
            return null;
        }

        $this->repo->incrementPhotoViews((int)$photo['id']);
        $commentsTree = $this->comments->getApprovedTree('photo', (int)$photo['id']);

        $albumUrl = '/albums/' . $photo['album_slug'];
        $photoUrl = '/photos/' . (int)$photo['id'] . '-' . $photo['slug'];

        $breadcrumbs = [
            ['name' => 'Фотоальбомы', 'url' => '/albums'],
            ['name' => (string)$photo['album_title'], 'url' => $albumUrl],
            ['name' => (string)$photo['title'], 'url' => $photoUrl],
        ];
        $this->schema->setBreadcrumbs($breadcrumbs);
        $this->schema->addWebPage((string)$photo['title'], strip_tags((string)($photo['description'] ?? '')), 'ItemPage', $photoUrl);

        $commentFlash = $_SESSION['comment_flash'] ?? null;
        unset($_SESSION['comment_flash']);

        return $this->view->render('albums/photo', [
            'title'        => $photo['title'],
            'description'  => strip_tags((string)($photo['description'] ?? '')),
            'photo'        => $photo,
            'adjacent'     => $this->repo->getAdjacentPhotos((int)$photo['album_id'], (int)$photo['id']),
            'breadcrumbs'  => $breadcrumbs,
            'commentsTree' => $commentsTree,
            'commentFlash' => $commentFlash,
            'csrf'         => $this->auth->csrfToken(),
        ]);
    }
}
