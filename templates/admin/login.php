<?php
/**
 * Шаблон входа в панель управления u38 CMS с поддержкой 2FA
 * Файл: templates/admin/login.php
 */
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($title ?? 'Вход в админку') ?> — u38 CMS</title>
    <style>
        body { margin: 0; font-family: system-ui, -apple-system, sans-serif; background: #f1f5f9; color: #0f172a; display: flex; min-height: 100vh; align-items: center; justify-content: center; padding: 20px; }
        .login-box { width: 100%; max-width: 380px; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 28px; box-shadow: 0 10px 25px rgba(15,23,42,0.06); }
        .brand { font-weight: 800; color: #2563eb; font-size: 1.15rem; margin-bottom: 6px; display: flex; justify-content: space-between; align-items: center; }
        .brand a { font-size: 0.85rem; font-weight: 500; color: #64748b; text-decoration: none; }
        h1 { margin: 0 0 18px; font-size: 1.4rem; }
        label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 5px; }
        input[type="text"], input[type="password"] { width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem; box-sizing: border-box; margin-bottom: 14px; }
        button { width: 100%; background: #2563eb; color: #fff; border: none; padding: 11px; border-radius: 8px; font-size: 0.95rem; font-weight: 600; cursor: pointer; }
        button:hover { background: #1d4ed8; }
        .err { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; padding: 10px 12px; border-radius: 8px; font-size: 0.88rem; margin-bottom: 14px; }
        .meta { margin-top: 14px; text-align: center; font-size: 0.85rem; color: #64748b; }
        .meta a { color: #2563eb; text-decoration: none; }
    </style>
</head>
<body>
<div class="login-box">
    <div class="brand">
        <span>u38 CMS</span>
        <a href="/">Открыть сайт ↗</a>
    </div>
    <h1><?= !empty($step2fa) ? 'Код подтверждения 2FA' : 'Вход в админку' ?></h1>

    <?php if (!empty($error)): ?>
        <div class="err"><?= $e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="/admin/login">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">

        <?php if (!empty($step2fa)): ?>
            <p style="font-size:0.88rem;color:#475569;margin:0 0 12px;">
                Введите 6-значный код из вашего приложения аутентификации (Google Authenticator, Яндекс Ключ и др.):
            </p>
            <label for="totp_code">Код из приложения</label>
            <input type="text" id="totp_code" name="totp_code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus autocomplete="one-time-code" style="letter-spacing:0.25em;font-size:1.2rem;text-align:center;">
            <button type="submit">Подтвердить вход</button>
            <div class="meta"><a href="/admin/login/cancel-2fa">← Вернуться к вводу пароля</a></div>
        <?php else: ?>
            <label for="login">Логин</label>
            <input type="text" id="login" name="login" required autofocus autocomplete="username">

            <label for="password">Пароль</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">

            <button type="submit">Войти</button>

            <?php if (!empty($allowRegister)): ?>
                <div class="meta">Нет аккаунта? <a href="/register">Зарегистрироваться</a></div>
            <?php endif; ?>
        <?php endif; ?>
    </form>
</div>
</body>
</html>
