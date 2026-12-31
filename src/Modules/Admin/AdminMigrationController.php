<?php
declare(strict_types=1);

namespace App\Modules\Admin;

use App\Core\Auth;
use App\Core\Migrator;
use App\Core\View;
use App\Services\SchemaAuditService;

class AdminMigrationController
{
    public function __construct(
        private Migrator $migrator,
        private View $view,
        private Auth $auth,
        private SchemaAuditService $schemaAudit
    ) {}

    public function index(): string
    {
        return $this->view->render('admin/migrations', [
            'title'       => 'Миграции и аудит БД',
            'applied'     => $this->migrator->getApplied(),
            'pending'     => $this->migrator->getPending(),
            'schemaAudit' => $this->schemaAudit->audit(),
            'csrf'        => $this->auth->csrfToken(),
            'flash'       => $_SESSION['flash_migrations'] ?? null,
        ], 'admin/layout');
    }

    public function cleanup(): void
    {
        if (!$this->auth->verifyCsrf($_POST['_token'] ?? null)) {
            http_response_code(403);
            exit('CSRF token mismatch');
        }

        $tables = is_array($_POST['drop_tables'] ?? null) ? $_POST['drop_tables'] : [];
        $cols = is_array($_POST['drop_columns'] ?? null) ? $_POST['drop_columns'] : [];

        try {
            $bak = $this->schemaAudit->cleanup($tables, $cols);
            $_SESSION['flash_migrations'] = $bak !== ''
                ? "Лишние элементы БД удалены. Страховочный дамп сохранён в {$bak}"
                : 'Ничего не выбрано для удаления.';
        } catch (\Throwable $e) {
            $_SESSION['flash_migrations'] = 'Ошибка очистки БД: ' . $e->getMessage();
        }

        header('Location: /admin/migrations');
        exit;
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
