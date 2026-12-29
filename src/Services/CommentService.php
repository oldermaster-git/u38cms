<?php

declare(strict_types=1);

/**
 * Сервис управления универсальными комментариями (2 уровня вложенности, антиспам, модерация и массовое удаление)
 * Файл: src/Services/CommentService.php
 */

namespace App\Services;

use App\Core\Database;

class CommentService
{
    public function __construct(
        private readonly Database $db
    ) {}
    public function submit(string $entityType, int $entityId, array $post, string $ip, bool $isAuth, ?array $authUser = null): array
    {
        if (!empty($post['u38_hp_check'])) {
            return ['ok' => false, 'message' => 'Комментарий отклонен системой защиты от спама.'];
        }

        $formTime = (int)($post['form_time'] ?? 0);
        if ($formTime >= 1 && (time() - $formTime) < 2) {
            return ['ok' => false, 'message' => 'Форма отправлена слишком быстро. Попробуйте еще раз.'];
        }

        if ($isAuth && !empty($authUser['name'])) {
            $authorName  = trim((string)$authUser['name']);
            $authorEmail = trim((string)($authUser['email'] ?? ''));
        } else {
            $authorName  = trim((string)($post['author_name'] ?? ''));
            $authorEmail = trim((string)($post['author_email'] ?? ''));
        }
        $content     = trim((string)($post['content'] ?? ''));
        $parentId    = !empty($post['parent_id']) ? (int)$post['parent_id'] : null;

        if ($authorName === '' || mb_strlen($authorName) < 2) {
            return ['ok' => false, 'message' => 'Укажите ваше имя (минимум 2 символа).'];
        }

        if ($content === '' || mb_strlen($content) < 3) {
            return ['ok' => false, 'message' => 'Текст комментария слишком короткий.'];
        }

        if ($parentId !== null && $parentId >= 1) {
            $parent = $this->db->fetchOne(
                "SELECT id, parent_id FROM {comments} WHERE id = :id AND entity_type = :type AND entity_id = :eid",
                [':id' => $parentId, ':type' => $entityType, ':eid' => $entityId]
            );
            if (!$parent) {
                $parentId = null;
            } elseif (!empty($parent['parent_id'])) {
                $parentId = (int)$parent['parent_id'];
            }
        } else {
            $parentId = null;
        }

        $isSpam = $this->detectSpam($content, $authorName, $authorEmail, $ip);
        $status = $isSpam ? 'spam' : ($isAuth ? 'approved' : 'pending');

        $this->db->execute(
            "INSERT INTO {comments}
                (entity_type, entity_id, parent_id, author_name, author_email, content, status, ip_address, created_at)
             VALUES
                (:entity_type, :entity_id, :parent_id, :author_name, :author_email, :content, :status, :ip_address, NOW())",
            [
                ':entity_type'  => $entityType,
                ':entity_id'    => $entityId,
                ':parent_id'    => $parentId,
                ':author_name'  => mb_substr($authorName, 0, 100),
                ':author_email' => mb_substr($authorEmail, 0, 150),
                ':content'      => $content,
                ':status'       => $status,
                ':ip_address'   => mb_substr($ip, 0, 45),
            ]
        );

        if ($status === 'approved') {
            return ['ok' => true, 'message' => 'Комментарий опубликован.'];
        }

        return ['ok' => true, 'message' => 'Спасибо! Комментарий отправлен на модерацию.'];
    }

