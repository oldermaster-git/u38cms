<?php

declare(strict_types=1);

namespace App\Modules\Blocks;

use App\Core\Database;
use App\Services\CommentService;
use App\Services\SchemaService;

/**
 * Сервис управления контентными блоками, позициями, условиями показа и встроенными шорткодами.
 *
 * Поддерживаемые шорткоды внутри HTML-контента блоков:
 * - [latest_comments:type:limit] — лента последних одобренных комментариев (например: [latest_comments:blog:5])
 * - [tag_cloud:limit]            — адаптивное облако популярных тегов блога (например: [tag_cloud:30])
 *
 * Поддерживаемые шорткоды внутри обычных статей/страниц:
 * - [block:slug]                 — вставка конкретного активного блока по его символьному коду
 *
 * Файл: src/Modules/Blocks/BlockService.php
 */
class BlockService
{
    /**
     * Кеш активных блоков в рамках текущего HTTP-запроса (индексирован по slug)
     *
     * @var array<string, array<string, mixed>>|null
     */
    private ?array $activeBlocks = null;

    public function __construct(
        private readonly Database $db,
        private readonly ?SchemaService $schema = null,
        private readonly ?CommentService $comments = null
    ) {}

    // =========================================================================
    // 1. ПОЛУЧЕНИЕ И РЕНДЕРИНГ БЛОКОВ (ПУБЛИЧНЫЙ API СЕРВИСА)
    // =========================================================================

    /**
     * Возвращает полный список блоков для панели администратора
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM {blocks} ORDER BY `position` ASC, `sort_order` ASC, `id` ASC'
        );
    }

    /**
     * Рендерит одиночный активный блок по его slug (используется для шорткода [block:slug])
     */
    public function render(string $slug): string
    {
        $blocks = $this->getActiveBlocks();
        return isset($blocks[$slug]) ? $this->wrapBlock($blocks[$slug]) : '';
    }

    /**
     * Рендерит все активные блоки, назначенные в указанную позицию макета (sidebar, footer_top и т.д.)
     * с учётом правил видимости на текущем URL
     */
    public function renderPosition(string $position): string
    {
        $html = '';
        foreach ($this->getActiveBlocks() as $block) {
            if ($block['position'] === $position && $this->isVisibleOnCurrentUrl((string)($block['visibility'] ?? 'all'))) {
                $wrapped = $this->wrapBlock($block);
                if ($wrapped !== '') {
                    $html .= $wrapped . "\n";
                }
            }
        }
        return $html;
    }

    /**
     * Заменяет шорткоды вида [block:slug] в тексте страниц и записей на HTML соответствующего блока
     */
    public function parseShortcodes(string $content): string
    {
        if (str_contains($content, '[block:')) {
            $content = (string)preg_replace_callback(
                '/\[block:([a-zA-Z0-9_-]+)\]/',
                fn(array $matches): string => $this->render($matches[1]),
                $content
            );
        }
        if (str_contains($content, '[blog_calendar')) {
            $content = $this->renderBlogCalendarShortcode($content);
        }
        if (str_contains($content, '[latest_posts')) {
            $content = $this->renderLatestPostsShortcode($content);
        }
        if (str_contains($content, '[latest_files')) {
            $content = $this->renderLatestFilesShortcode($content);
        }
        return $content;
    }

    // =========================================================================
    // 2. СПРАВОЧНИКИ ПОЗИЦИЙ И УСЛОВИЙ ПОКАЗА (ДЛЯ АДМИН-ПАНЕЛИ)
    // =========================================================================

    /**
     * Список доступных зон вывода блоков в шаблоне layout.php
     *
     * @return array<string, string>
     */
    public static function getPositions(): array
    {
        return [
            'none'           => 'Только по шорткоду [block:slug]',
            'header_top'     => 'Шапка сайта (верх)',
            'sidebar'        => 'Боковая колонка (Sidebar)',
            'before_content' => 'Перед основным контентом',
            'after_content'  => 'После основного контента',
            'footer_top'     => 'Подвал сайта (верх)',
        ];
    }

