<?php

declare(strict_types=1);

namespace App\Modules\Admin;

use App\Core\Auth;
use App\Core\View;
use App\Services\AuditService;
use App\Services\UpdateService;

class AdminUpdateController
{
    public function __construct(
        private Auth $auth,
        private View $view,
        private UpdateService $updater,
        private AuditService $audit
    ) {}

    public function index(): string
    {
        if (!$this->auth->check()) {
            header('Location: /admin/login');
            exit;
        }

        $force = isset($_GET['check']);
        $flash = $_SESSION['flash_update'] ?? null;
        unset($_SESSION['flash_update']);

        $release = null;
        try {
            $release = $this->updater->checkUpdate($force);
        } catch (\Throwable $e) {
            $flash = 'Ошибка проверки обновлений: ' . $e->getMessage();
        }

        return $this->view->render('admin/update', [
            'title'          => 'Обновление системы',
            'currentVersion' => $this->updater->currentVersion(),
            'release'        => $release,
            'csrf'           => $this->auth->csrfToken(),
            'flash'          => $flash,
            'isAdmin'         => $this->auth->isAdmin(),
            'customOverrides' => $this->updater->getCustomTemplateOverrides(),
        ], 'admin/layout');
    }

    public function install(): void
    {
        if (!$this->auth->check()) {
            header('Location: /admin/login');
            exit;
        }

        if (!$this->auth->verifyCsrf($_POST['_token'] ?? null)) {
            http_response_code(403);
            exit('CSRF token mismatch');
        }

        try {
            $release = $this->updater->checkUpdate(true);
            if ($release === null) {
                $_SESSION['flash_update'] = 'У вас уже установлена актуальная версия u38 CMS.';
                header('Location: /admin/modules');
                exit;
            }

            $migrationsCount = $this->updater->applyUpdate($release);
            $newVer = htmlspecialchars((string)$release['version']);

            $this->audit->log($this->auth->userId(), $this->auth->username(), 'system.update', "Обновление до v{$newVer}");

            $_SESSION['flash_update'] = "Система успешно обновлена до версии {$newVer}"
                . ($migrationsCount > 0 ? " (применено миграций БД: {$migrationsCount})." : '.');
        } catch (\Throwable $e) {
            $_SESSION['flash_update'] = 'Ошибка обновления: ' . $e->getMessage();
        }

        header('Location: /admin/modules');
        exit;
    }

    public function dismissTemplateNotice(): void
    {
        if (!$this->auth->check()) {
            header('Location: /admin/login');
            exit;
        }
        $noticeFile = dirname(__DIR__, 3) . '/storage/cache/template_audit_notice.json';
        if (is_file($noticeFile)) {
            @unlink($noticeFile);
        }
        $back = (string)($_SERVER['HTTP_REFERER'] ?? '/admin');
        header('Location: ' . $back);
        exit;
    }

    public function buildRelease(): void
    {
        $this->packArchive(false);
    }

    public function buildAps(): void
    {
        $this->packArchive(true);
    }

    public function runBuild(): void
    {
        if (!$this->auth->isAdmin()) {
            http_response_code(403);
            exit('Доступ разрешён только администратору');
        }

        if (!$this->auth->verifyCsrf($_POST['_token'] ?? $_POST['csrf'] ?? $_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            exit('CSRF token mismatch');
        }

        $rootDir = dirname(__DIR__, 3);
        $buildScript = $rootDir . '/build_modules.php';
        if (!is_file($buildScript)) {
            http_response_code(500);
            exit('Файл build_modules.php не найден в корне проекта.');
        }

        ob_start();
        require $buildScript;
        $buildOutput = (string)ob_get_clean();
        header('Content-Type: text/html; charset=utf-8');

        $_SESSION['u38_build_log'] = trim($buildOutput);
        $this->audit->log($this->auth->userId(), $this->auth->username(), 'system.modules_build', 'Сборка пакетов модулей (build_modules.php)');

        header('Location: /admin/update?built=1');
        exit;
    }

    private function packArchive(bool $isAps): void
    {
        if (!$this->auth->isAdmin()) {
            http_response_code(403);
            exit('Доступ разрешён только администратору');
        }

        if (!$this->auth->verifyCsrf($_POST['_token'] ?? null)) {
            http_response_code(403);
            exit('CSRF token mismatch');
        }

        $rootDir = dirname(__DIR__, 3);
        $buildScript = $rootDir . '/build.php';
        if (!is_file($buildScript)) {
            http_response_code(500);
            exit('Файл build.php не найден в корне проекта.');
        }

        ob_start();
        require $buildScript;
        ob_end_clean();

        $version = preg_replace('/[^0-9a-zA-Z._-]/', '', (string)$this->updater->currentVersion()) ?: '2.1.1';
        $downloadName = $isAps ? "u38-cms-{$version}.app.zip" : "u38-cms-{$version}.zip";
        $filePath = $rootDir . '/dist/' . $downloadName;

        if (!is_file($filePath)) {
            http_response_code(500);
            exit('Архив не был создан скриптом build.php.');
        }

        $action = $isAps ? 'system.aps_build' : 'system.release_build';
        $this->audit->log($this->auth->userId(), $this->auth->username(), $action, "Сборка и скачивание {$downloadName}");

        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $downloadName . '"');
        header('Content-Length: ' . (string)filesize($filePath));
        header('Cache-Control: no-store, no-cache, must-revalidate');

        readfile($filePath);
        exit;
    }
}
