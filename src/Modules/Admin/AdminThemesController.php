<?php
declare(strict_types=1);

namespace App\Modules\Admin;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\View;
use App\Services\ThemeService;

final class AdminThemesController
{
    public function __construct(
        private readonly Auth $auth,
        private readonly View $view,
        private readonly Cache $cache,
        private readonly ThemeService $themes,
        private readonly array $config,
        private readonly string $configPath
    ) {}

    public function index(): string
    {
        $this->requireAuth();

        $allThemes = $this->themes->getThemes();
        $activeTheme = (string)($this->config['theme'] ?? '');
        $selectedTheme = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($_GET['theme'] ?? ''));

        if ($selectedTheme === '' || !in_array($selectedTheme, $allThemes, true)) {
            $selectedTheme = ($activeTheme !== '' && in_array($activeTheme, $allThemes, true))
                ? $activeTheme
                : ($allThemes[0] ?? 'default');
        }

        $themeFiles = $this->themes->getThemeFiles($selectedTheme);
        $selectedFile = (string)($_GET['file'] ?? ($themeFiles[0] ?? ''));
        $fileContent = '';
        $error = $_SESSION['theme_error'] ?? null;
        $flash = $_SESSION['theme_flash'] ?? null;
        unset($_SESSION['theme_error'], $_SESSION['theme_flash']);

        if ($selectedFile !== '' && in_array($selectedFile, $themeFiles, true)) {
            try {
                $fileContent = $this->themes->readThemeFile($selectedTheme, $selectedFile);
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }
        }

        return $this->view->render('admin/themes', [
            'title'         => 'Темы оформления',
            'csrf'          => $this->auth->csrfToken(),
            'themes'        => $allThemes,
            'activeTheme'   => $activeTheme,
            'selectedTheme' => $selectedTheme,
            'themeFiles'    => $themeFiles,
            'baseTemplates' => $this->themes->getBaseTemplates(),
            'selectedFile'  => $selectedFile,
            'fileContent'   => $fileContent,
            'flash'         => $flash,
            'error'         => $error,
        ], 'admin/layout');
    }

    public function create(): never
    {
        $this->verifyPost();
        $newName = trim((string)($_POST['new_theme'] ?? ''));
        $source  = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($_POST['source_theme'] ?? 'default')) ?: 'default';

        try {
            $this->themes->cloneTheme($newName, $source);
            $_SESSION['theme_flash'] = "Тема «{$newName}» успешно создана на основе «{$source}».";
            header('Location: /admin/themes?theme=' . urlencode($newName));
        } catch (\Throwable $e) {
            $_SESSION['theme_error'] = $e->getMessage();
            header('Location: /admin/themes');
        }
        exit;
    }

    public function activate(): never
    {
        $this->verifyPost();
        $theme = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($_POST['theme'] ?? ''));
        $updated = $this->config;
        $updated['theme'] = $theme;

        $exported = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($updated, true) . ";\n";
        file_put_contents($this->configPath, $exported, LOCK_EX);
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($this->configPath, true);
        }
        $this->cache->clear();

        $_SESSION['theme_flash'] = $theme !== ''
            ? "Активная тема переключена на «{$theme}»."
            : 'Включена стандартная базовая тема оформления.';
        header('Location: /admin/themes' . ($theme !== '' ? '?theme=' . urlencode($theme) : ''));
        exit;
    }

    public function override(): never
    {
        $this->verifyPost();
        $theme    = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($_POST['theme'] ?? ''));
        $baseFile = (string)($_POST['base_file'] ?? '');

        try {
            $this->themes->overrideBaseFile($theme, $baseFile);
            $_SESSION['theme_flash'] = "Шаблон «{$baseFile}» скопирован в тему «{$theme}» для редактирования.";
            header('Location: /admin/themes?theme=' . urlencode($theme) . '&file=' . urlencode($baseFile));
        } catch (\Throwable $e) {
            $_SESSION['theme_error'] = $e->getMessage();
            header('Location: /admin/themes?theme=' . urlencode($theme));
        }
        exit;
    }

    public function save(): never
    {
        $this->verifyPost();
        $theme   = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($_POST['theme'] ?? ''));
        $relFile = (string)($_POST['file'] ?? '');
        $content = (string)($_POST['content'] ?? '');

        try {
            $this->themes->saveThemeFile($theme, $relFile, $content);
            $this->cache->clear();
            $_SESSION['theme_flash'] = "Файл «{$relFile}» сохранён (создана резервная копия).";
        } catch (\Throwable $e) {
            $_SESSION['theme_error'] = $e->getMessage();
        }
        header('Location: /admin/themes?theme=' . urlencode($theme) . '&file=' . urlencode($relFile));
        exit;
    }

    private function verifyPost(): void
    {
        $this->requireAuth();
        if (!$this->auth->verifyCsrf($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Ошибка безопасности (CSRF).');
        }
    }

    private function requireAuth(): void
    {
        if (!$this->auth->check()) {
            header('Location: /admin/login');
            exit;
        }
    }
}