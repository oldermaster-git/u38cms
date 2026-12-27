<?php

declare(strict_types=1);

namespace App\Modules\Admin;

use App\Core\Auth;
use App\Core\View;
use App\Services\AuditService;
use App\Services\ModuleManager;
use App\Services\UpdateService;

final class AdminModulesController
{
    public function __construct(
        private readonly Auth $auth,
        private readonly View $view,
        private readonly ModuleManager $modules,
        private readonly AuditService $audit,
        private readonly UpdateService $updater
    ) {}

    public function index(): string
    {
        if (!$this->auth->check()) {
            header('Location: /admin/login');
            exit;
        }

        $force = isset($_GET['refresh']);
        $flash = $_SESSION['flash_modules'] ?? ($_SESSION['flash_update'] ?? null);
        unset($_SESSION['flash_modules'], $_SESSION['flash_update']);

        return $this->view->render('admin/modules', [
            'title'          => 'Модули и обновления',
            'installed'      => $this->modules->getInstalledModules(),
            'remote'         => $this->modules->fetchRemoteCatalog($force),
            'currentVersion' => $this->updater->currentVersion(),
            'coreRelease'    => (function () use ($force, &$flash) { try { return $this->updater->checkUpdate($force); } catch (\Throwable $e) { $flash = 'Ошибка проверки обновлений: ' . $e->getMessage(); return null; } })(),
            'csrfToken'      => $this->auth->csrfToken(),
            'flash'          => $flash,
        ], 'admin/layout');
    }

    public function toggle(): void
    {
        if (!$this->auth->check()) {
            header('Location: /admin/login');
            exit;
        }
        if (!$this->auth->verifyCsrf((string)($_POST['csrf_token'] ?? ''))) {
            http_response_code(403);
            exit('Ошибка проверки CSRF-токена');
        }

        $key = (string)($_POST['key'] ?? '');
        $enable = ((string)($_POST['enable'] ?? '0')) === '1';

        try {
            $this->modules->setEnabled($key, $enable);
            $actionText = $enable ? 'включён' : 'отключён';
            $this->audit->log($this->auth->userId(), $this->auth->username(), 'module.toggle', "Модуль {$key} {$actionText}");
            $_SESSION['flash_modules'] = "Модуль «{$key}» успешно {$actionText}.";
        } catch (\Throwable $e) {
            $_SESSION['flash_modules'] = 'Ошибка: ' . $e->getMessage();
        }

        header('Location: /admin/modules');
        exit;
    }

    public function install(): void
    {
        if (!$this->auth->isAdmin()) {
            http_response_code(403);
            exit('Установка модулей разрешена только администратору');
        }
        if (!$this->auth->verifyCsrf((string)($_POST['csrf_token'] ?? ''))) {
            http_response_code(403);
            exit('Ошибка проверки CSRF-токена');
        }

        $key = (string)($_POST['key'] ?? '');

        try {
            $title = $this->modules->installFromRemote($key);
            $this->audit->log($this->auth->userId(), $this->auth->username(), 'module.install', "Установлен модуль {$key}");
            $_SESSION['flash_modules'] = "Модуль «{$title}» успешно загружен с u38.ru и активирован.";
        } catch (\Throwable $e) {
            $_SESSION['flash_modules'] = 'Ошибка установки модуля: ' . $e->getMessage();
        }

        header('Location: /admin/modules');
        exit;
    }

    public function delete(): void
    {
        if (!$this->auth->isAdmin()) {
            http_response_code(403);
            exit('Удаление модулей разрешено только администратору');
        }
        if (!$this->auth->verifyCsrf((string)($_POST['csrf_token'] ?? ''))) {
            http_response_code(403);
            exit('Ошибка проверки CSRF-токена');
        }

        $key = (string)($_POST['key'] ?? '');
        $dropTables = ((string)($_POST['drop_tables'] ?? '0')) === '1';

        try {
            $this->modules->uninstall($key, $dropTables);
            $this->audit->log(
                $this->auth->userId(),
                $this->auth->username(),
                'module.delete',
                "Удалён модуль {$key}" . ($dropTables ? ' (с таблицами БД)' : '')
            );
            $_SESSION['flash_modules'] = "Модуль «{$key}» полностью удалён с сервера."
                . ($dropTables ? ' Таблицы БД также очищены.' : ' Данные в БД сохранены.');
        } catch (\Throwable $e) {
            $_SESSION['flash_modules'] = 'Ошибка удаления модуля: ' . $e->getMessage();
        }

        header('Location: /admin/modules');
        exit;
    }
}