    public function getApprovedTree(string $entityType, int $entityId): array
    {
        $rows = $this->db->fetchAll(
            "SELECT *
             FROM {comments}
             WHERE entity_type = :type AND entity_id = :id AND status = 'approved'
             ORDER BY created_at ASC",
            [':type' => $entityType, ':id' => $entityId]
        );

        $tree = [];
        $children = [];

        foreach ($rows as $row) {
            if (empty($row['parent_id'])) {
                $row['replies'] = [];
                $tree[$row['id']] = $row;
            } else {
                $children[] = $row;
            }
        }

        foreach ($children as $child) {
            $parentId = (int)$child['parent_id'];
            if (isset($tree[$parentId])) {
                $tree[$parentId]['replies'][] = $child;
            }
        }

        return array_values($tree);
    }
    /**
     * Возвращает последние одобренные комментарии (по конкретному разделу или по всему сайту)
     *
     * @return array<int, array<string, mixed>>
     */
    /**
     * Возвращает последние одобренные комментарии (по конкретному разделу или по всему сайту)
     *
     * @return array<int, array<string, mixed>>
     */
    public function getLatestApproved(?string $entityType = null, int $limit = 5): array
    {
        $limit = max(1, min(30, $limit));
        $where = "c.status = 'approved'";
        $params = [];

        if ($entityType !== null && $entityType !== '' && $entityType !== 'all') {
            $where .= ' AND c.entity_type = :type';
            $params[':type'] = $entityType;
        }

        $rows = $this->db->fetchAll(
            "SELECT c.id, c.entity_type, c.entity_id, c.author_name, c.content, c.created_at,
                    bp.title AS blog_title, bp.slug AS blog_slug, bc.slug AS blog_cat_slug,
                    ra.title AS ref_title, ra.slug AS ref_slug,
                    pg.title AS page_title, pg.slug AS page_slug,
                    ap.title AS photo_title, ap.slug AS photo_slug,
                    fl.title AS file_title, fl.slug AS file_slug
             FROM {comments} c
             LEFT JOIN {blog_posts} bp ON c.entity_type = 'blog' AND bp.id = c.entity_id AND bp.is_active = 1
             LEFT JOIN {blog_categories} bc ON bc.id = bp.category_id
             LEFT JOIN {reference_articles} ra ON c.entity_type = 'reference' AND ra.id = c.entity_id AND ra.is_active = 1
             LEFT JOIN {pages} pg ON c.entity_type = 'page' AND pg.id = c.entity_id AND pg.is_active = 1
             LEFT JOIN {album_photos} ap ON c.entity_type = 'photo' AND ap.id = c.entity_id AND ap.is_active = 1
             LEFT JOIN {files} fl ON c.entity_type = 'file' AND fl.id = c.entity_id AND fl.is_active = 1
             WHERE {$where}
             ORDER BY c.created_at DESC
             LIMIT {$limit}",
            $params
        );

        $result = [];
        foreach ($rows as $row) {
            [$title, $url] = match ($row['entity_type']) {
                'blog'      => [$row['blog_title'], !empty($row['blog_slug']) ? '/blog/' . $row['blog_cat_slug'] . '/' . $row['blog_slug'] : null],
                'reference' => [$row['ref_title'], !empty($row['ref_slug']) ? '/reference/' . $row['ref_slug'] . '.html' : null],
                'page'      => [$row['page_title'], !empty($row['page_slug']) ? ($row['page_slug'] === 'home' ? '/' : '/' . $row['page_slug']) : null],
                'photo'     => [$row['photo_title'], !empty($row['photo_slug']) ? '/photos/' . (int)$row['entity_id'] . '-' . $row['photo_slug'] : null],
                'file'      => [$row['file_title'], !empty($row['file_slug']) ? '/files/item/' . (int)$row['entity_id'] . '-' . $row['file_slug'] : null],
                default     => [null, null],
            };

            if ($url === null) {
                continue;
            }

            $cleanText = trim((string)preg_replace('/\s+/u', ' ', strip_tags((string)$row['content'])));
            $result[] = [
                'id'          => (int)$row['id'],
                'author_name' => (string)$row['author_name'],
                'excerpt'     => mb_strlen($cleanText) > 95 ? mb_substr($cleanText, 0, 95) . '…' : $cleanText,
                'created_at'  => (string)$row['created_at'],
                'target_title'=> (string)$title,
                'url'         => $url . '#comment-' . (int)$row['id'],
            ];
        }

        return $result;
    }

  private function detectSpam(string $content, string $authorName, string $authorEmail, string $ip = ''): bool
    {
        $configFile = dirname(__DIR__, 2) . '/config/config.php';
        $antispam = [];
        if (is_file($configFile)) {
            $cfg = require $configFile;
            if (is_array($cfg) && isset($cfg['antispam']) && is_array($cfg['antispam'])) {
                $antispam = $cfg['antispam'];
            }
        }

        // 1. Проверка IP по чёрному списку (точное совпадение или префикс подсети, например 192.168.1.)
        $blockedIps = $antispam['ips'] ?? [];
        if ($ip !== '' && is_array($blockedIps)) {
            foreach ($blockedIps as $blockedIp) {
                $blockedIp = trim((string)$blockedIp);
                if ($blockedIp === '') {
                    continue;
                }
                if ($ip === $blockedIp || str_starts_with($ip, rtrim($blockedIp, '*'))) {
                    return true;
                }
            }
        }

        // 2. Проверка пользовательских стоп-слов из настроек админки
        $stopWords = $antispam['words'] ?? [];
        if (is_array($stopWords) && $stopWords !== []) {
            $haystack = mb_strtolower($content . ' ' . $authorName . ' ' . $authorEmail);
            foreach ($stopWords as $word) {
                $word = mb_strtolower(trim((string)$word));
                if ($word !== '' && str_contains($haystack, $word)) {
                    return true;
                }
            }
        }

        // 3. Базовая эвристика (3+ ссылки и стандартные спам-сигнатуры)
        $linkCount = preg_match_all('~https?://~i', $content);
        if ($linkCount !== false && $linkCount >= 3) {
            return true;
        }

        $spamPatterns = [
            '~\b(casino|viagra|cialis|porn|xxx|crypto\s*signal|earn\s*money\s*fast)\b~i',
            '~\[url=|href=~i',
        ];

        foreach ($spamPatterns as $pattern) {
            if (preg_match($pattern, $content) || preg_match($pattern, $authorName)) {
                return true;
            }
        }

        return false;
    }

