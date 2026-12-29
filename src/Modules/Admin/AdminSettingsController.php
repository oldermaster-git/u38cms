<?php

declare(strict_types=1);

/**
 * Контроллер общих настроек сайта, безопасности, уведомлений и Schema.org
 * Путь: src/Modules/Admin/AdminSettingsController.php
 */

namespace App\Modules\Admin;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\View;
use App\Services\NotificationService;

final class AdminSettingsController
{
    public function __construct(
        private readonly Auth $auth,
        private readonly View $view,
        private readonly Cache $cache,
        private readonly array $config,
        private readonly string $configPath
    ) {}

    public function index(): string
    {
        $this->requireAuth();

        return $this->view->render('admin/settings', [
            'title'      => 'Настройки сайта',
            'csrf'       => $this->auth->csrfToken(),
            'config'     => $this->config,
            'cacheCount' => $this->cache->count(),
            'success'    => $_GET['saved'] ?? null,
            'error'      => null,
        ], 'admin/layout');
    }

    public function save(): string
    {
        $this->requireAuth();

        if (!$this->auth->verifyCsrf($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Ошибка безопасности (CSRF).');
        }

        $siteName = trim((string) ($_POST['site_name'] ?? ''));
        $siteDesc = trim((string) ($_POST['site_description'] ?? ''));
        $login    = trim((string) ($_POST['login'] ?? ''));
        $newPass  = (string) ($_POST['new_password'] ?? '');
        $confirm  = (string) ($_POST['confirm_password'] ?? '');

        if ($siteName === '' || $login === '') {
            return $this->renderError('Название сайта и логин не могут быть пустыми.');
        }

        if ($newPass !== '' && $newPass !== $confirm) {
            return $this->renderError('Новый пароль и его подтверждение не совпадают.');
        }

        if ($newPass !== '' && mb_strlen($newPass) < 6) {
            return $this->renderError('Пароль должен содержать минимум 6 символов.');
        }

        $spamWordsRaw = trim((string) ($_POST['spam_words'] ?? ''));
        $spamIpsRaw   = trim((string) ($_POST['spam_ips'] ?? ''));

        $spamWords = array_values(array_unique(array_filter(
            array_map('trim', preg_split('/[\r\n,]+/', $spamWordsRaw) ?: []),
            static fn(string $v): bool => $v !== ''
        )));

        $spamIps = array_values(array_unique(array_filter(
            array_map('trim', preg_split('/[\r\n,]+/', $spamIpsRaw) ?: []),
            static fn(string $v): bool => $v !== ''
        )));

        $schemaOrgType = in_array($_POST['schema_org_type'] ?? 'Organization', ['Organization', 'Person'], true)
            ? (string) $_POST['schema_org_type']
            : 'Organization';
        $schemaOrgName = trim((string) ($_POST['schema_org_name'] ?? ''));
        $schemaOrgLogo = trim((string) ($_POST['schema_org_logo'] ?? ''));
        $sameAsRaw     = trim((string) ($_POST['schema_same_as'] ?? ''));
        $schemaSameAs  = array_values(array_unique(array_filter(
            array_map('trim', preg_split('/[\r\n]+/', $sameAsRaw) ?: []),
            static fn(string $v): bool => $v !== ''
        )));

        $updated = $this->config;
        $themeRaw = preg_replace('/[^a-zA-Z0-9_-]/', '', trim((string) ($_POST['theme'] ?? '')));
        $updated['theme'] = $themeRaw;

        $updated['site_name']        = $siteName;
        $updated['site_description'] = $siteDesc;
        $updated['schema_org_type']  = $schemaOrgType;
        $updated['schema_org_name']  = $schemaOrgName !== '' ? $schemaOrgName : $siteName;
        $updated['schema_org_logo']  = $schemaOrgLogo;
        $updated['schema_same_as']   = $schemaSameAs;

        $updated['maintenance'] = [
            'enabled' => isset($_POST['maintenance_enabled']) ? 1 : 0,
            'message' => trim((string) ($_POST['maintenance_message'] ?? '')),
            'key'     => trim((string) ($_POST['maintenance_key'] ?? '')),
        ];

        $updated['admin']['login'] = $login;
        $updated['antispam'] = [
            'words' => $spamWords,
            'ips'   => $spamIps,
        ];

        $updated['notifications'] = [
            'on_comment'      => isset($_POST['notify_on_comment']) ? 1 : 0,
            'on_feedback'     => isset($_POST['notify_on_feedback']) ? 1 : 0,
            'email_enabled'   => isset($_POST['notify_email_enabled']) ? 1 : 0,
            'email_to'        => trim((string) ($_POST['notify_email_to'] ?? '')),
            'email_mode'      => in_array($_POST['notify_email_mode'] ?? 'mail', ['mail', 'smtp'], true) ? $_POST['notify_email_mode'] : 'mail',
            'smtp_host'       => trim((string) ($_POST['notify_smtp_host'] ?? '')),
            'smtp_port'       => (int) ($_POST['notify_smtp_port'] ?? 465),
            'smtp_user'       => trim((string) ($_POST['notify_smtp_user'] ?? '')),
            'smtp_pass'       => (string) ($_POST['notify_smtp_pass'] ?? ''),
            'max_enabled'     => isset($_POST['notify_max_enabled']) ? 1 : 0,
            'max_token'       => trim((string) ($_POST['notify_max_token'] ?? '')),
            'max_target_type' => in_array($_POST['notify_max_target_type'] ?? 'user_id', ['user_id', 'chat_id'], true) ? $_POST['notify_max_target_type'] : 'user_id',
            'max_chat_id'     => trim((string) ($_POST['notify_max_chat_id'] ?? '')),
        ];

        if ($newPass !== '') {
            $updated['admin']['password_hash'] = password_hash($newPass, PASSWORD_BCRYPT);
        }

        $exported = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($updated, true) . ";\n";

        $written = @file_put_contents($this->configPath, $exported, LOCK_EX);
        if ($written === false) {
            $written = @file_put_contents($this->configPath, $exported);
        }

        if ($written === false) {
            return $this->renderError('Не удалось записать config/config.php. Проверьте права на запись (664/666).');
        }

        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($this->configPath, true);
        }

        $this->cache->clear();

        header('Location: /admin/settings?saved=1');
        exit;
    }
    public function clearCache(): never
    {
        $this->requireAuth();
        $deleted = $this->cache->clear();
        header('Location: /admin/settings?cleared=' . $deleted);
        exit;
    }

    public function testNotify(): never
    {
        $this->requireAuth();
        if (!$this->auth->verifyCsrf($_POST['csrf'] ?? null)) {
            http_response_code(403);
            exit('Ошибка безопасности (CSRF).');
        }

        $channel = (string) ($_POST['channel'] ?? '');
        $notifier = new NotificationService($this->configPath);
        $res = $notifier->sendTest($channel);

        $_SESSION['notify_test_flash'] = $res;
        header('Location: /admin/settings#notifications');
        exit;
    }

    private function renderError(string $message): string
    {
        return $this->view->render('admin/settings', [
            'title'      => 'Настройки сайта',
            'csrf'       => $this->auth->csrfToken(),
            'config'     => $this->config,
            'cacheCount' => $this->cache->count(),
            'success'    => null,
            'error'      => $message,
        ], 'admin/layout');
    }

    private function requireAuth(): void
    {
        if (!$this->auth->check()) {
            header('Location: /admin/login');
            exit;
        }
    }
}
