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
    private const MANIFEST_URL = 'https://' . 'u38.ru/dist/version.json';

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
     * Возвращает список всех пользовательских переопределённых шаблонов (в темах != default и в templates/custom/)
     * @return array<int, array{rel: string, custom_path: string}>
     */
    public function getCustomTemplateOverrides(): array
    {
        $overrides = [];
        $tplDir = $this->rootDir . '/templates';

        // 1. Проверяем templates/custom/
        $customDir = $tplDir . '/custom';
        if (is_dir($customDir)) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($customDir, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if ($f->isFile() && $f->getExtension() === 'php') {
                    $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($customDir) + 1));
                    $overrides[] = [
                        'rel'         => $rel,
                        'custom_path' => 'templates/custom/' . $rel,
                    ];
                }
            }
        }

        // 2. Проверяем пользовательские темы в templates/themes/* (кроме default)
        $themesDir = $tplDir . '/themes';
        if (is_dir($themesDir)) {
            foreach (scandir($themesDir) ?: [] as $themeName) {
                if ($themeName === '.' || $themeName === '..' || $themeName === 'default') {
                    continue;
                }
                $tPath = $themesDir . '/' . $themeName;
                if (!is_dir($tPath)) {
                    continue;
                }
                $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($tPath, \FilesystemIterator::SKIP_DOTS));
                foreach ($it as $f) {
                    if ($f->isFile() && $f->getExtension() === 'php') {
                        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($tPath) + 1));
                        $overrides[] = [
                            'rel'         => $rel,
                            'custom_path' => 'templates/themes/' . $themeName . '/' . $rel,
                        ];
                    }
                }
            }
        }

        return $overrides;
    }

    /**
     * Считает текущие хеши базовых шаблонов на диске до обновления
     * @return array<string, string>
     */
    private function collectCurrentBaseTemplateHashes(): array
    {
        $hashes = [];
        $tplBase = $this->rootDir . '/templates';
        if (!is_dir($tplBase)) {
            return $hashes;
        }
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($tplBase, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if (!$f->isFile() || $f->getExtension() !== 'php') continue;
            $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($tplBase) + 1));
            if (str_starts_with($rel, 'admin/') || str_starts_with($rel, 'themes/') || str_starts_with($rel, 'custom/')) {
                continue;
            }
            $hashes[$rel] = (string)hash_file('sha256', $f->getPathname());
        }
        return $hashes;
    }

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

    public function applyUpdate(array $release): int
    {
        $oldVersion = $this->currentVersion();
        $oldHashes  = $this->collectCurrentBaseTemplateHashes();
        $overrides  = $this->getCustomTemplateOverrides();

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
                $entry === 'config/features.php' ||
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

        $this->auditTemplatesAfterUpdate($oldVersion, (string)$release['version'], $oldHashes, $overrides);

        return count($executedMigrations);
    }

    /**
     * @param array<string, string> $oldHashes
     * @param array<int, array{rel: string, custom_path: string}> $overrides
     */
    private function auditTemplatesAfterUpdate(string $oldVer, string $newVer, array $oldHashes, array $overrides): void
    {
        $newHashes = $this->collectCurrentBaseTemplateHashes();
        $changedBase = [];

        foreach ($newHashes as $rel => $newHash) {
            if (!isset($oldHashes[$rel]) || $oldHashes[$rel] !== $newHash) {
                $changedBase[] = $rel;
            }
        }

        $affectedCustom = [];
        foreach ($overrides as $ov) {
            if (in_array($ov['rel'], $changedBase, true)) {
                $affectedCustom[] = $ov;
            }
        }

        if (!empty($changedBase) || !empty($affectedCustom)) {
            $logDir = $this->rootDir . '/storage/logs';
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0755, true);
            }
            $logFile = $logDir . '/template_updates.md';
            $lines = [
                "## Обновление v{$oldVer} -> v{$newVer} (" . date('Y-m-d H:i:s') . ")",
                "",
            ];

            if (!empty($affectedCustom)) {
                $lines[] = "### ⚠️ ТРЕБУЕТСЯ ПРОВЕРКА ВАШИХ КАСТОМНЫХ ШАБЛОНОВ:";
                foreach ($affectedCustom as $item) {
                    $lines[] = "- Ваш файл: `{$item['custom_path']}` (изменился базовый шаблон `templates/{$item['rel']}`)";
                }
                $lines[] = "";
            }

            if (!empty($changedBase)) {
                $lines[] = "### Изменившиеся базовые шаблоны в ядре:";
                foreach ($changedBase as $b) {
                    $lines[] = "- `templates/{$b}`";
                }
                $lines[] = "";
            }

            $lines[] = "---\n";
            @file_put_contents($logFile, implode("\n", $lines), FILE_APPEND | LOCK_EX);
        }

        if (!empty($affectedCustom)) {
            $noticeFile = $this->rootDir . '/storage/cache/template_audit_notice.json';
            $payload = [
                'from'     => $oldVer,
                'to'       => $newVer,
                'date'     => date('d.m.Y H:i'),
                'affected' => $affectedCustom,
                'log_file' => 'storage/logs/template_updates.md',
            ];
            @file_put_contents($noticeFile, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        }
    }
}
