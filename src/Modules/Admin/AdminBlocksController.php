<?php

declare(strict_types=1);

/**
 * Контроллер управления контентными блоками и быстрыми виджетами комментариев
 * Файл: src/Modules/Admin/AdminBlocksController.php
 */

namespace App\Modules\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use App\Modules\Blocks\BlockService;

final class AdminBlocksController
{
    private const COMMENT_PRESETS = [
        'comments_blog' => [
            'label'      => 'Последние комментарии блога',
            'heading'    => 'Последние комментарии блога',
            'shortcode'  => '[latest_comments:blog:5]',
            'visibility' => 'home,blog_index',
        ],
        'comments_reference' => [
            'label'      => 'Последние комментарии статей',
            'heading'    => 'Последние комментарии статей',
            'shortcode'  => '[latest_comments:reference:5]',
            'visibility' => 'home,ref_index',
        ],
        'comments_albums' => [
            'label'      => 'Последние комментарии фотоальбомов',
            'heading'    => 'Последние комментарии фотоальбомов',
            'shortcode'  => '[latest_comments:photo:5]',
            'visibility' => 'home,albums_all',
        ],
        'comments_files' => [
            'label'      => 'Последние комментарии файлов',
            'heading'    => 'Последние комментарии файлов',
            'shortcode'  => '[latest_comments:file:5]',
            'visibility' => 'home,files_all',
        ],
        'comments_all' => [
            'label'      => 'Последние комментарии (все разделы)',
            'heading'    => 'Последние комментарии',
            'shortcode'  => '[latest_comments:all:5]',
            'visibility' => 'home,blog_index,ref_index,albums_all,files_all',
        ],
    ];

    public function __construct(
        private readonly Database $db,
        private readonly View $view,
        private readonly Auth $auth,
        private readonly BlockService $blockService
    ) {}

    public function index(): string
    {
        $allBlocks = $this->blockService->getAll();
        $indexed = [];
        foreach ($allBlocks as $b) {
            $indexed[(string)$b['slug']] = $b;
        }

        $presetsState = [];
        foreach (self::COMMENT_PRESETS as $slug => $meta) {
            $existing = $indexed[$slug] ?? null;
            $presetsState[$slug] = [
                'label'    => $meta['label'],
                'active'   => $existing ? ((int)$existing['is_active'] === 1) : false,
                'position' => $existing ? (string)$existing['position'] : 'sidebar',
            ];
        }

        return $this->view->render('admin/blocks', [
            'title'        => 'Блоки и виджеты',
            'blocks'       => $allBlocks,
            'presets'      => $presetsState,
            'positions'    => BlockService::getPositions(),
            'visibilities' => BlockService::getVisibilities(),
            'csrfToken'    => $this->auth->csrfToken(),
        ], 'admin/layout');
    }

    public function savePresets(): void
    {
        if (!$this->auth->verifyCsrf((string)($_POST['csrf_token'] ?? ''))) {
            http_response_code(403);
            exit('Ошибка проверки CSRF-токена');
        }

        $enabled = is_array($_POST['preset_active'] ?? null) ? $_POST['preset_active'] : [];
        $posInput = is_array($_POST['preset_position'] ?? null) ? $_POST['preset_position'] : [];
        $allowedPos = BlockService::getPositions();

        foreach (self::COMMENT_PRESETS as $slug => $meta) {
            $isActive = isset($enabled[$slug]) ? 1 : 0;
            $position = trim((string)($posInput[$slug] ?? 'sidebar'));
            if (!isset($allowedPos[$position])) {
                $position = 'sidebar';
            }

            $existing = $this->db->fetchOne('SELECT `id` FROM {blocks} WHERE `slug` = ?', [$slug]);
            if ($existing) {
                $this->db->execute(
                    'UPDATE {blocks} SET `is_active` = ?, `position` = ? WHERE `id` = ?',
                    [$isActive, $position, (int)$existing['id']]
                );
            } elseif ($isActive === 1) {
                $content = '<h3>' . $meta['heading'] . "</h3>\n" . $meta['shortcode'];
                $this->db->execute(
                    'INSERT INTO {blocks} (`slug`, `position`, `visibility`, `title`, `content`, `is_active`, `sort_order`)
                     VALUES (?, ?, ?, ?, ?, 1, 20)',
                    [$slug, $position, $meta['visibility'], $meta['label'], $content]
                );
            }
        }

        header('Location: /admin/blocks');
        exit;
    }

    public function form(): string
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $block = $id > 0
            ? $this->db->fetchOne('SELECT * FROM {blocks} WHERE `id` = ?', [$id])
            : null;

        if ($block === null && isset($_GET['position'])) {
            $pos = trim((string)$_GET['position']);
            $positions = BlockService::getPositions();
            $block = [
                'id'         => 0,
                'title'      => '',
                'slug'       => '',
                'position'   => isset($positions[$pos]) ? $pos : 'none',
                'visibility' => trim((string)($_GET['vis'] ?? 'all')),
                'sort_order' => 10,
                'content'    => '',
                'is_active'  => 1,
            ];
        }

        return $this->view->render('admin/block_form', [
            'title'        => (!empty($block['id'])) ? 'Редактировать блок' : 'Новый блок',
            'block'        => $block,
            'positions'    => BlockService::getPositions(),
            'visibilities' => BlockService::getVisibilities(),
            'csrfToken'    => $this->auth->csrfToken(),
        ], 'admin/layout');
    }

    public function save(): void
    {
        if (!$this->auth->verifyCsrf((string)($_POST['csrf_token'] ?? ''))) {
            http_response_code(403);
            exit('Ошибка проверки CSRF-токена');
        }

        $id = (int)($_POST['id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $slug = trim((string)($_POST['slug'] ?? ''));
        $slug = preg_replace('/[^a-z0-9_-]/i', '_', $slug) ?? '';

        $positions = BlockService::getPositions();
        $position = trim((string)($_POST['position'] ?? 'none'));
        if (!isset($positions[$position])) {
            $position = 'none';
        }

        $allowedVis = array_keys(BlockService::getVisibilities());
        $rawVis = is_array($_POST['visibility'] ?? null) ? $_POST['visibility'] : [];
        $selectedVis = array_values(array_intersect($allowedVis, array_map('strval', $rawVis)));

        $visibility = ($selectedVis === [] || count($selectedVis) === count($allowedVis))
            ? 'all'
            : implode(',', $selectedVis);

        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        $content = (string)($_POST['content'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($title === '' || $slug === '') {
            header('Location: /admin/blocks/form' . ($id > 0 ? '?id=' . $id : ''));
            exit;
        }

        if ($id > 0) {
            $this->db->execute(
                'UPDATE {blocks} SET `slug` = ?, `position` = ?, `visibility` = ?, `title` = ?, `content` = ?, `is_active` = ?, `sort_order` = ? WHERE `id` = ?',
                [$slug, $position, $visibility, $title, $content, $isActive, $sortOrder, $id]
            );
        } else {
            $this->db->execute(
                'INSERT INTO {blocks} (`slug`, `position`, `visibility`, `title`, `content`, `is_active`, `sort_order`) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$slug, $position, $visibility, $title, $content, $isActive, $sortOrder]
            );
        }

        header('Location: /admin/blocks');
        exit;
    }

    public function delete(): void
    {
        if (!$this->auth->verifyCsrf((string)($_POST['csrf_token'] ?? ''))) {
            http_response_code(403);
            exit('Ошибка проверки CSRF-токена');
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $this->db->execute('DELETE FROM {blocks} WHERE `id` = ?', [$id]);
        }

        header('Location: /admin/blocks');
        exit;
    }
}
