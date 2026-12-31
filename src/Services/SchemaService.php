<?php

declare(strict_types=1);

/**
 * Сервис генерации структурированных данных Schema.org (JSON-LD @graph) и SEO-хлебных крошек
 * Путь: src/Services/SchemaService.php
 */

namespace App\Services;

use App\Core\EventDispatcher;

class SchemaService
{
    /** @var array<int, array<string, mixed>> */
    private array $nodes = [];

    /** @var array<int, array{name: string, url?: string}> */
    private array $breadcrumbs = [];

    private string $baseUrl;
    private string $currentUrl;
    private string $currentPath;

    public function __construct(
        private array $config = [],
        private ?EventDispatcher $events = null
    ) {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $this->baseUrl = rtrim((string)($this->config['site_url'] ?? ($scheme . '://' . $host)), '/');

        $requestUri = (string)($_SERVER['REQUEST_URI'] ?? '/');
        $path = (string)(parse_url($requestUri, PHP_URL_PATH) ?: '/');
        $this->currentPath = $path === '/' ? '/' : rtrim($path, '/');
        $this->currentUrl = $this->baseUrl . $this->currentPath;
    }

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    public function getCurrentUrl(): string
    {
        return $this->currentUrl;
    }

    /**
     * @param array<string, mixed> $node
     */
    public function addNode(array $node): self
    {
        $this->nodes[] = $node;
        return $this;
    }

    /**
     * Задаёт цепочку хлебных крошек (Главная добавляется и нормализуется автоматически)
     *
     * @param array<int, array{name: string, url?: string}> $items
     */
    public function setBreadcrumbs(array $items): self
    {
        $this->breadcrumbs = $items;
        return $this;
    }

