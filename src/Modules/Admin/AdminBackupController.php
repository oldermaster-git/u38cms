<?php

declare(strict_types=1);

/**
 * Контроллер резервного копирования и восстановления базы данных u38 CMS
 * Файл: src/Modules/Admin/AdminBackupController.php
 */

namespace App\Modules\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use PDO;
use RuntimeException;

final class AdminBackupController
{
    private readonly string $backupDir;

    public function __construct(
        private readonly Auth $auth,
        private readonly Database $db,
        private readonly View $view,
        string $rootDir
    ) {
        $this->backupDir = $rootDir . '/storage/backups';
    }

    public function index(): string
    {
        $this->requireAuth();
        $this->ensureBackupDir();

        return $this->view->render('admin/backups', [
            'title'   => 'Резервное копирование БД',
            'backups' => $this->listBackups(),
            'csrf'    => $this->auth->csrfToken(),
            'notice'  => $_GET['msg'] ?? null,
        ], 'admin/layout');
    }

    public function create(): void
    {
        $this->requireAuth();
        $this->checkCsrf();
        $this->ensureBackupDir();

        $sql = $this->buildSqlDump();
        $filename = 'u38_backup_' . date('Y-m-d_H-i-s') . '.sql';
        file_put_contents($this->backupDir . '/' . $filename, $sql);

        header('Location: /admin/backups?msg=' . urlencode('Резервная копия создана: ' . $filename));
        exit;
    }

    public function download(): void
    {
        $this->requireAuth();
        $file = $this->resolveBackupPath((string)($_GET['file'] ?? ''));

        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . basename($file) . '"');
        header('Content-Length: ' . (string)filesize($file));
        readfile($file);
        exit;
    }

    public function restore(): void
    {
        $this->requireAuth();
        $this->checkCsrf();

        $sql = '';
        if (!empty($_FILES['sql_file']['tmp_name']) && is_uploaded_file($_FILES['sql_file']['tmp_name'])) {
            $sql = (string)file_get_contents($_FILES['sql_file']['tmp_name']);
        } elseif (!empty($_POST['file'])) {
            $file = $this->resolveBackupPath((string)$_POST['file']);
            $sql = (string)file_get_contents($file);
        }

        if (trim($sql) === '') {
            header('Location: /admin/backups?msg=' . urlencode('Файл дампа пуст или не выбран'));
            exit;
        }

        $this->executeSqlDump($sql);

        header('Location: /admin/backups?msg=' . urlencode('База данных успешно восстановлена из дампа'));
        exit;
    }

    public function delete(): void
    {
        $this->requireAuth();
        $this->checkCsrf();

        $file = $this->resolveBackupPath((string)($_POST['file'] ?? ''));
        @unlink($file);

        header('Location: /admin/backups?msg=' . urlencode('Резервная копия удалена'));
        exit;
    }

    private function buildSqlDump(): string
    {
        $pdo = $this->getPdo();
        $tables = $pdo->query("SHOW TABLES LIKE 'u38\\_%'")->fetchAll(PDO::FETCH_COLUMN);

        $out = [
            '-- u38 CMS Database Backup',
            '-- Created: ' . date('Y-m-d H:i:s'),
            'SET NAMES utf8mb4;',
            'SET FOREIGN_KEY_CHECKS = 0;',
            '',
        ];

        foreach ($tables as $table) {
            $tableName = (string)$table;
            $createRow = $pdo->query("SHOW CREATE TABLE `{$tableName}`")->fetch(PDO::FETCH_ASSOC);
            $createSql = (string)($createRow['Create Table'] ?? '');

            $out[] = "DROP TABLE IF EXISTS `{$tableName}`;";
            $out[] = $createSql . ';';
            $out[] = '';

            $rows = $pdo->query("SELECT * FROM `{$tableName}`")->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($rows)) {
                $cols = array_map(static fn(string $c): string => "`{$c}`", array_keys($rows[0]));
                $colList = implode(', ', $cols);

                foreach ($rows as $row) {
                    $vals = [];
                    foreach ($row as $val) {
                        $vals[] = $val === null ? 'NULL' : $pdo->quote((string)$val);
                    }
                    $out[] = "INSERT INTO `{$tableName}` ({$colList}) VALUES (" . implode(', ', $vals) . ');';
                }
                $out[] = '';
            }
        }

        $out[] = 'SET FOREIGN_KEY_CHECKS = 1;';

        return implode("\n", $out) . "\n";
    }

    private function executeSqlDump(string $sql): void
    {
        $pdo = $this->getPdo();
        $lines = preg_split('/\R/', $sql) ?: [];
        $buffer = '';

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '--')) {
                continue;
            }
            $buffer .= $line . "\n";
            if (str_ends_with($trimmed, ';')) {
                $pdo->exec($buffer);
                $buffer = '';
            }
        }
    }

    private function getPdo(): PDO
    {
        $ref = new \ReflectionObject($this->db);
        foreach ($ref->getProperties() as $prop) {
            $prop->setAccessible(true);
            $val = $prop->getValue($this->db);
            if ($val instanceof PDO) {
                return $val;
            }
        }
        throw new RuntimeException('Не удалось получить экземпляр PDO из Database');
    }

    /**
     * @return array<int, array{name: string, size: int, mtime: int}>
     */
    private function listBackups(): array
    {
        $items = [];
        foreach (glob($this->backupDir . '/*.sql') ?: [] as $path) {
            if (is_file($path)) {
                $items[] = [
                    'name'  => basename($path),
                    'size'  => (int)filesize($path),
                    'mtime' => (int)filemtime($path),
                ];
            }
        }
        usort($items, static fn(array $a, array $b): int => $b['mtime'] <=> $a['mtime']);
        return $items;
    }

    private function resolveBackupPath(string $filename): string
    {
        $clean = basename($filename);
        if ($clean === '' || !str_ends_with($clean, '.sql')) {
            throw new RuntimeException('Некорректное имя файла резервной копии');
        }
        $full = realpath($this->backupDir . '/' . $clean);
        $root = realpath($this->backupDir);
        if ($full === false || $root === false || !str_starts_with($full, $root . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Файл резервной копии не найден');
        }
        return $full;
    }

    private function ensureBackupDir(): void
    {
        if (!is_dir($this->backupDir)) {
            mkdir($this->backupDir, 0755, true);
        }
        $htaccess = $this->backupDir . '/.htaccess';
        if (!is_file($htaccess)) {
            file_put_contents($htaccess, "Deny from all\n");
        }
    }

    private function requireAuth(): void
    {
        if (!$this->auth->check()) {
            header('Location: /admin/login');
            exit;
        }
    }

    private function checkCsrf(): void
    {
        if (!$this->auth->verifyCsrf($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Ошибка безопасности (CSRF).');
        }
    }
}
