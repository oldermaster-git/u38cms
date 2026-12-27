<?php
declare(strict_types=1);

/**
 * u38 CMS — Ядро системы миграций базы данных
 *
 * @package App\Core
 * @file    src/Core/Migrator.php
 */

namespace App\Core;

class Migrator
{
    public function __construct(
        private Database $db,
        private string $migrationsPath
    ) {
        $this->ensureTable();
    }

    private function ensureTable(): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS {migrations} (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            migration VARCHAR(190) NOT NULL UNIQUE,
            batch INT UNSIGNED NOT NULL,
            executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $this->db->execute($sql);
    }

    public function getApplied(): array
    {
        $rows = $this->db->fetchAll("SELECT migration FROM {migrations} ORDER BY id ASC");
        return array_column($rows, 'migration');
    }

    public function getPending(): array
    {
        if (!is_dir($this->migrationsPath)) {
            return [];
        }
        $files = glob($this->migrationsPath . '/*.php') ?: [];
        sort($files);
        $applied = $this->getApplied();

        return array_values(array_filter(
            array_map(fn($f) => basename($f, '.php'), $files),
            fn($name) => !in_array($name, $applied, true)
        ));
    }

        public function migrate(): array
    {
        $pending = $this->getPending();
        if (empty($pending)) {
            return [];
        }

        $batch = (int)($this->db->fetchOne("SELECT MAX(batch) as b FROM {migrations}")['b'] ?? 0) + 1;
        $executed = [];

        foreach ($pending as $name) {
            $instance = require $this->migrationsPath . '/' . $name . '.php';
            try {
                $instance->up($this->db);
            } catch (\Throwable $e) {
                $msg = $e->getMessage();
                if (
                    !str_contains($msg, '1050') &&
                    !str_contains($msg, '1060') &&
                    !str_contains($msg, '1061') &&
                    !str_contains($msg, 'already exists') &&
                    !str_contains($msg, 'Duplicate')
                ) {
                    throw $e;
                }
            }

            $this->db->execute(
                "INSERT INTO {migrations} (migration, batch) VALUES (:m, :b)",
                ['m' => $name, 'b' => $batch]
            );
            $executed[] = $name;
        }

        return $executed;
    }

    public function rollback(): array
    {
        $lastBatch = (int)($this->db->fetchOne("SELECT MAX(batch) as b FROM {migrations}")['b'] ?? 0);
        if ($lastBatch === 0) {
            return [];
        }

        $rows = $this->db->fetchAll(
            "SELECT migration FROM {migrations} WHERE batch = :b ORDER BY id DESC",
            ['b' => $lastBatch]
        );

        $rolledBack = [];
        foreach ($rows as $row) {
            $name = $row['migration'];
            $file = $this->migrationsPath . '/' . $name . '.php';
            if (file_exists($file)) {
                $instance = require $file;
                $instance->down($this->db);
            }
            $this->db->execute("DELETE FROM {migrations} WHERE migration = :m", ['m' => $name]);
            $rolledBack[] = $name;
        }

        return $rolledBack;
    }
    public function create(string $name): string
    {
        $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '_', $name) ?? '', '_'));
        if ($slug === '') {
            throw new \InvalidArgumentException('Укажите название обновления (латиницей).');
        }

        if (!is_dir($this->migrationsPath)) {
            mkdir($this->migrationsPath, 0755, true);
        }

        $filename = date('Y_m_d_His') . '_' . $slug . '.php';
        $stub = implode("\n", [
            '<?php',
            'declare(strict_types=1);',
            '',
            'use App\Core\Database;',
            '',
            'return new class {',
            '    public function up(Database $db): void',
            '    {',
            '        // SQL-запрос для применения изменений',
            '    }',
            '',
            '    public function down(Database $db): void',
            '    {',
            '        // SQL-запрос для отмены изменений',
            '    }',
            '};',
            '',
        ]);
        file_put_contents($this->migrationsPath . '/' . $filename, $stub . "\n");
        return $filename;
    }
}