    /**
     * Список правил видимости блоков по разделам сайта
     *
     * @return array<string, string>
     */
    public static function getVisibilities(): array
    {
        return [
            'home'       => 'Главная страница (/)',
            'pages'      => 'Статические страницы',
            'blog_index' => 'Лента блога, категории и теги',
            'blog_post'  => 'Внутри статей блога',
            'ref_index'  => 'Каталог и разделы статей',
            'ref_item'   => 'Внутри статей статей',
            'albums_all' => 'Фотоальбомы и фотографии',
                        'albums_all' => 'Фотоальбомы и фотографии',
            'files_all'  => 'Каталог файлов и загрузки',
        ];
    }

    // =========================================================================
    // 3. ВНУТРЕННЯЯ ЛОГИКА ВЫБОРКИ, ФИЛЬТРАЦИИ И ОБЁРТКИ БЛОКА
    // =========================================================================

    /**
     * Лениво загружает и кеширует все активные блоки из БД
     *
     * @return array<string, array<string, mixed>>
     */
    private function getActiveBlocks(): array
    {
        if ($this->activeBlocks === null) {
            $rows = $this->db->fetchAll(
                'SELECT `id`, `slug`, `position`, `visibility`, `title`, `content` 
                 FROM {blocks} 
                 WHERE `is_active` = 1 
                 ORDER BY `sort_order` ASC, `id` ASC'
            );

            $this->activeBlocks = [];
            foreach ($rows as $row) {
                $this->activeBlocks[(string)$row['slug']] = $row;
            }
        }

        return $this->activeBlocks;
    }

