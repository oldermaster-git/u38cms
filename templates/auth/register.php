<?php
/**
 * Шаблон публичной регистрации пользователей (доступен только если разрешён в админке)
 * Файл: templates/auth/register.php
 */
?>
<article style="max-width:460px;margin:0 auto;">
    <h1>Регистрация</h1>

    <?php if (!empty($success)): ?>
        <div style="background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;padding:14px 16px;border-radius:8px;margin-bottom:16px;">
            Учётная запись успешно создана! Теперь вы можете войти с указанным логином и паролем.
        </div>
        <a href="/admin/login" style="display:inline-block;background:#2563eb;color:#fff;padding:9px 16px;border-radius:6px;text-decoration:none;font-weight:600;">
            Перейти ко входу
        </a>
    <?php else: ?>
        <?php if (!empty($error)): ?>
            <div style="background:#fef2f2;color:#991b1b;border:1px solid #fecaca;padding:10px 14px;border-radius:8px;margin-bottom:14px;font-size:0.9rem;">
                <?= $e($error) ?>
            </div>
        <?php endif; ?>

        <form method="post" action="/register">
            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
            <input type="hidden" name="u38_reg_time" value="<?= time() ?>">
            <div style="position:absolute;left:-9999px;" aria-hidden="true">
                <input type="text" name="u38_reg_hp" value="" tabindex="-1" autocomplete="new-password">
            </div>

            <div style="margin-bottom:12px;">
                <label style="display:block;font-size:0.88rem;font-weight:600;margin-bottom:4px;">Логин *</label>
                <input type="text" name="username" required minlength="3" maxlength="40" pattern="[a-zA-Z0-9_-]+"
                       style="width:100%;padding:9px 11px;border:1px solid #cbd5e1;border-radius:6px;">
            </div>

            <div style="margin-bottom:12px;">
                <label style="display:block;font-size:0.88rem;font-weight:600;margin-bottom:4px;">Email</label>
                <input type="email" name="email" maxlength="150"
                       style="width:100%;padding:9px 11px;border:1px solid #cbd5e1;border-radius:6px;">
            </div>

            <div style="margin-bottom:12px;">
                <label style="display:block;font-size:0.88rem;font-weight:600;margin-bottom:4px;">Пароль (минимум 8 символов) *</label>
                <input type="password" name="password" required minlength="8"
                       style="width:100%;padding:9px 11px;border:1px solid #cbd5e1;border-radius:6px;">
            </div>

            <div style="margin-bottom:16px;">
                <label style="display:block;font-size:0.88rem;font-weight:600;margin-bottom:4px;">Повторите пароль *</label>
                <input type="password" name="password_confirm" required minlength="8"
                       style="width:100%;padding:9px 11px;border:1px solid #cbd5e1;border-radius:6px;">
            </div>

            <button type="submit" style="background:#2563eb;color:#fff;border:none;padding:10px 18px;border-radius:6px;font-weight:600;cursor:pointer;">
                Создать аккаунт
            </button>
        </form>
    <?php endif; ?>
</article>
