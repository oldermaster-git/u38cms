<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class SchemaAuditService
{
    public function __construct(
        private readonly Database $db,
        private readonly string $rootDir
    ) {}

    /**
     * Сравнивает реальную БД с эталонным install/schema.sql
     * @return array{extra_tables: array<int, array{name: string, short: string, rows: int}>, extra_columns: array<int, array{table: string, short_table: string, column: string, type: string}>}
     */
    public function audit(): array
    {
        $schemaFile = $this->rootDir . '/install/schema.sql';
        if (!is_file($schemaFile)) {
            return ['extra_tables' => [], 'extra_columns' => []];
        }

        $sql = (string)file_get_contents($schemaFile);
        $expected = $this->parseSchemaSql($sql);

        $cfgFile = $this->rootDir . '/config/config.php';
        $cfg = is_file($cfgFile) ? require $cfgFile : [];
        $prefix = (string)($cfg['db']['prefix'] ?? 'u38_');

        $rawTables = $this->db->fetchAll('SHOW TABLES');
        $actualTables = [];
        foreach ($rawTables as $row) {
            $firstVal = reset($row);
            if (is_string($firstVal) && $firstVal !== '') {
                $actualTables[] = $firstVal;
            }
        }

        $extraTables = [];
        $extraColumns = [];

        foreach ($actualTables as $fullTable) {
            if ($prefix !== '' && !str_starts_with($fullTable, $prefix)) {
                continue;
            }
            $shortName = $prefix !== '' ? substr($fullTable, strlen($prefix)) : $fullTable;

            if (!isset($expected[$shortName])) {
                $cnt = 0;
                try {
                    $cntRow = $this->db->fetchOne("SELECT COUNT(*) AS cnt FROM `{$fullTable}`");
                    $cnt = (int)($cntRow['cnt'] ?? 0);
                } catch (\Throwable) {
                }
                $extraTables[] = [
                    'name'  => $fullTable,
                    'short' => $shortName,
                    'rows'  => $cnt,
                ];
                continue;
            }

            // Проверяем колонки внутри штатной таблицы
            $cols = $this->db->fetchAll("SHOW COLUMNS FROM `{$fullTable}`");
            foreach ($cols as $colInfo) {
                $colName = (string)($colInfo['Field'] ?? '');
                if ($colName !== '' && !in_array($colName, $expected[$shortName], true)) {
                    $extraColumns[] = [
                        'table'       => $fullTable,
                        'short_table' => $shortName,
                        'column'      => $colName,
                        'type'        => (string)($colInfo['Type'] ?? ''),
                    ];
                }
            }
        }

        return [
            'extra_tables'  => $extraTables,
            'extra_columns' => $extraColumns,
        ];
    }

    /**
     * Делает бэкап и удаляет выбранные лишние таблицы и столбцы
     * @param array<int, string> $tablesToDrop
     * @param array<int, string> $columnsToDrop Формат "short_table.column"
     * @return string Путь к файлу бэкапа
     */
    public function cleanup(array $tablesToDrop, array $columnsToDrop): string
    {
        $audit = $this->audit();
        $allowedTables = array_column($audit['extra_tables'], 'short');
        $allowedCols = [];
        foreach ($audit['extra_columns'] as $ec) {
            $allowedCols[] = $ec['short_table'] . '.' . $ec['column'];
        }

        $validTables = array_values(array_intersect($tablesToDrop, $allowedTables));
        $validCols = array_values(array_intersect($columnsToDrop, $allowedCols));

        if (empty($validTables) && empty($validCols)) {
            return '';
        }

        $cfgFile = $this->rootDir . '/config/config.php';
        $cfg = is_file($cfgFile) ? require $cfgFile : [];
        $prefix = (string)($cfg['db']['prefix'] ?? 'u38_');

        // 1. Сохраняем страховочный SQL-дамп затрагиваемых таблиц перед удалением
        $bakDir = $this->rootDir . '/storage/backups';
        if (!is_dir($bakDir)) {
            @mkdir($bakDir, 0755, true);
        }
        $bakRel = 'storage/backups/db_cleanup_' . date('Ymd_His') . '.sql';
        $dump = ["-- Backup before DB schema cleanup (" . date('Y-m-d H:i:s') . ")\nSET FOREIGN_KEY_CHECKS=0;\n"];

        $tablesToDump = $validTables;
        foreach ($validCols as $tc) {
            [$t] = explode('.', $tc, 2);
            if (!in_array($t, $tablesToDump, true)) {
                $tablesToDump[] = $t;
            }
        }

        foreach ($tablesToDump as $shortT) {
            $fullT = $prefix . $shortT;
            $createRow = $this->db->fetchOne("SHOW CREATE TABLE `{$fullT}`");
            if (!empty($createRow['Create Table'])) {
                $dump[] = "\nDROP TABLE IF EXISTS `{$fullT}`;\n" . $createRow['Create Table'] . ";\n";
            }
            $rows = $this->db->fetchAll("SELECT * FROM `{$fullT}`");
            foreach ($rows as $r) {
                $vals = array_map(static function ($v): string {
                    if ($v === null) {
                        return 'NULL';
                    }
                    $escaped = str_replace(
                        ["\\", "\0", "\n", "\r", "'", '"', "\x1a"],
                        ["\\\\", "\\0", "\\n", "\\r", "\\'", '\\"', "\\Z"],
                        (string)$v
                    );
                    return "'" . $escaped . "'";
                }, array_values($r));
                $colsSql = implode('`, `', array_keys($r));
                $dump[] = "INSERT INTO `{$fullT}` (`{$colsSql}`) VALUES (" . implode(', ', $vals) . ");";
            }
        }
        file_put_contents($this->rootDir . '/' . $bakRel, implode("\n", $dump) . "\n");

        // 2. Удаляем выбранные лишние таблицы
        foreach ($validTables as $shortT) {
            $fullT = $prefix . $shortT;
            $this->db->execute("DROP TABLE IF EXISTS `{$fullT}`");
        }

        // 3. Удаляем выбранные лишние столбцы
        foreach ($validCols as $tc) {
            [$shortT, $col] = explode('.', $tc, 2);
            $fullT = $prefix . $shortT;
            $this->db->execute("ALTER TABLE `{$fullT}` DROP COLUMN `{$col}`");
        }

        return $bakRel;
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function parseSchemaSql(string $sql): array
    {
        $tables = [];
        if (preg_match_all('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?\{table\}([a-zA-Z0-9_]+)`?\s*\((.*?)\)\s*ENGINE=/is', $sql, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $tName = $m[1];
                $body = $m[2];
                $cols = [];
                foreach (explode("\n", $body) as $line) {
                    $line = trim($line);
                    if (preg_match('/^`([a-zA-Z0-9_]+)`\s+/i', $line, $cm)) {
                        $cols[] = $cm[1];
                    }
                }
                $tables[$tName] = $cols;
            }
        }
        return $tables;
    }
}
