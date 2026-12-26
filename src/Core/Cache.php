<?php

declare(strict_types=1);

namespace App\Core;

final class Cache
{
    public function __construct(private readonly string $cacheDir)
    {
        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0755, true);
        }
    }

    public function get(string $key): ?string
    {
        $file = $this->filePath($key);
        if (!is_file($file)) {
            return null;
        }

        $raw = file_get_contents($file);
        if ($raw === false) {
            return null;
        }

        $data = @unserialize($raw);
        if (!is_array($data) || !isset($data['expires'], $data['value'])) {
            @unlink($file);
            return null;
        }

        if ($data['expires'] > 0 && $data['expires'] < time()) {
            @unlink($file);
            return null;
        }

        return (string) $data['value'];
    }

    public function set(string $key, string $value, int $ttl = 3600): void
    {
        $payload = serialize([
            'expires' => $ttl > 0 ? time() + $ttl : 0,
            'value'   => $value,
        ]);

        file_put_contents($this->filePath($key), $payload, LOCK_EX);
    }

    public function clear(): int
    {
        $count = 0;
        foreach (glob($this->cacheDir . '/*.cache') ?: [] as $file) {
            if (@unlink($file)) {
                $count++;
            }
        }
        return $count;
    }

    public function count(): int
    {
        return count(glob($this->cacheDir . '/*.cache') ?: []);
    }

    private function filePath(string $key): string
    {
        return $this->cacheDir . '/' . sha1($key) . '.cache';
    }
}
