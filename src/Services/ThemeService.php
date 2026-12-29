<?php
declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class ThemeService
{
    private string $templatesDir;
    private string $themesDir;

    public function __construct(private readonly string $rootDir)
    {
        $this->templatesDir = $this->rootDir . '/templates';
        $this->themesDir    = $this->templatesDir . '/themes';
    }

    public function getThemes(): array
    {
        if (!is_dir($this->themesDir)) {
            return [];
        }
        $list = [];
        foreach (scandir($this->themesDir) ?: [] as $name) {
            if ($name === '.' || $name === '..') continue;
            if (is_dir($this->themesDir . '/' . $name) && preg_match('/^[a-zA-Z0-9_-]+$/', $name)) {
                $list[] = $name;
            }
        }
        sort($list);
        return $list;
    }

    public function isValidThemeName(string $name): bool
    {
        return (bool)preg_match('/^[a-zA-Z0-9_-]{2,40}$/', $name);
    }

    public function cloneTheme(string $newName, string $source = 'default'): void
    {
        if (!$this->isValidThemeName($newName) || in_array($newName, ['admin', 'custom'], true)) {
            throw new RuntimeException('Недопустимое имя темы. Используйте латиницу, цифры, дефис или подчёркивание (2–40 символов).');
        }
        $dstDir = $this->themesDir . '/' . $newName;
        if (is_dir($dstDir)) {
            throw new RuntimeException("Тема «{$newName}» уже существует.");
        }
        mkdir($dstDir, 0755, true);
        file_put_contents($dstDir . '/index.html', "<!doctype html><title></title>\n");

        $srcDir = $this->themesDir . '/' . $source;
        if (is_dir($srcDir)) {
            $this->copyDir($srcDir, $dstDir);
        } elseif (is_file($this->templatesDir . '/layout.php')) {
            copy($this->templatesDir . '/layout.php', $dstDir . '/layout.php');
        }
    }

    public function getThemeFiles(string $theme): array
    {
        $dir = $this->themesDir . '/' . $theme;
        if (!is_dir($dir)) {
            return [];
        }
        $files = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isFile() && $f->getExtension() === 'php') {
                $files[] = str_replace('\\', '/', substr($f->getPathname(), strlen($dir) + 1));
            }
        }
        sort($files);
        return $files;
    }

    public function getBaseTemplates(): array
    {
        $files = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->templatesDir, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if (!$f->isFile() || $f->getExtension() !== 'php') continue;
            $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($this->templatesDir) + 1));
            if (str_starts_with($rel, 'admin/') || str_starts_with($rel, 'themes/') || str_starts_with($rel, 'custom/')) {
                continue;
            }
            $files[] = $rel;
        }
        sort($files);
        return $files;
    }

    public function overrideBaseFile(string $theme, string $relPath): void
    {
        $relPath = $this->sanitizeRelPath($relPath);
        $src = $this->templatesDir . '/' . $relPath;
        $dst = $this->themesDir . '/' . $theme . '/' . $relPath;
        if (!is_file($src)) {
            throw new RuntimeException('Исходный шаблон не найден.');
        }
        if (!is_dir(dirname($dst))) {
            mkdir(dirname($dst), 0755, true);
        }
        copy($src, $dst);
    }

    public function readThemeFile(string $theme, string $relPath): string
    {
        $relPath = $this->sanitizeRelPath($relPath);
        $path = $this->themesDir . '/' . $theme . '/' . $relPath;
        if (!is_file($path)) {
            throw new RuntimeException('Файл шаблона не найден в выбранной теме.');
        }
        return (string)file_get_contents($path);
    }

    public function saveThemeFile(string $theme, string $relPath, string $content): void
    {
        $relPath = $this->sanitizeRelPath($relPath);
        $path = $this->themesDir . '/' . $theme . '/' . $relPath;
        if (!is_file($path)) {
            throw new RuntimeException('Файл шаблона не найден.');
        }

        // Базовая проверка парности PHP-тегов и фигурных скобок перед сохранением
        $this->validatePhpSyntax($content);

        // Резервная копия перед сохранением
        $bakDir = $this->rootDir . '/storage/backups/themes_' . date('Ymd');
        if (!is_dir($bakDir)) {
            @mkdir($bakDir, 0755, true);
        }
        $safeName = $theme . '_' . str_replace('/', '_', $relPath) . '.' . date('His') . '.bak';
        @copy($path, $bakDir . '/' . $safeName);

        file_put_contents($path, $content, LOCK_EX);
    }

    private function sanitizeRelPath(string $relPath): string
    {
        $relPath = ltrim(str_replace('\\', '/', trim($relPath)), '/');
        if ($relPath === '' || str_contains($relPath, '..') || !str_ends_with($relPath, '.php')) {
            throw new RuntimeException('Недопустимый путь к файлу шаблона.');
        }
        return $relPath;
    }

    private function validatePhpSyntax(string $code): void
    {
        try {
            $tokens = token_get_all($code, TOKEN_PARSE);
        } catch (\ParseError $e) {
            throw new RuntimeException('Ошибка синтаксиса PHP (строка ' . $e->getLine() . '): ' . $e->getMessage());
        }
        $braces = 0;
        foreach ($tokens as $t) {
            if ($t === '{') $braces++;
            elseif ($t === '}') $braces--;
        }
        if ($braces !== 0) {
            throw new RuntimeException('Ошибка синтаксиса PHP: не совпадает количество открывающих и закрывающих фигурных скобок { }.');
        }
    }

    private function copyDir(string $src, string $dst): void
    {
        foreach (scandir($src) ?: [] as $item) {
            if ($item === '.' || $item === '..') continue;
            $s = $src . '/' . $item;
            $d = $dst . '/' . $item;
            if (is_dir($s)) {
                if (!is_dir($d)) mkdir($d, 0755, true);
                $this->copyDir($s, $d);
            } else {
                copy($s, $d);
            }
        }
    }
}