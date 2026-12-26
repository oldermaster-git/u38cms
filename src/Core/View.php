<?php

declare(strict_types=1);

/**
 * u38 CMS — Нативный PHP-шаблонизатор с поддержкой layout, автоэкранирования $e(), миниатюр $thumb() и шорткодов
 *
 * @package App\Core
 * @file    src/Core/View.php
 */

namespace App\Core;

use RuntimeException;

final class View
{
    public function __construct(
        private readonly string $basePath,
        private readonly array $globals = []
    ) {}

    public function render(string $template, array $data = [], ?string $layout = 'layout'): string
    {
        $content = $this->renderFile($template, $data);

        if (
            $layout !== 'admin/layout'
            && !str_starts_with($template, 'admin/')
            && isset($this->globals['parseShortcodes'])
            && is_callable($this->globals['parseShortcodes'])
        ) {
            $content = ($this->globals['parseShortcodes'])($content);
        }

        if ($layout !== null) {
            return $this->renderFile($layout, array_merge($data, ['content' => $content]));
        }

        return $content;
    }

    private function renderFile(string $template, array $data): string
    {
        $file = $this->basePath . '/' . ltrim($template, '/') . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("Шаблон не найден: {$file}");
        }

        $e = static fn(?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $thumb = function (?string $url): string {
            $url = trim((string) $url);
            if ($url === '' || !str_starts_with($url, '/uploads/')) {
                return $url;
            }

            $info = pathinfo($url);
            if (empty($info['dirname']) || empty($info['filename']) || empty($info['extension'])) {
                return $url;
            }

            $thumbUrl = $info['dirname'] . '/' . $info['filename'] . '-thumb.' . $info['extension'];
            $fullPath = dirname($this->basePath) . $thumbUrl;

            return is_file($fullPath) ? $thumbUrl : $url;
        };

        extract(array_merge($this->globals, $data), EXTR_SKIP);

        ob_start();
        require $file;
        return (string) ob_get_clean();
    }
}
