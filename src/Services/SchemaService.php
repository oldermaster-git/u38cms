<?php

declare(strict_types=1);

/**
 * Сервис генерации структурированных данных Schema.org (JSON-LD @graph)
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

    public function __construct(
        private array $config = [],
        private ?EventDispatcher $events = null
    ) {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $this->baseUrl = rtrim((string)($this->config['site_url'] ?? ($scheme . '://' . $host)), '/');

        $requestUri = (string)($_SERVER['REQUEST_URI'] ?? '/');
        $path = (string)(parse_url($requestUri, PHP_URL_PATH) ?: '/');
        $this->currentUrl = $this->baseUrl . ($path === '/' ? '/' : rtrim($path, '/'));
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
     * Добавляет произвольный узел в @graph
     *
     * @param array<string, mixed> $node
     */
    public function addNode(array $node): self
    {
        $this->nodes[] = $node;
        return $this;
    }

    /**
     * Задаёт цепочку хлебных крошек (Главная добавляется автоматически)
     *
     * @param array<int, array{name: string, url?: string}> $items
     */
    public function setBreadcrumbs(array $items): self
    {
        $this->breadcrumbs = $items;
        return $this;
    }

    /**
     * Добавляет разметку WebPage (или подтип: AboutPage, ContactPage, FAQPage, CollectionPage)
     */
    public function addWebPage(
        string $title,
        string $description = '',
        string $type = 'WebPage',
        ?string $url = null
    ): self {
        $pageUrl = $url ? $this->absoluteUrl($url) : $this->currentUrl;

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

        if (!empty($this->breadcrumbs)) {
            $node['breadcrumb'] = ['@id' => $pageUrl . '#breadcrumb'];
        }

        return $this->addNode($node);
    }
    /**
     * Добавляет разметку статьи блога (BlogPosting)
     *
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
        $catSlug = !empty($category['slug']) ? (string)$category['slug'] : 'uncategorized';
        $postUrl = $this->baseUrl . '/blog/' . rawurlencode($catSlug) . '/' . rawurlencode((string)$post['slug']);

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
            $imageObject = [
                '@type' => 'ImageObject',
                'url'   => $coverUrl,
            ];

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
     * Добавляет блок Вопрос-Ответ (FAQPage)
     *
     * @param array<int, array{question: string, answer: string}> $qaList
     */
    public function addFaq(array $qaList): self
    {
        $entities = [];
        foreach ($qaList as $item) {
            $q = trim((string)($item['question'] ?? ''));
            $a = trim((string)($item['answer'] ?? ''));
            if ($q === '' || $a === '') {
                continue;
            }
            $entities[] = [
                '@type'          => 'Question',
                'name'           => $q,
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text'  => $a,
                ],
            ];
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
     * Собирает итоговый массив @graph (совместимо со старым $schemaGraph)
     *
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
            $publisherNode['logo'] = [
                '@type' => 'ImageObject',
                'url'   => $logoUrl,
            ];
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

        if (!empty($this->breadcrumbs)) {
            $itemList = [
                [
                    '@type'    => 'ListItem',
                    'position' => 1,
                    'name'     => 'Главная',
                    'item'     => $this->baseUrl . '/',
                ],
            ];

            $pos = 2;
            foreach ($this->breadcrumbs as $crumb) {
                $entry = [
                    '@type'    => 'ListItem',
                    'position' => $pos++,
                    'name'     => (string)$crumb['name'],
                ];
                if (!empty($crumb['url'])) {
                    $entry['item'] = $this->absoluteUrl((string)$crumb['url']);
                }
                $itemList[] = $entry;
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

    /**
     * Возвращает готовый тег JSON-LD
     *
     * @param array<int, array<string, mixed>> $extraNodes
     */
    public function render(array $extraNodes = []): string
    {
        $json = json_encode(
            [
                '@context' => 'https://schema.org',
                '@graph'   => $this->buildGraph($extraNodes),
            ],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG
        );

        return '<script type="application/ld+json">' . $json . '<' . '/script>';
    }

    private function absoluteUrl(string $path): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return $this->baseUrl . '/' . ltrim($path, '/');
    }
}
