<?php

declare(strict_types=1);

/**
 * Репозиторий фотоальбомов и фотографий
 * Файл: src/Modules/Albums/AlbumRepository.php
 */

namespace App\Modules\Albums;

use App\Core\Database;

final class AlbumRepository
{
    public function __construct(
        private readonly Database $db
    ) {}

    public function getActiveAlbums(): array
    {
        return $this->db->fetchAll(
            'SELECT a.*,
                    (SELECT COUNT(*) FROM {album_photos} p WHERE p.album_id = a.id AND p.is_active = 1) AS photos_count,
                    (SELECT p2.file_path FROM {album_photos} p2 WHERE p2.album_id = a.id AND p2.is_active = 1 ORDER BY p2.sort_order ASC, p2.id ASC LIMIT 1) AS first_photo
             FROM {albums} a
             WHERE a.is_active = 1
             ORDER BY a.sort_order ASC, a.id DESC'
        );
    }

    public function findAlbumBySlug(string $slug): ?array
    {
        return $this->db->fetchOne(
            'SELECT * FROM {albums} WHERE `slug` = ? AND `is_active` = 1',
            [$slug]
        );
    }

    public function getAlbumPhotos(int $albumId): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM {album_photos} WHERE `album_id` = ? AND `is_active` = 1 ORDER BY `sort_order` ASC, `id` ASC',
            [$albumId]
        );
    }

    /**
     * Ищет фото по формату InstantCMS ({id}-{slug}) или просто по {slug}
     */
    public function findPhotoByParam(string $param): ?array
    {
        if (preg_match('/^(\d+)-(.+)$/', $param, $m)) {
            $photo = $this->db->fetchOne(
                'SELECT p.*, a.title AS album_title, a.slug AS album_slug
                 FROM {album_photos} p
                 JOIN {albums} a ON a.id = p.album_id AND a.is_active = 1
                 WHERE p.id = ? AND p.is_active = 1',
                [(int)$m[1]]
            );
            if ($photo) {
                return $photo;
            }
        }

        return $this->db->fetchOne(
            'SELECT p.*, a.title AS album_title, a.slug AS album_slug
             FROM {album_photos} p
             JOIN {albums} a ON a.id = p.album_id AND a.is_active = 1
             WHERE p.slug = ? AND p.is_active = 1',
            [$param]
        );
    }

    public function getAdjacentPhotos(int $albumId, int $currentId): array
    {
        $photos = $this->getAlbumPhotos($albumId);
        $prev = null;
        $next = null;
        foreach ($photos as $idx => $p) {
            if ((int)$p['id'] === $currentId) {
                $prev = $photos[$idx - 1] ?? null;
                $next = $photos[$idx + 1] ?? null;
                break;
            }
        }
        return ['prev' => $prev, 'next' => $next];
    }

    public function incrementPhotoViews(int $id): void
    {
        $this->db->execute('UPDATE {album_photos} SET `views` = `views` + 1 WHERE `id` = ?', [$id]);
    }
        public function getLatestPhotos(int $limit = 8): array
    {
        $limit = max(1, min(5000, $limit));
        return $this->db->fetchAll(
            "SELECT p.*, a.title AS album_title, a.slug AS album_slug
             FROM {album_photos} p
             JOIN {albums} a ON a.id = p.album_id AND a.is_active = 1
             WHERE p.is_active = 1
             ORDER BY p.id DESC
             LIMIT {$limit}"
        );
    }

    public function getLatest(int $limit = 4): array
    {
        return $this->getLatestPhotos($limit);
    }
}
