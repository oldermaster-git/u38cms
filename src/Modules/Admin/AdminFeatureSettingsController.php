<?php
declare(strict_types=1);

namespace App\Modules\Admin;

use App\Core\Auth;
use App\Core\View;

final class AdminFeatureSettingsController
{
    private string $configFile;

    public function __construct(
        private readonly Auth $auth,
        private readonly View $view,
        string $rootDir
    ) {
        $this->configFile = $rootDir . '/config/features.php';
    }

    public function index(): string
    {
        if (!$this->auth->check()) {
            header('Location: /admin/login');
            exit;
        }

        $settings = $this->loadSettings();
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        return $this->view->render('admin/custom_features', [
            'title'    => 'Настройки комментариев и коротких URL',
            'settings' => $settings,
            'csrf'     => $this->auth->csrfToken(),
            'flash'    => $flash,
        ], 'admin/layout');
    }

    public function save(): void
    {
        if (!$this->auth->check()) {
            header('Location: /admin/login');
            exit;
        }
        if (!$this->auth->verifyCsrf($_POST['csrf'] ?? null)) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Ошибка безопасности (CSRF).'];
            header('Location: /admin/comments/settings');
            exit;
        }

        $allowedModules = ['blog', 'reference', 'photo', 'file', 'page'];
        $postedComments = is_array($_POST['comments'] ?? null) ? $_POST['comments'] : [];
        $commentsState = [];
        foreach ($allowedModules as $mod) {
            $commentsState[$mod] = !empty($postedComments[$mod]);
        }

        $rootModule = (string)($_POST['root_module'] ?? 'none');
        if (!in_array($rootModule, ['none', 'blog', 'reference'], true)) {
            $rootModule = 'none';
        }

        $export = "<?php\ndeclare(strict_types=1);\n\nreturn " . var_export([
            'comments_modules' => $commentsState,
            'root_module'      => $rootModule,
        ], true) . ";\n";

        file_put_contents($this->configFile, $export, LOCK_EX);
        if (function_exists('opcache_invalidate')) {
            opcache_invalidate($this->configFile, true);
        }

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Настройки комментариев и главного модуля сохранены!'];
        header('Location: /admin/comments/settings');
        exit;
    }

    private function loadSettings(): array
    {
        if (is_file($this->configFile)) {
            $data = require $this->configFile;
            if (is_array($data)) {
                return $data;
            }
        }
        return [
            'comments_modules' => ['blog' => true, 'reference' => true, 'photo' => true, 'file' => true, 'page' => false],
            'root_module'      => 'none',
        ];
    }
}
