<?php
declare(strict_types=1);

/**
 * u38 CMS — Контроллер управления миграциями БД в админ-панели
 *
 * @package App\Modules\Admin
 * @file    src/Modules/Admin/AdminMigrationController.php
 */

namespace App\Modules\Admin;

use App\Core\Auth;
use App\Core\Migrator;
use App\Core\View;

class AdminMigrationController
{
    public function __construct(
        private Migrator $migrator,
        private View $view,
        private Auth $auth
    ) {}

    public function index(): string
    {
        return $this->view->render('admin/migrations', [
            'title'   => 'Миграции БД',
            'applied' => $this->migrator->getApplied(),
            'pending' => $this->migrator->getPending(),
            'csrf'    => $this->auth->csrfToken(),
            'flash'   => $_SESSION['flash_migrations'] ?? null,
        ], 'admin/layout');
    }

    public function up(): void
    {
        if (!$this->auth->verifyCsrf($_POST['_token'] ?? null)) {
            http_response_code(403);
            exit('CSRF token mismatch');
        }

        try {
            $executed = $this->migrator->migrate();
            $_SESSION['flash_migrations'] = $executed
            ? 'Структура БД обновлена. Применено файлов: ' . count($executed)
            : 'Новых обновлений структуры БД нет.';
        } catch (\Throwable $e) {
            $_SESSION['flash_migrations'] = 'Ошибка: ' . $e->getMessage();
        }

        header('Location: /admin/migrations');
        exit;
    }

    public function down(): void
    {
        if (!$this->auth->verifyCsrf($_POST['_token'] ?? null)) {
            http_response_code(403);
            exit('CSRF token mismatch');
        }

        try {
            $rolled = $this->migrator->rollback();
            $_SESSION['flash_migrations'] = $rolled
            ? 'Последнее обновление отменено. Откачено файлов: ' . count($rolled)
            : 'Нет применённых обновлений для отмены.';
        } catch (\Throwable $e) {
            $_SESSION['flash_migrations'] = 'Ошибка отката: ' . $e->getMessage();
        }

        header('Location: /admin/migrations');
        exit;
    }
        public function create(): void
    {
        if (!$this->auth->verifyCsrf($_POST['_token'] ?? null)) {
            http_response_code(403);
            exit('CSRF token mismatch');
        }

        try {
            $file = $this->migrator->create($_POST['name'] ?? '');
            $_SESSION['flash_migrations'] = "Создан файл: database/migrations/{$file}";
        } catch (\Throwable $e) {
            $_SESSION['flash_migrations'] = 'Ошибка: ' . $e->getMessage();
        }

        header('Location: /admin/migrations');
        exit;
    }
}