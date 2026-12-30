<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Cache;
use App\Core\Database;
use App\Core\Migrator;
use RuntimeException;
use ZipArchive;

final class UpdateService
{
    private const MANIFEST_URL = 'https://u38.ru/dist/version.json';

    public function __construct(
        private Database $db,
        private Migrator $migrator,
        private Cache $cache,
        private string $rootDir
    ) {}

    public function currentVersion(): string
    {
        $file = $this->rootDir . '/core/version.php';
        return file_exists($file) ? (string)(require $file) : '1.0.0';
    }

    /**
     * Проверяет наличие новой версии на u38.ru (кэш в storage/cache на 6 часов)
     * @return array<string, mixed>|null
     */
    public function checkUpdate(bool $force = false): ?array
    {
        $cacheFile = $this->rootDir . '/storage/cache/update_manifest.json';

        if (!$force && file_exists($cacheFile) && (time() - filemtime($cacheFile)) < 21600) {
            $raw = (string)file_get_contents($cacheFile);
        } else {
            $ctx = stream_context_create([
                'http' => [
                    'timeout'    => 6,
                    'user_agent' => 'u38-CMS/' . $this->currentVersion(),
                ],
            ]);
            $raw = @file_get_contents(self::MANIFEST_URL, false, $ctx);
            if ($raw === false) {
                if ($force) {
                    throw new RuntimeException('Не удалось связаться с сервером обновлений.');
                }
                return null;
            }
        }

        $data = json_decode($raw, true);
        if (!is_array($data) || empty($data['version'])) {
            @unlink($cacheFile);
            if ($force) {
                throw new RuntimeException('Сервер обновлений вернул некорректный манифест (ожидался JSON).');
            }
            return null;
        }

        if ($force && is_dir(dirname($cacheFile))) {
            @file_put_contents($cacheFile, $raw);
        }

        return version_compare((string)$data['version'], $this->currentVersion(), '>') ? $data : null;
    }

    /**
     * Скачивает релиз, проверяет SHA-256, распаковывает файлы и накатывает миграции
     * @param array<string, mixed> $release
     * @return int Количество применённых файлов миграций БД
     */
    public function applyUpdate(array $release): int
    {
        $packageUrl  = (string)($release['package_url'] ?? '');
        $expectedSha = (string)($release['sha256'] ?? '');

        if ($packageUrl === '' || $expectedSha === '') {
            throw new RuntimeException('Некорректный манифест обновления.');
        }

        $ctx = stream_context_create(['http' => ['timeout' => 30]]);
        $zipData = @file_get_contents($packageUrl, false, $ctx);
        if ($zipData === false) {
            throw new RuntimeException('Не удалось скачать архив обновления с u38.ru.');
        }

        if (!hash_equals($expectedSha, hash('sha256', $zipData))) {
            throw new RuntimeException('Ошибка целостности: контрольная сумма SHA-256 не совпадает.');
        }

        $tmpDir = $this->rootDir . '/storage/cache';
        if (!is_dir($tmpDir)) {
            @mkdir($tmpDir, 0775, true);
        }
        $tmpZip = $tmpDir . '/u38_update_' . bin2hex(random_bytes(6)) . '.zip';
        file_put_contents($tmpZip, $zipData);

        $zip = new ZipArchive();
        if ($zip->open($tmpZip) !== true) {
            @unlink($tmpZip);
            throw new RuntimeException('Не удалось открыть ZIP-архив обновления.');
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = $zip->getNameIndex($i);
            if ($entry === false || str_contains($entry, '..')) {
                continue;
            }

            if (
                $entry === 'config/config.php' ||
                $entry === 'config/custom_routes.php' ||
                $entry === 'config/custom_services.php' ||
                $entry === 'install.php' ||
                $entry === 'cli-install.php' ||
                $entry === 'APP-META.xml' ||
                str_starts_with($entry, 'scripts/') ||
                $entry === 'public/install.php' ||
                str_starts_with($entry, 'templates/themes/') ||
                str_starts_with($entry, 'templates/custom/') ||
                str_starts_with($entry, 'uploads/') ||
                str_starts_with($entry, 'storage/') ||
                str_starts_with($entry, 'install/')
            ) {
                continue;
            }

            $targetPath = $this->rootDir . '/' . ltrim($entry, '/');
            if (str_ends_with($entry, '/')) {
                if (!is_dir($targetPath)) {
                    @mkdir($targetPath, 0755, true);
                }
                continue;
            }

            $parentDir = dirname($targetPath);
            if (!is_dir($parentDir)) {
                @mkdir($parentDir, 0755, true);
            }

            if (
                str_starts_with($entry, 'templates/') &&
                !str_starts_with($entry, 'templates/admin/') &&
                is_file($targetPath)
            ) {
                $bakPath = $this->rootDir . '/storage/backups/templates_' . date('Ymd_His') . '/' . substr($entry, 10);
                if (!is_dir(dirname($bakPath))) {
                    @mkdir(dirname($bakPath), 0755, true);
                }
                @copy($targetPath, $bakPath);
            }

            $stream = $zip->getStream($entry);
            if ($stream !== false) {
                file_put_contents($targetPath, stream_get_contents($stream));
                fclose($stream);
                @chmod($targetPath, 0644);
            }
        }

        $zip->close();
        @unlink($tmpZip);

        $executedMigrations = $this->migrator->migrate();

        if (!empty($release['sql']) && is_array($release['sql'])) {
            foreach ($release['sql'] as $rawSql) {
                $sql = $this->db->prefix((string)$rawSql);
                $this->db->pdo()->exec($sql);
            }
        }

        $this->cache->clear();

        return count($executedMigrations);
    }
}