    public function getAdminList(string $status = 'all', int $limit = 100, int $offset = 0, string $type = 'all'): array
    {
        $conds = [];
        $params = [];

        if (in_array($status, ['pending', 'approved', 'spam'], true)) {
            $conds[] = 'c.status = :status';
            $params[':status'] = $status;
        }
        if (in_array($type, ['blog', 'reference', 'photo', 'file', 'page'], true)) {
            $conds[] = 'c.entity_type = :type';
            $params[':type'] = $type;
        }

        $where = $conds !== [] ? 'WHERE ' . implode(' AND ', $conds) : '';
        $limit = max(1, $limit);
        $offset = max(0, $offset);

        return $this->db->fetchAll(
            "SELECT c.*,
                    bp.title AS post_title, bp.slug AS post_slug, bc.slug AS category_slug,
                    ra.title AS ref_title, ra.slug AS ref_slug,
                    ap.title AS photo_title, ap.slug AS photo_slug,
                    fl.title AS file_title, fl.slug AS file_slug,
                    pg.title AS page_title, pg.slug AS page_slug
             FROM {comments} c
             LEFT JOIN {blog_posts} bp ON c.entity_type = 'blog' AND bp.id = c.entity_id
             LEFT JOIN {blog_categories} bc ON bc.id = bp.category_id
             LEFT JOIN {reference_articles} ra ON c.entity_type = 'reference' AND ra.id = c.entity_id
             LEFT JOIN {album_photos} ap ON c.entity_type = 'photo' AND ap.id = c.entity_id
             LEFT JOIN {files} fl ON c.entity_type = 'file' AND fl.id = c.entity_id
             LEFT JOIN {pages} pg ON c.entity_type = 'page' AND pg.id = c.entity_id
             {$where}
             ORDER BY c.created_at DESC
             LIMIT {$limit} OFFSET {$offset}",
            $params
        );
    }

    public function getCountsByStatus(string $type = 'all'): array
    {
        $where = '';
        $params = [];
        if (in_array($type, ['blog', 'reference', 'photo', 'file', 'page'], true)) {
            $where = 'WHERE entity_type = :type';
            $params[':type'] = $type;
        }

        $rows = $this->db->fetchAll(
            "SELECT status, COUNT(*) AS cnt FROM {comments} {$where} GROUP BY status",
            $params
        );

        $counts = ['all' => 0, 'pending' => 0, 'approved' => 0, 'spam' => 0];
        foreach ($rows as $row) {
            $st = (string)$row['status'];
            $cnt = (int)$row['cnt'];
            if (isset($counts[$st])) {
                $counts[$st] = $cnt;
            }
            $counts['all'] += $cnt;
        }

        return $counts;
    }

    public function updateStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['pending', 'approved', 'spam'], true)) {
            return false;
        }

        $affected = $this->db->execute(
            "UPDATE {comments} SET status = :status WHERE id = :id",
            [':status' => $status, ':id' => $id]
        );

        return $affected >= 1;
    }

    public function updateStatusMany(array $ids, string $status): int
    {
        if (!in_array($status, ['pending', 'approved', 'spam'], true)) {
            return 0;
        }

        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $v) => $v >= 1)));
        if ($cleanIds === []) {
            return 0;
        }

        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $params = array_merge([$status], $cleanIds);

        return $this->db->execute(
            "UPDATE {comments} SET status = ? WHERE id IN ({$placeholders})",
            $params
        );
    }

    public function delete(int $id): bool
    {
        return $this->deleteMany([$id]) >= 1;
    }

    public function deleteMany(array $ids): int
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $v) => $v >= 1)));
        if ($cleanIds === []) {
            return 0;
        }

        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));

        $this->db->execute(
            "DELETE FROM {comments} WHERE parent_id IN ({$placeholders})",
            $cleanIds
        );

        return $this->db->execute(
            "DELETE FROM {comments} WHERE id IN ({$placeholders})",
            $cleanIds
        );
    }

    public function deleteAllSpam(): int
    {
        $spamRows = $this->db->fetchAll("SELECT id FROM {comments} WHERE status = 'spam'");
        if ($spamRows === []) {
            return 0;
        }

        return $this->deleteMany(array_column($spamRows, 'id'));
    }
}
