<?php

declare(strict_types=1);

/**
 * Контроллер генерации robots.txt и sitemap.xml с защитой от отсутствующих модулей и таблиц
 * Файл: src/Modules/Seo/SeoController.php
 */

namespace App\Modules\Seo;

use App\Core\Database;
use App\Services\ModuleManager;

final class SeoController
{
    public function __construct(
        private readonly Database $db
    ) {}

    public function robots(): string
    {
        header('Content-Type: text/plain; charset=utf-8');
        $baseUrl = $this->baseUrl();

        return implode("\n", array(
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /config',
            'Disallow: /src',
            'Disallow: /storage',
            'Disallow: /templates',
            '',
            'Sitemap: ' . $baseUrl . '/sitemap.xml',
        ));
    }

    public function sitemap(): string
    {
        header('Content-Type: application/xml; charset=utf-8');
        $baseUrl = $this->baseUrl();
        $today = date('Y-m-d');
        $urls = array();

        // 1. Статические страницы (ядро)
        try {
            $pages = $this->db->fetchAll('SELECT slug FROM {pages} WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');
            foreach ($pages as $page) {
                $slug = (string)$page['slug'];
                $loc = $slug === 'home' ? $baseUrl . '/' : $baseUrl . '/' . $slug;
                $urls[] = array('loc' => $loc, 'lastmod' => $today, 'priority' => $slug === 'home' ? '1.0' : '0.8');
            }
        } catch (\Throwable) {
        }

        // 2. Блог
        if (ModuleManager::active('blog')) {
            try {
                $urls[] = array('loc' => $baseUrl . '/blog', 'lastmod' => $today, 'priority' => '0.8');

                $cats = $this->db->fetchAll('SELECT slug FROM {blog_categories} ORDER BY sort_order ASC, id ASC');
                foreach ($cats as $cat) {
                    $urls[] = array('loc' => $baseUrl . '/blog/' . $cat['slug'], 'lastmod' => $today, 'priority' => '0.7');
                }

                $posts = $this->db->fetchAll(
                    'SELECT p.slug, p.published_at, c.slug AS cat_slug
                     FROM {blog_posts} p
                     JOIN {blog_categories} c ON c.id = p.category_id
                     WHERE p.is_active = 1
                     ORDER BY p.published_at DESC'
                );
                foreach ($posts as $post) {
                    $urls[] = array(
                        'loc'      => $baseUrl . '/blog/' . $post['slug'],
                        'lastmod'  => date('Y-m-d', strtotime((string)$post['published_at'])),
                        'priority' => '0.6',
                    );
                }
            } catch (\Throwable) {
            }
        }

        // 3. Конструктор типов контента (Новости и др.)
        if (ModuleManager::active('ctypes')) {
            try {
                $ctypes = $this->db->fetchAll('SELECT id, slug FROM {ctypes} WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');
                foreach ($ctypes as $ct) {
                    $ctSlug = (string)$ct['slug'];
                    $urls[] = array('loc' => $baseUrl . '/' . $ctSlug, 'lastmod' => $today, 'priority' => '0.8');

                    $items = $this->db->fetchAll(
                        'SELECT slug, published_at FROM {ctype_items} WHERE ctype_id = :cid AND is_active = 1 ORDER BY published_at DESC',
                        array('cid' => (int)$ct['id'])
                    );
                    foreach ($items as $it) {
                        $urls[] = array(
                            'loc'      => $baseUrl . '/' . $ctSlug . '/' . $it['slug'],
                            'lastmod'  => date('Y-m-d', strtotime((string)$it['published_at'])),
                            'priority' => '0.6',
                        );
                    }
                }
            } catch (\Throwable) {
            }
        }

        // 4. Справочник
        if (ModuleManager::active('reference')) {
            try {
                $refArts = $this->db->fetchAll('SELECT slug, published_at FROM {reference_articles} WHERE is_active = 1 ORDER BY published_at DESC LIMIT 5000');
                $urls[] = array('loc' => $baseUrl . '/reference', 'lastmod' => $today, 'priority' => '0.8');
                foreach ($refArts as $art) {
                    $urls[] = array(
                        'loc'      => $baseUrl . '/reference/' . $art['slug'] . '.html',
                        'lastmod'  => date('Y-m-d', strtotime((string)$art['published_at'])),
                        'priority' => '0.6',
                    );
                }
            } catch (\Throwable) {
            }
        }

        // 5. Фотоальбомы
        if (ModuleManager::active('albums')) {
            try {
                $albums = $this->db->fetchAll('SELECT slug FROM {albums} WHERE is_active = 1 ORDER BY sort_order ASC, id DESC');
                $urls[] = array('loc' => $baseUrl . '/albums', 'lastmod' => $today, 'priority' => '0.7');
                foreach ($albums as $alb) {
                    $urls[] = array('loc' => $baseUrl . '/albums/' . $alb['slug'], 'lastmod' => $today, 'priority' => '0.6');
                }
                $photos = $this->db->fetchAll('SELECT id, slug, created_at FROM {photos} WHERE is_active = 1 ORDER BY id DESC LIMIT 5000');
                foreach ($photos as $ph) {
                    $urls[] = array(
                        'loc'      => $baseUrl . '/photos/' . (int)$ph['id'] . '-' . $ph['slug'],
                        'lastmod'  => date('Y-m-d', strtotime((string)$ph['created_at'])),
                        'priority' => '0.5',
                    );
                }
            } catch (\Throwable) {
            }
        }

        // 6. Каталог файлов
        if (ModuleManager::active('files')) {
            try {
                $files = $this->db->fetchAll('SELECT id, slug, created_at FROM {files} WHERE is_active = 1 ORDER BY id DESC LIMIT 5000');
                $urls[] = array('loc' => $baseUrl . '/down', 'lastmod' => $today, 'priority' => '0.7');
                foreach ($files as $fl) {
                    $urls[] = array(
                        'loc'      => $baseUrl . '/down/' . ($fl['cat_slug'] ?? 'documents') . '/' . $fl['slug'],
                        'lastmod'  => date('Y-m-d', strtotime((string)$fl['created_at'])),
                        'priority' => '0.5',
                    );
                }
            } catch (\Throwable) {
            }
        }

        $ns = 'http://sitemaps.org' . '/schemas/sitemap/0.9';
        $xml = array('<?xml version="1.0" encoding="UTF-8"?>', '<urlset xmlns="' . $ns . '">');
        foreach ($urls as $u) {
            $xml[] = sprintf(
                '  <url><loc>%s</loc><lastmod>%s</lastmod><priority>%s</priority></url>',
                htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8'),
                $u['lastmod'],
                $u['priority']
            );
        }
        $xml[] = '</urlset>';

        return implode("\n", $xml);
    }

    private function baseUrl(): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host;
    }
}
