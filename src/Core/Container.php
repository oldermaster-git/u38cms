<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class Container
{
    private array $definitions = [];
    private array $instances = [];

    public function set(string $id, callable $factory): void
    {
        $this->definitions[$id] = $factory;
    }

    public function get(string $id): mixed
    {
        if (array_key_exists($id, $this->instances)) {
            return $this->instances[$id];
        }

        if (!isset($this->definitions[$id])) {
            throw new RuntimeException("Сервис не найден в контейнере: {$id}");
        }

        return $this->instances[$id] = ($this->definitions[$id])($this);
    }
}