    /**
     * Возвращает вычищенную цепочку хлебных крошек с учётом коротких URL главного модуля
     *
     * @return array<int, array{name: string, url: string, path: string}>
     */
    public function getNormalizedBreadcrumbs(): array
    {
        if ($this->currentPath === '/' || empty($this->breadcrumbs)) {
            return [];
        }

        $rootModule = $this->detectRootModule();
        $result = [
            [
                'name' => 'Главная',
                'url'  => $this->baseUrl . '/',
                'path' => '/',
            ],
        ];

        $total = count($this->breadcrumbs);
        foreach ($this->breadcrumbs as $idx => $crumb) {
            $name = trim((string)($crumb['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $rawUrl = trim((string)($crumb['url'] ?? ''));
            $path = $rawUrl !== '' ? (string)(parse_url($rawUrl, PHP_URL_PATH) ?: '/') : '';
            $path = $path === '/' ? '/' : rtrim($path, '/');

            // Пропускаем дубликат Главной, если контроллер передал её вручную
            if ($path === '/' || mb_strtolower($name) === 'главная') {
                continue;
            }

            // Адаптация ссылок под выбранный Главный модуль с короткими URL
            if ($rootModule === 'blog') {
                if ($path === '/blog') {
                    continue; // Убираем лишний промежуточный уровень /blog
                }
                if (str_starts_with($path, '/blog/')) {
                    $path = substr($path, 5); // /blog/cat -> /cat
                }
            } elseif ($rootModule === 'reference') {
                if ($path === '/reference') {
                    continue; // Убираем лишний промежуточный уровень /reference
                }
                if (str_starts_with($path, '/reference/')) {
                    $path = substr($path, 10); // /reference/cat -> /cat
                }
                if (str_ends_with($path, '.html')) {
                    $path = substr($path, 0, -5);
                }
            }

            // Последний элемент цепочки всегда привязываем к реальному текущему URL страницы
            if ($idx === $total - 1) {
                $path = $this->currentPath;
            }

            $result[] = [
                'name' => $name,
                'url'  => $this->absoluteUrl($path),
                'path' => $path,
            ];
        }

        return count($result) > 1 ? $result : [];
    }

    /**
     * Генерирует аккуратный HTML-блок навигационных хлебных крошек для шаблона
     */
    public function renderBreadcrumbsHtml(): string
    {
        $items = $this->getNormalizedBreadcrumbs();
        if (empty($items)) {
            return '';
        }

        $esc = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $parts = [];
        $lastIdx = count($items) - 1;

        foreach ($items as $i => $item) {
            if ($i === $lastIdx) {
                $parts[] = '<span class="u38-crumb-current" aria-current="page">' . $esc($item['name']) . '</span>';
            } else {
                $parts[] = '<a href="' . $esc($item['path']) . '">' . $esc($item['name']) . '</a>';
            }
        }

        return '<nav class="u38-breadcrumbs" aria-label="Хлебные крошки">'
             . implode('<span class="u38-crumb-sep" aria-hidden="true">›</span>', $parts)
             . '</nav>';
    }

    public function addWebPage(
        string $title,
        string $description = '',
        string $type = 'WebPage',
        ?string $url = null
    ): self {
        $rootModule = $this->detectRootModule();
        if ($url !== null && ($rootModule !== 'none' || str_starts_with($url, '/blog/') || str_starts_with($url, '/reference/'))) {
            $pageUrl = $this->currentUrl;
        } else {
            $pageUrl = $url ? $this->absoluteUrl($url) : $this->currentUrl;
        }

        $node = [
            '@type'      => $type,
            '@id'        => $pageUrl . '#webpage',
            'url'        => $pageUrl,
            'name'       => $title,
            'isPartOf'   => ['@id' => $this->baseUrl . '/#website'],
            'inLanguage' => 'ru-RU',
        ];

        if ($description !== '') {
            $node['description'] = $description;
        }

        if (!empty($this->getNormalizedBreadcrumbs())) {
            $node['breadcrumb'] = ['@id' => $pageUrl . '#breadcrumb'];
        }

        return $this->addNode($node);
    }

    /**
     * @param array<string, mixed> $post
     * @param array<string, mixed>|null $category
     * @param array<string, mixed>|null $author
     * @param array<int, string> $tags
     */
    public function addBlogPosting(
        array $post,
        ?array $category = null,
        ?array $author = null,
        array $tags = [],
        int $commentCount = 0
    ): self {
        $postUrl = $this->currentUrl;

        $publishedIso = date(DATE_ATOM, strtotime((string)($post['published_at'] ?? 'now')));
        $modifiedIso = !empty($post['updated_at'])
            ? date(DATE_ATOM, strtotime((string)$post['updated_at']))
            : $publishedIso;

        $plainText = trim(preg_replace('/\s+/u', ' ', strip_tags((string)($post['content'] ?? ''))) ?? '');
        $wordCount = $plainText !== '' ? count(preg_split('/\s+/u', $plainText) ?: []) : 0;

        $description = trim((string)($post['description'] ?? ''));
        if ($description === '') {
            $excerpt = trim(strip_tags((string)($post['excerpt'] ?? '')));
            $description = $excerpt !== '' ? $excerpt : mb_substr($plainText, 0, 250);
        }

        $authorName = !empty($author['display_name'])
            ? (string)$author['display_name']
            : (!empty($author['username']) ? (string)$author['username'] : (string)($this->config['site_name'] ?? 'Редакция'));

        $articleNode = [
            '@type'            => 'BlogPosting',
            '@id'              => $postUrl . '#article',
            'mainEntityOfPage' => ['@id' => $postUrl . '#webpage'],
            'headline'         => (string)$post['title'],
            'description'      => $description,
            'datePublished'    => $publishedIso,
            'dateModified'     => $modifiedIso,
            'inLanguage'       => 'ru-RU',
            'author'           => [
                '@type' => 'Person',
                'name'  => $authorName,
            ],
            'publisher'        => ['@id' => $this->baseUrl . '/#organization'],
            'isPartOf'         => ['@id' => $postUrl . '#webpage'],
        ];

        if ($wordCount > 0) {
            $articleNode['wordCount'] = $wordCount;
        }
        if ($commentCount > 0) {
            $articleNode['commentCount'] = $commentCount;
        }
        if (!empty($category['title'])) {
            $articleNode['articleSection'] = (string)$category['title'];
        }
        if (!empty($tags)) {
            $articleNode['keywords'] = implode(', ', $tags);
        }
        if (!empty($post['cover'])) {
            $coverUrl = $this->absoluteUrl((string)$post['cover']);
            $imageObject = ['@type' => 'ImageObject', 'url' => $coverUrl];
            $localPath = rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? ''), '/') . '/' . ltrim((string)$post['cover'], '/');
            if (is_file($localPath)) {
                $size = @getimagesize($localPath);
                if (is_array($size) && !empty($size[0]) && !empty($size[1])) {
                    $imageObject['width'] = (int)$size[0];
                    $imageObject['height'] = (int)$size[1];
                }
            }
            $articleNode['image'] = $imageObject;
        }

        return $this->addNode($articleNode);
    }

    /**
     * @param array<int, array{question: string, answer: string}> $qaList
     */
    public function addFaq(array $qaList): self
    {
        $entities = [];
        foreach ($qaList as $item) {
            $q = trim((string)($item['question'] ?? ''));
            $a = trim((string)($item['answer'] ?? ''));
            if ($q !== '' && $a !== '') {
                $entities[] = [
                    '@type'          => 'Question',
                    'name'           => $q,
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a],
                ];
            }
        }
        if (!empty($entities)) {
            $this->addNode([
                '@type'      => 'FAQPage',
                '@id'        => $this->currentUrl . '#faq',
                'mainEntity' => $entities,
            ]);
        }
        return $this;
    }

