<?php
/**
 * Шаблон управления пользователями, ролями, 2FA и регистрацией
 * Файл: templates/admin/users.php
 */

$roleLabels = [
    'admin'  => 'Администратор',
    'author' => 'Автор (только свои посты)',
    'user'   => 'Пользователь сайта',
];
?>
<?php if (!empty($flash)): ?>
    <div style="background:#dcfce7;border:1px solid #86efac;color:#166534;padding:12px 16px;border-radius:8px;margin-bottom:16px;font-weight:600;">
        ✓ <?= $e($flash) ?>
    </div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div style="background:#fee2e2;border:1px solid #fca5a5;color:#991b1b;padding:12px 16px;border-radius:8px;margin-bottom:16px;font-weight:600;">
        ✕ <?= $e($error) ?>
    </div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:20px;margin-bottom:20px;">
    <!-- Настройка регистрации на сайте -->
    <div class="card">
        <h2 style="margin:0 0 10px;font-size:1.15rem;">Публичная регистрация</h2>
        <p style="font-size:0.9rem;color:#475569;margin:0 0 14px;">
            Сейчас самостоятельная регистрация по адресу <code>/register</code>:
            <?php if ($allowRegister): ?>
                <span class="badge" style="background:#dcfce7;color:#15803d;border:1px solid #86efac;font-size:0.88rem;padding:4px 10px;font-weight:700;">● Разрешена</span>
            <?php else: ?>
                <span class="badge" style="background:#fee2e2;color:#b91c1c;border:1px solid #fca5a5;font-size:0.88rem;padding:4px 10px;font-weight:700;">● Отключена</span>
            <?php endif; ?>
        </p>
        <form method="post" action="/admin/users/toggle-registration" style="margin:0;">
            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
            <button type="submit" class="btn <?= $allowRegister ? 'btn-danger' : '' ?>">
                <?= $allowRegister ? 'Отключить регистрацию' : 'Разрешить регистрацию' ?>
            </button>
        </form>
    </div>

    <!-- Настройка 2FA для текущего админа -->
    <div class="card">
        <h2 style="margin:0 0 10px;font-size:1.15rem;">Двухфакторная защита (2FA)</h2>
        <?php if ($me !== null && (int)$me['totp_enabled'] === 1): ?>
            <p style="font-size:0.9rem;color:#065f46;margin:0 0 12px;">
                ✓ Для вашего аккаунта (<strong><?= $e($me['username']) ?></strong>) включена 2FA.
            </p>
            <form method="post" action="/admin/users/disable-2fa" style="margin:0;"
                  onsubmit="return confirm('Отключить двухфакторную аутентификацию для вашего аккаунта?');">
                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                <input type="hidden" name="id" value="<?= (int)$me['id'] ?>">
                <button type="submit" class="btn btn-outline">Отключить 2FA</button>
            </form>
        <?php elseif ($pendingSecret !== null): ?>
            <p style="font-size:0.86rem;color:#475569;margin:0 0 8px;">
                Отсканируйте QR-код в Google Authenticator / Яндекс Ключ или введите ключ вручную:
                <code><?= $e($pendingSecret) ?></code>
            </p>
            <div style="margin-bottom:10px;">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=<?= urlencode((string)$qrUri) ?>"
                     alt="QR 2FA" width="150" height="150" style="border:1px solid var(--border);border-radius:6px;background:#fff;">
            </div>
            <form method="post" action="/admin/users/enable-2fa" style="display:flex;gap:8px;align-items:center;">
                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                <input type="text" name="totp_code" placeholder="6-значный код" maxlength="6" required
                       style="width:140px;padding:7px 10px;border:1px solid var(--border);border-radius:6px;">
                <button type="submit" class="btn">Активировать 2FA</button>
            </form>
        <?php endif; ?>
    </div>
