<?php
declare(strict_types=1);

/**
 * u38 CMS — Обёртка над PDO с поддержкой автоподстановки префикса таблиц {table}
 *
 * @package App\Core
 * @file    src/Core/Database.php
 */

namespace App\Core;

use PDO;

final class Database
{
    private PDO $pdo;
    private string $prefix;

    public function __construct(array $config)
    {
        $this->prefix = $config['prefix'] ?? '';
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            $config['host'],
            $config['name'],
            $config['charset'] ?? 'utf8mb4'
        );

        $this->pdo = new PDO($dsn, $config['user'], $config['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }

    public function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->pdo->prepare($this->applyPrefix($sql));
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->pdo->prepare($this->applyPrefix($sql));
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function execute(string $sql, array $params = []): int
    {
        $stmt = $this->pdo->prepare($this->applyPrefix($sql));
        $stmt->execute($params);

        return $stmt->rowCount();
    }

    private function applyPrefix(string $sql): string
    {
        return preg_replace('/\{([a-zA-Z0-9_]+)\}/', $this->prefix . '$1', $sql) ?? $sql;
    }
}