    /**
     * @param array<int, array<string, mixed>> $extraNodes
     * @return array<int, array<string, mixed>>
     */
    public function buildGraph(array $extraNodes = []): array
    {
        $siteName = (string)($this->config['site_name'] ?? 'u38 CMS');
        $siteDesc = (string)($this->config['site_description'] ?? '');
        $orgType = (string)($this->config['schema_org_type'] ?? 'Organization');

        $publisherNode = [
            '@type' => in_array($orgType, ['Organization', 'Person'], true) ? $orgType : 'Organization',
            '@id'   => $this->baseUrl . '/#organization',
            'name'  => (string)($this->config['schema_org_name'] ?? $siteName),
            'url'   => $this->baseUrl . '/',
        ];

        if (!empty($this->config['schema_org_logo'])) {
            $logoUrl = $this->absoluteUrl((string)$this->config['schema_org_logo']);
            $publisherNode['logo'] = ['@type' => 'ImageObject', 'url' => $logoUrl];
            $publisherNode['image'] = $logoUrl;
        }

        if (!empty($this->config['schema_same_as']) && is_array($this->config['schema_same_as'])) {
            $sameAs = array_values(array_filter(array_map('trim', $this->config['schema_same_as'])));
            if (!empty($sameAs)) {
                $publisherNode['sameAs'] = $sameAs;
            }
        }

        $websiteNode = [
            '@type'           => 'WebSite',
            '@id'             => $this->baseUrl . '/#website',
            'url'             => $this->baseUrl . '/',
            'name'            => $siteName,
            'publisher'       => ['@id' => $this->baseUrl . '/#organization'],
            'inLanguage'      => 'ru-RU',
            'potentialAction' => [
                '@type'       => 'SearchAction',
                'target'      => [
                    '@type'       => 'EntryPoint',
                    'urlTemplate' => $this->baseUrl . '/search?q={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ];

        if ($siteDesc !== '') {
            $websiteNode['description'] = $siteDesc;
        }

        $graph = [$publisherNode, $websiteNode];

        $normalized = $this->getNormalizedBreadcrumbs();
        if (!empty($normalized)) {
            $itemList = [];
            $pos = 1;
            foreach ($normalized as $crumb) {
                $itemList[] = [
                    '@type'    => 'ListItem',
                    'position' => $pos++,
                    'name'     => $crumb['name'],
                    'item'     => $crumb['url'],
                ];
            }

            $graph[] = [
                '@type'           => 'BreadcrumbList',
                '@id'             => $this->currentUrl . '#breadcrumb',
                'itemListElement' => $itemList,
            ];
        }

        foreach (array_merge($this->nodes, $extraNodes) as $node) {
            if (!empty($node)) {
                $graph[] = $node;
            }
        }

        if ($this->events !== null) {
            $payload = (object)['graph' => $graph, 'schema' => $this];
            $this->events->dispatch('schema.build', $payload);
            $graph = $payload->graph;
        }

        return $graph;
    }

    public function render(array $extraNodes = []): string
    {
        $json = json_encode(
            [
                '@context' => 'https://schema.org',
                '@graph'   => $this->buildGraph($extraNodes),
            ],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG
        );

        return '<script type="application/ld+json">' . $json . '</script>';
    }

    private function detectRootModule(): string
    {
        $baseDir = defined('ROOT_DIR') ? ROOT_DIR : dirname(__DIR__, 2);
        $cfFile = $baseDir . '/config/features.php';
        if (is_file($cfFile)) {
            $cf = require $cfFile;
            if (is_array($cf)) {
                return (string)($cf['root_module'] ?? 'none');
            }
        }
        return 'none';
    }

    private function absoluteUrl(string $path): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        if ($path === '' || $path === '/') {
            return $this->baseUrl . '/';
        }
        return $this->baseUrl . '/' . ltrim($path, '/');
    }
}