    /**
     * Проверяет, разрешён ли показ блока на текущем URI согласно выбранным правилам видимости
     */
    private function isVisibleOnCurrentUrl(string $visibility): bool
    {
        $rules = array_filter(array_map('trim', explode(',', $visibility)));
        if ($rules === [] || in_array('all', $rules, true)) {
            return true;
        }

        $path = '/' . trim((string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'), '/');
        if ($path === '//') {
            $path = '/';
        }

        foreach ($rules as $rule) {
            $matched = match ($rule) {
                'home'       => $path === '/',
                'blog_all'   => $path === '/blog' || str_starts_with($path, '/blog/'),
                'blog_index' => $path === '/blog'
                                || str_starts_with($path, '/blog/tag/')
                                || (str_starts_with($path, '/blog/') && substr_count($path, '/') === 2),
                'blog_post'  => str_starts_with($path, '/blog/')
                                && !str_starts_with($path, '/blog/tag/')
                                && substr_count($path, '/') >= 3,
                'ref_index'  => $path === '/reference' || (str_starts_with($path, '/reference/') && !str_ends_with($path, '.html')),
                'ref_item'   => str_starts_with($path, '/reference/') && str_ends_with($path, '.html'),
                'albums_all' => $path === '/albums' || str_starts_with($path, '/albums/') || str_starts_with($path, '/photos/'),
                'pages'      => $path !== '/' && $path !== '/blog' && !str_starts_with($path, '/blog/')
                                && $path !== '/reference' && !str_starts_with($path, '/reference/')
                                && $path !== '/albums' && !str_starts_with($path, '/albums/') && !str_starts_with($path, '/photos/'),
                default      => false,
            };

            if ($matched) {
                return true;
            }
        }

        return false;
    }

    /**
     * Обрабатывает встроенные шорткоды, извлекает FAQ-микроразметку и оборачивает контент в контейнер виджета
     *
     * @param array<string, mixed> $block
     */
    private function wrapBlock(array $block): string
    {
        $slug = htmlspecialchars((string)$block['slug'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $content = trim((string)$block['content']);
        if ($content === '') {
            return '';
        }

        // Автоматическое извлечение вопросов-ответов для JSON-LD FAQPage
        if ($this->schema !== null && str_contains($content, 'faq-item')) {
            $this->extractFaqSchema($content);
        }

        // Обработка внутренних шорткодов виджетов
        if (str_contains($content, '[latest_comments')) {
            $content = $this->renderLatestCommentsShortcode($content);
        }
        if (str_contains($content, '[blog_calendar')) {
            $content = $this->renderBlogCalendarShortcode($content);
        }
        if (str_contains($content, '[latest_posts')) {
            $content = $this->renderLatestPostsShortcode($content);
        }
        if (str_contains($content, '[latest_files')) {
            $content = $this->renderLatestFilesShortcode($content);
        }

        return '<div class="widget-box widget-' . $slug . '">' . $content . '</div>';
    }

    // =========================================================================
    // 4. ОБРАБОТЧИКИ ВСТРОЕННЫХ ШОРТКОДОВ И МИКРОРАЗМЕТКИ
    // =========================================================================

    /**
     * Шорткод [latest_comments:type:limit] — выводит ленту последних одобренных комментариев
     */
    private function renderLatestCommentsShortcode(string $html): string
    {
        return (string)preg_replace_callback(
            '/\[latest_comments(?::([a-z]+))?(?::(\d+))?\]/',
            function (array $m): string {
                if ($this->comments === null) {
                    return '';
                }

                $type = $m[1] ?? 'all';
                $limit = isset($m[2]) ? (int)$m[2] : 5;
                $items = $this->comments->getLatestApproved($type, $limit);

                if ($items === []) {
                    return '<p style="color:var(--muted);font-size:0.9rem;margin:0;">Комментариев пока нет.</p>';
                }

                $esc = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $out = '<ul style="list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:12px;">';

                foreach ($items as $item) {
                    $out .= '<li style="border-bottom:1px solid var(--border);padding-bottom:10px;font-size:0.9rem;">'
                          . '<div style="font-weight:600;color:var(--text);">' . $esc($item['author_name']) . '</div>'
                          . '<div style="color:#475569;margin:3px 0;line-height:1.45;">«' . $esc($item['excerpt']) . '»</div>'
                          . '<a href="' . $esc($item['url']) . '" style="color:var(--accent);text-decoration:none;font-size:0.84rem;">'
                          . '→ ' . $esc($item['target_title']) . '</a>'
                          . '</li>';
                }

                return $out . '</ul>';
            },
            $html
        );
    }

    /**
     * Парсит блоки <details class="faq-item"> и передаёт пары вопрос-ответ в SchemaService
     */
    private function extractFaqSchema(string $html): void
    {
        if (!preg_match_all('/<details[^>]*class=["\'][^"\']*faq-item[^"\']*["\'][^>]*>.*?<summary[^>]*>(.*?)<\/summary>(.*?)<\/details>/is', $html, $matches, PREG_SET_ORDER)) {
            return;
        }

        $qaList = [];
        foreach ($matches as $m) {
            $q = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $a = trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($q !== '' && $a !== '') {
                $qaList[] = ['question' => $q, 'answer' => $a];
            }
        }

        if ($qaList !== []) {
            $this->schema?->addFaq($qaList);
        }
    }

    /**
     * Шорткод [blog_calendar] — интерактивный календарь публикаций с переключением месяцев
     */
    private function renderBlogCalendarShortcode(string $html): string
    {
        return (string)preg_replace_callback(
            '/\[blog_calendar\]/',
            function (): string {
                $ym = trim((string)($_GET['cal'] ?? ''));
                if (!preg_match('/^\d{4}-\d{2}$/', $ym)) {
                    $d = trim((string)($_GET['date'] ?? ''));
                    if (preg_match('/^(\d{4}-\d{2})-\d{2}$/', $d, $m)) {
                        $ym = $m[1];
                    } else {
                        $lastRow = $this->db->fetchOne(
                            'SELECT DATE_FORMAT(MAX(`published_at`), "%Y-%m") AS ym FROM {blog_posts} WHERE `is_active` = 1 AND `published_at` <= NOW()'
                        );
                        $ym = !empty($lastRow['ym']) ? (string)$lastRow['ym'] : date('Y-m');
                    }
                }

                [$year, $month] = array_map('intval', explode('-', $ym));
                if ($month < 1 || $month > 12) {
                    $year = (int)date('Y');
                    $month = (int)date('n');
                }

                $rows = $this->db->fetchAll(
                    'SELECT DAY(`published_at`) AS d, COUNT(*) AS cnt
                     FROM {blog_posts}
                     WHERE `is_active` = 1 AND `published_at` <= NOW()
                       AND `published_at` >= :start AND `published_at` < :end
                     GROUP BY DAY(`published_at`)',
                    [
                        'start' => sprintf('%04d-%02d-01 00:00:00', $year, $month),
                        'end'   => date('Y-m-d 00:00:00', strtotime(sprintf('%04d-%02d-01 +1 month', $year, $month))),
                    ]
                );

                $activeDays = [];
                foreach ($rows as $r) {
                    $activeDays[(int)$r['d']] = (int)$r['cnt'];
                }

                $monthsRu = [1 => 'Январь', 2 => 'Февраль', 3 => 'Март', 4 => 'Апрель', 5 => 'Май', 6 => 'Июнь', 7 => 'Июль', 8 => 'Август', 9 => 'Сентябрь', 10 => 'Октябрь', 11 => 'Ноябрь', 12 => 'Декабрь'];
                $firstTs = mktime(0, 0, 0, $month, 1, $year);
                $daysInMonth = (int)date('t', $firstTs);
                $startDow = (int)date('N', $firstTs);

                $prevYm = date('Y-m', strtotime('-1 month', $firstTs));
                $nextYm = date('Y-m', strtotime('+1 month', $firstTs));
                $basePath = strtok($_SERVER['REQUEST_URI'] ?? '/', '?') ?: '/';
                $selectedDate = (string)($_GET['date'] ?? '');

                $out = '<div class="u38-cal"><div class="u38-cal-head">'
                     . '<a href="' . htmlspecialchars($basePath . '?cal=' . $prevYm, ENT_QUOTES, 'UTF-8') . '">‹</a>'
                     . '<span>' . $monthsRu[$month] . ' ' . $year . '</span>'
                     . '<a href="' . htmlspecialchars($basePath . '?cal=' . $nextYm, ENT_QUOTES, 'UTF-8') . '">›</a>'
                     . '</div><table class="u38-cal-grid"><thead><tr><th>Пн</th><th>Вт</th><th>Ср</th><th>Чт</th><th>Пт</th><th>Сб</th><th>Вс</th></tr></thead><tbody><tr>';

                for ($i = 1; $i < $startDow; $i++) {
                    $out .= '<td></td>';
                }

                $cell = $startDow;
                for ($day = 1; $day <= $daysInMonth; $day++, $cell++) {
                    if ($cell > 7) {
                        $out .= '</tr><tr>';
                        $cell = 1;
                    }
                    $fullDate = sprintf('%04d-%02d-%02d', $year, $month, $day);
                    if (isset($activeDays[$day])) {
                        $cls = 'has-post' . ($selectedDate === $fullDate ? ' is-selected' : '');
                        $out .= '<td class="' . $cls . '"><a href="/blog?date=' . $fullDate . '" title="Публикаций: ' . $activeDays[$day] . '">' . $day . '</a></td>';
                    } else {
                        $out .= '<td>' . $day . '</td>';
                    }
                }

                while ($cell <= 7) {
                    $out .= '<td></td>';
                    $cell++;
                }

                $out .= '</tr></tbody></table>';
                if ($selectedDate !== '') {
                    $out .= '<div style="margin-top:8px;text-align:center;font-size:0.82rem;"><a href="/blog">Сбросить дату</a></div>';
                }
                return $out . '</div>';
            },
            $html
        );
    }

    /**
     * Шорткод [latest_posts:limit] — лента последних записей блога
     */
    private function renderLatestPostsShortcode(string $html): string
    {
        return (string)preg_replace_callback(
            '/\[latest_posts(?::(\d+))?\]/',
            function (array $m): string {
                $limit = isset($m[1]) ? max(1, min(30, (int)$m[1])) : 5;
                $rows = $this->db->fetchAll(
                    'SELECT p.`slug`, p.`title`, p.`excerpt`, p.`cover`, p.`published_at`, c.`slug` AS cat_slug, c.`title` AS cat_title
                     FROM {blog_posts} p JOIN {blog_categories} c ON c.`id` = p.`category_id`
                     WHERE p.`is_active` = 1 AND p.`published_at` <= NOW()
                     ORDER BY p.`published_at` DESC, p.`id` DESC LIMIT ' . $limit
                );
                if ($rows === []) {
                    return '<p style="color:var(--muted);">Публикаций пока нет.</p>';
                }
                $esc = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $out = '<div class="u38-home-news">';
                foreach ($rows as $r) {
                    $url = '/blog/' . $esc((string)$r['cat_slug']) . '/' . $esc((string)$r['slug']);
                    $excerpt = trim(strip_tags((string)($r['excerpt'] ?? '')));
                    if (mb_strlen($excerpt) > 220) {
                        $excerpt = mb_substr($excerpt, 0, 217) . '...';
                    }
                    $out .= '<div class="u38-news-card">';
                    if (!empty($r['cover'])) {
                        $out .= '<a href="' . $url . '" class="u38-news-thumb"><img src="' . $esc((string)$r['cover']) . '" alt=""></a>';
                    }
                    $out .= '<div class="u38-news-body"><div class="u38-news-meta">' . date('d.m.Y', strtotime((string)$r['published_at'])) . ' · <a href="/blog/' . $esc((string)$r['cat_slug']) . '">' . $esc((string)$r['cat_title']) . '</a></div>'
                          . '<h3><a href="' . $url . '">' . $esc((string)$r['title']) . '</a></h3>'
                          . ($excerpt !== '' ? '<p>' . $esc($excerpt) . '</p>' : '')
                          . '</div></div>';
                }
                return $out . '</div>';
            },
            $html
        );
    }

    /**
     * Шорткод [latest_files:limit] — список последних файлов из каталога документов
     */
    private function renderLatestFilesShortcode(string $html): string
    {
        return (string)preg_replace_callback(
            '/\[latest_files(?::(\d+))?\]/',
            function (array $m): string {
                $limit = isset($m[1]) ? max(1, min(30, (int)$m[1])) : 5;
                try {
                    $rows = $this->db->fetchAll(
                        'SELECT `slug`, `title`, `file_ext`, `created_at` FROM {files} WHERE `is_active` = 1 ORDER BY `created_at` DESC, `id` DESC LIMIT ' . $limit
                    );
                } catch (\Throwable) {
                    return '';
                }
                if ($rows === []) {
                    return '<p style="color:var(--muted);font-size:0.88rem;margin:0;">Файлов пока нет.</p>';
                }
                $esc = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $out = '<ul class="u38-docs-list">';
                foreach ($rows as $r) {
                    $ext = strtoupper((string)($r['file_ext'] ?: 'FILE'));
                    $out .= '<li><a href="/files/item/' . $esc((string)$r['slug']) . '">' . $esc((string)$r['title']) . '</a>'
                          . '<div class="u38-doc-meta">' . $esc($ext) . ' · ' . date('d.m.Y', strtotime((string)$r['created_at'])) . '</div></li>';
                }
                return $out . '</ul>';
            },
            $html
        );
    }
}
