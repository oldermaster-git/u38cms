<?php
/**
 * Шаблон общих настроек сайта, Schema.org, антиспама и уведомлений
 * Файл: templates/admin/settings.php
 */
?>
<div class="card" style="max-width: 620px;">
    <div class="top-bar">
        <h1>Настройки сайта</h1>
        <a class="btn btn-outline" href="/admin">← К страницам</a>
    </div>

    <?php if (!empty($success)): ?>
        <div style="background: #dcfce7; color: #166534; padding: 10px 14px; border-radius: 6px; margin-bottom: 16px;">
            ✅ Настройки успешно сохранены!
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="error"><?= $e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="/admin/settings">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">


        <?php $maint = $config['maintenance'] ?? []; ?>
        <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 24px 0;">
        <h2 style="margin: 0 0 12px; font-size: 1.15rem;">Режим обслуживания (заглушка)</h2>

        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px; margin-bottom: 18px;">
            <label style="display: inline-flex; align-items: center; gap: 8px; font-weight: 600; cursor: pointer; margin-bottom: 12px;">
                <input type="checkbox" name="maintenance_enabled" value="1" <?= !empty($maint['enabled']) ? 'checked' : '' ?>>
                <span>Закрыть сайт на технические работы (для гостей)</span>
            </label>

            <div class="field" style="margin-bottom: 10px;">
                <label>Текст сообщения на странице-заглушке</label>
                <textarea name="maintenance_message" rows="3" placeholder="На сайте проводятся плановые работы по модернизации. Скоро мы вернёмся."><?= $e($maint['message'] ?? 'На сайте проводятся плановые работы по модернизации и обновлению разделов. Скоро мы вернёмся в обычном режиме.') ?></textarea>
            </div>

            <div class="field" style="margin-bottom: 0;">
                <label>Секретный ключ для просмотра без входа в админку</label>
                <input type="text" name="maintenance_key" value="<?= $e($maint['key'] ?? '') ?>" placeholder="Например: dev2026">
                <div style="font-size: 0.8rem; color: var(--muted); margin-top: 4px;">
                    Авторизованные администраторы видят сайт всегда. Чтобы дать доступ по ссылке без пароля, откройте: <code>/?preview=ваш_ключ</code>
                </div>
            </div>
        </div>

        <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 22px 0;">

        <?php
        $themesRoot = dirname(__DIR__) . '/themes';
        $availableThemes = [];
        if (is_dir($themesRoot)) {
            foreach (scandir($themesRoot) ?: [] as $dirName) {
                if ($dirName === '.' || $dirName === '..') continue;
                if (is_dir($themesRoot . '/' . $dirName)) {
                    $availableThemes[] = $dirName;
                }
            }
            sort($availableThemes);
        }
        $activeTheme = (string)($config['theme'] ?? '');
        ?>
        <div class="field">
            <label>Тема оформления (из папки <code>templates/themes/</code>)</label>
            <select name="theme" style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
                <option value="" <?= $activeTheme === '' ? 'selected' : '' ?>>Стандартная (базовые шаблоны u38 CMS)</option>
                <?php foreach ($availableThemes as $th): ?>
                    <option value="<?= $e($th) ?>" <?= $activeTheme === $th ? 'selected' : '' ?>><?= $e($th) ?></option>
                <?php endforeach; ?>
            </select>
            <div style="font-size: 0.82rem; color: var(--muted); margin-top: 4px;">
                Управлять темами и редактировать их шаблоны можно в разделе <a href="/admin/themes">Темы оформления</a>. Или создайте подпапку в <code>templates/themes/имя_темы/</code> и скопируйте туда только те шаблоны (например, <code>layout.php</code>), которые хотите изменить. При обновлении CMS темы не затираются.
            </div>
        </div>

        <div class="field">
            <label>Название сайта</label>
            <input type="text" name="site_name" value="<?= $e($config['site_name'] ?? 'u38 CMS') ?>" required>
        </div>

        <div class="field">
            <label>Краткое описание сайта (для WebSite Schema.org и RSS)</label>
            <input type="text" name="site_description" value="<?= $e($config['site_description'] ?? '') ?>" placeholder="Быстрая модульная CMS на чистом PHP">
        </div>

        <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 22px 0;">
        <h2 style="margin: 0 0 12px; font-size: 1.15rem;">Микроразметка Schema.org (Издатель)</h2>

        <div class="row-2">
            <div class="field">
                <label>Тип издателя</label>
                <select name="schema_org_type" style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
                    <option value="Organization" <?= ($config['schema_org_type'] ?? 'Organization') === 'Organization' ? 'selected' : '' ?>>Organization (Организация / Проект)</option>
                    <option value="Person" <?= ($config['schema_org_type'] ?? '') === 'Person' ? 'selected' : '' ?>>Person (Частный автор / Персона)</option>
                </select>
            </div>
            <div class="field">
                <label>Имя организации или автора</label>
                <input type="text" name="schema_org_name" value="<?= $e($config['schema_org_name'] ?? ($config['site_name'] ?? 'u38 CMS')) ?>" placeholder="u38 CMS">
            </div>
        </div>

        <div class="field">
            <label>URL логотипа или фото (для Google / Яндекс)</label>
            <input type="text" name="schema_org_logo" value="<?= $e($config['schema_org_logo'] ?? '') ?>" placeholder="/uploads/logo.png">
            <div style="font-size: 0.82rem; color: var(--muted); margin-top: 4px;">
                Можно указать относительный путь из Медиаменеджера (например, <code>/uploads/2026/12/logo.png</code>) или полную ссылку.
            </div>
        </div>

        <div class="field">
            <label>Официальные профили и соцсети (sameAs — по одной ссылке на строке)</label>
            <textarea name="schema_same_as" rows="3" placeholder="https://github.com"><?= $e(implode("\n", $config['schema_same_as'] ?? [])) ?></textarea>
        </div>

        <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 22px 0;">

        <div class="field">
            <label>Логин администратора</label>
            <input type="text" name="login" value="<?= $e($config['admin']['login'] ?? 'admin') ?>" required>
        </div>

        <div class="row-2">
            <div class="field">
                <label>Новый пароль (оставь пустым, чтобы не менять)</label>
                <input type="password" name="new_password" autocomplete="new-password">
            </div>
            <div class="field">
                <label>Повтори новый пароль</label>
                <input type="password" name="confirm_password" autocomplete="new-password">
            </div>
        </div>
        <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 22px 0;">

        <div class="field">
            <label>Стоп-слова для комментариев (через запятую или каждое с новой строки)</label>
            <textarea name="spam_words" rows="3" placeholder="казино, ставки, крипта, http://bad-site.ru"><?= $e(implode(', ', $config['antispam']['words'] ?? [])) ?></textarea>
            <div style="font-size: 0.82rem; color: var(--muted); margin-top: 4px;">
                Если имя автора, email или текст комментария содержит любое из этих слов (без учёта регистра), комментарий автоматически попадёт во вкладку «Спам».
            </div>
        </div>

        <div class="field">
            <label>Чёрный список IP-адресов (через запятую или с новой строки)</label>
            <textarea name="spam_ips" rows="3" placeholder="192.168.1.10, 45.12.33.0/24"><?= $e(implode("\n", $config['antispam']['ips'] ?? [])) ?></textarea>
            <div style="font-size: 0.82rem; color: var(--muted); margin-top: 4px;">
                Комментарии с указанных IP-адресов будут сразу помечаться как спам.
            </div>
        </div>

        <?php $notif = $config['notifications'] ?? []; ?>
        <hr id="notifications" style="border: none; border-top: 1px solid #e2e8f0; margin: 24px 0;">
        <h2 style="margin: 0 0 12px; font-size: 1.15rem;">Уведомления о событиях</h2>

        <div style="display: flex; gap: 18px; flex-wrap: wrap; margin-bottom: 16px;">
            <label style="display: inline-flex; align-items: center; gap: 8px; cursor: pointer;">
                <input type="checkbox" name="notify_on_comment" value="1" <?= !empty($notif['on_comment']) ? 'checked' : '' ?>>
                <span>Новые комментарии (кроме спама)</span>
            </label>
            <label style="display: inline-flex; align-items: center; gap: 8px; cursor: pointer;">
                <input type="checkbox" name="notify_on_feedback" value="1" <?= !empty($notif['on_feedback']) ? 'checked' : '' ?>>
                <span>Новые заявки обратной связи</span>
            </label>
        </div>

        <!-- Канал Email -->
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px; margin-bottom: 14px;">
            <label style="display: inline-flex; align-items: center; gap: 8px; font-weight: 600; cursor: pointer; margin-bottom: 10px;">
                <input type="checkbox" name="notify_email_enabled" value="1" <?= !empty($notif['email_enabled']) ? 'checked' : '' ?>>
                <span>Отправлять на Email</span>
            </label>

            <div class="row-2">
                <div class="field" style="margin-bottom: 10px;">
                    <label>Email получателя</label>
                    <input type="email" name="notify_email_to" value="<?= $e($notif['email_to'] ?? '') ?>" placeholder="admin@site.ru">
                </div>
                <div class="field" style="margin-bottom: 10px;">
                    <label>Способ отправки</label>
                    <select name="notify_email_mode" id="notify-email-mode" style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
                        <option value="mail" <?= ($notif['email_mode'] ?? 'mail') === 'mail' ? 'selected' : '' ?>>PHP mail() хостинга</option>
                        <option value="smtp" <?= ($notif['email_mode'] ?? '') === 'smtp' ? 'selected' : '' ?>>Внешний SMTP (Яндекс, Mail.ru и др.)</option>
                    </select>
                </div>
            </div>

            <div id="smtp-fields" style="display: <?= ($notif['email_mode'] ?? 'mail') === 'smtp' ? 'block' : 'none' ?>; margin-top: 8px;">
                <div class="row-2">
                    <div class="field" style="margin-bottom: 8px;">
                        <label>SMTP хост</label>
                        <input type="text" name="notify_smtp_host" value="<?= $e($notif['smtp_host'] ?? '') ?>" placeholder="smtp.yandex.ru">
                    </div>
                    <div class="field" style="margin-bottom: 8px;">
                        <label>SMTP порт</label>
                        <input type="number" name="notify_smtp_port" value="<?= (int)($notif['smtp_port'] ?? 465) ?>" placeholder="465">
                    </div>
                </div>
                <div class="row-2">
                    <div class="field" style="margin-bottom: 0;">
                        <label>SMTP логин (Email)</label>
                        <input type="text" name="notify_smtp_user" value="<?= $e($notif['smtp_user'] ?? '') ?>" placeholder="user@yandex.ru">
                    </div>
                    <div class="field" style="margin-bottom: 0;">
                        <label>SMTP пароль / пароль приложения</label>
                        <input type="password" name="notify_smtp_pass" value="<?= $e($notif['smtp_pass'] ?? '') ?>" autocomplete="new-password">
                    </div>
                </div>
            </div>
        </div>

        <!-- Канал MAX -->
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px; margin-bottom: 18px;">
            <label style="display: inline-flex; align-items: center; gap: 8px; font-weight: 600; cursor: pointer; margin-bottom: 10px;">
                <input type="checkbox" name="notify_max_enabled" value="1" <?= !empty($notif['max_enabled']) ? 'checked' : '' ?>>
                <span>Отправлять в мессенджер MAX</span>
            </label>

            <div class="field" style="margin-bottom: 10px;">
                <label>Токен бота MAX (access_token)</label>
                <input type="text" name="notify_max_token" value="<?= $e($notif['max_token'] ?? '') ?>" placeholder="Вставьте токен бота MAX">
                <div style="font-size: 0.8rem; color: var(--muted); margin-top: 4px;">
                    Создайте бота на платформе MAX для бизнеса / через @MasterBot и скопируйте токен доступа.
                </div>
            </div>

            <div class="row-2">
                <div class="field" style="margin-bottom: 0;">
                    <label>Тип получателя</label>
                    <select name="notify_max_target_type" style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 6px;">
                        <option value="user_id" <?= ($notif['max_target_type'] ?? 'user_id') === 'user_id' ? 'selected' : '' ?>>Личный аккаунт (user_id)</option>
                        <option value="chat_id" <?= ($notif['max_target_type'] ?? '') === 'chat_id' ? 'selected' : '' ?>>Групповой чат (chat_id)</option>
                    </select>
                </div>
                <div class="field" style="margin-bottom: 0;">
                    <label>ID пользователя или чата MAX</label>
                    <input type="text" name="notify_max_chat_id" value="<?= $e($notif['max_chat_id'] ?? '') ?>" placeholder="Например: 123456789">
                </div>
            </div>
        </div>

        <button class="btn" type="submit">Сохранить настройки</button>
    </form>
</div>