</div>
<!-- Создание нового пользователя -->
<div class="card" style="margin-bottom:20px;">
    <h2 style="margin:0 0 12px;font-size:1.15rem;">Добавить пользователя</h2>
    <form method="post" action="/admin/users/store"
          style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px;align-items:end;">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
        <div>
            <label style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:4px;">Логин *</label>
            <input type="text" name="username" required minlength="3" maxlength="40"
                   style="width:100%;padding:8px 10px;border:1px solid var(--border);border-radius:6px;">
        </div>
        <div>
            <label style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:4px;">Email</label>
            <input type="email" name="email" maxlength="150"
                   style="width:100%;padding:8px 10px;border:1px solid var(--border);border-radius:6px;">
        </div>
        <div>
            <label style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:4px;">Пароль (от 8 симв.) *</label>
            <input type="password" name="password" required minlength="8"
                   style="width:100%;padding:8px 10px;border:1px solid var(--border);border-radius:6px;">
        </div>
        <div>
            <label style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:4px;">Роль</label>
            <select name="role" style="width:100%;padding:8px 10px;border:1px solid var(--border);border-radius:6px;">
                <option value="user">Пользователь сайта</option>
                <option value="author">Автор (только свои посты)</option>
                <option value="admin">Администратор</option>
            </select>
        </div>
        <button type="submit" class="btn">+ Создать</button>
    </form>
</div>

<!-- Список пользователей -->
<div class="card">
    <h1 style="margin:0 0 14px;font-size:1.25rem;">Пользователи (<?= count($users) ?>)</h1>
    <table style="width:100%;border-collapse:collapse;font-size:0.9rem;">
        <thead>
            <tr style="border-bottom:2px solid var(--border);text-align:left;">
                <th style="padding:8px;">ID</th>
                <th style="padding:8px;">Логин / Email</th>
                <th style="padding:8px;">Роль</th>
                <th style="padding:8px;">2FA</th>
                <th style="padding:8px;">Последний вход</th>
                <th style="padding:8px;text-align:right;">Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
                <?php $isSelf = ($me !== null && (int)$u['id'] === (int)$me['id']); ?>
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:8px;">#<?= (int)$u['id'] ?></td>
                    <td style="padding:8px;">
                        <strong><?= $e($u['username']) ?></strong>
                        <?php if ((int)$u['is_active'] !== 1): ?>
                            <span class="badge" style="background:#fee2e2;color:#991b1b;">Заблокирован</span>
                        <?php endif; ?>
                        <?php if ($u['email'] !== ''): ?>
                            <div style="font-size:0.8rem;color:#64748b;"><?= $e($u['email']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td style="padding:8px;">
                        <?php if ($isSelf): ?>
                            <span class="badge badge-ok"><?= $e($roleLabels[$u['role']] ?? $u['role']) ?></span>
                        <?php else: ?>
                            <form method="post" action="/admin/users/role" style="display:inline-flex;gap:4px;">
                                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                <select name="role" onchange="this.form.submit()" style="padding:4px 6px;border:1px solid var(--border);border-radius:5px;font-size:0.83rem;">
                                    <?php foreach ($roleLabels as $rKey => $rName): ?>
                                        <option value="<?= $rKey ?>" <?= $u['role'] === $rKey ? 'selected' : '' ?>><?= $e($rName) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        <?php endif; ?>
                    </td>
                    <td style="padding:8px;">
                        <?php if ((int)$u['totp_enabled'] === 1): ?>
                            <span class="badge badge-ok">Вкл</span>
                            <?php if (!$isSelf): ?>
                                <form method="post" action="/admin/users/disable-2fa" style="display:inline;">
                                    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                    <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                    <button type="submit" class="btn btn-outline" style="padding:2px 6px;font-size:0.75rem;">Сброс</button>
                                </form>
                            <?php endif; ?>
                        <?php else: ?>
                            <span style="color:#94a3b8;font-size:0.82rem;">Выкл</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding:8px;font-size:0.82rem;color:#64748b;">
                        <?= $u['last_login_at'] ? date('d.m.Y H:i', strtotime((string)$u['last_login_at'])) : '—' ?>
                    </td>
                    <td style="padding:8px;text-align:right;white-space:nowrap;">
                        <?php if (!$isSelf): ?>
                            <form method="post" action="/admin/users/toggle" style="display:inline;">
                                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                <button type="submit" class="btn btn-outline" style="padding:4px 8px;font-size:0.8rem;">
                                    <?= (int)$u['is_active'] === 1 ? 'Блок' : 'Разблок' ?>
                                </button>
                            </form>
                            <form method="post" action="/admin/users/delete" style="display:inline;"
                                  onsubmit="return confirm('Удалить пользователя безвозвратно?');">
                                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                <button type="submit" class="btn btn-danger" style="padding:4px 8px;font-size:0.8rem;">✕</button>
                            </form>
                        <?php else: ?>
                            <span style="color:#94a3b8;font-size:0.82rem;">Это вы</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
