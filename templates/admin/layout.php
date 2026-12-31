<?php
/**
 * Макет панели администратора с компактной группировкой разделов
 * Файл: templates/admin/layout.php
 */
$vFile = dirname(__DIR__, 2) . '/core/version.php';
$cmsVer = is_file($vFile) ? (string)(require $vFile) : '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($title ?? 'Админ-панель') ?></title>
    <style>
        :root { --bg: #f8fafc; --card: #ffffff; --text: #0f172a; --muted: #64748b; --accent: #f97316; --accent-hover: #ea580c; --danger: #dc2626; --border: #e2e8f0; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, sans-serif; background: var(--bg); color: var(--text); line-height: 1.5; }
        .wrap { max-width: 960px; margin: 0 auto; padding: 0 20px; }
        header { background: #ffffff; border-bottom: 1px solid var(--border); padding: 14px 0; box-shadow: 0 1px 2px rgba(0,0,0,0.03); }
        header .wrap { display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; }
        header a, .nav-drop-btn { color: #334155; text-decoration: none; font-size: 0.95rem; font-weight: 500; padding: 6px 10px; border-radius: 6px; transition: background 0.15s, color 0.15s; cursor: pointer; display: inline-flex; align-items: center; gap: 4px; background: transparent; border: none; font-family: inherit; }
        header a:hover, .nav-drop:hover .nav-drop-btn { background: #fff7ed; color: var(--accent); }
        .brand { font-weight: 800 !important; color: var(--text) !important; font-size: 1.15rem !important; padding-left: 0 !important; background: transparent !important; display: inline-flex; align-items: center; gap: 9px; }
        .brand > div > span { color: var(--accent); }
        .nav-links { display: flex; gap: 6px; align-items: center; flex-wrap: wrap; }
        .nav-drop { position: relative; }
        .nav-drop-menu { display: none; position: absolute; top: 100%; left: 0; min-width: 195px; background: #fff; border: 1px solid var(--border); border-radius: 8px; box-shadow: 0 10px 25px rgba(15,23,42,0.08); padding: 6px; z-index: 100; }
        .nav-drop:hover .nav-drop-menu { display: block; }
        .nav-drop-menu a { display: block; width: 100%; padding: 7px 12px; font-size: 0.9rem; white-space: nowrap; }
        .btn-exit { color: #dc2626 !important; }
        .btn-exit:hover { background: #fee2e2 !important; }
        main { padding: 30px 0 60px; }
        .card { background: var(--card); border: 1px solid var(--border); border-radius: 12px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.02); }
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; gap: 12px; flex-wrap: wrap; }
        h1 { margin: 0; font-size: 1.5rem; }
        .btn { display: inline-block; padding: 8px 14px; border-radius: 6px; border: none; background: var(--accent); color: #fff; text-decoration: none; font-size: 0.9rem; cursor: pointer; font-weight: 600; transition: background 0.15s; }
        .btn:hover { background: var(--accent-hover); }
        .btn-outline { background: transparent; border: 1px solid #cbd5e1; color: var(--text); }
        .btn-outline:hover { background: #f1f5f9; }
        .btn-danger { background: var(--danger); }
        .btn-danger:hover { background: #b91c1c; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { text-align: left; padding: 12px 10px; border-bottom: 1px solid #e2e8f0; font-size: 0.95rem; }
        th { color: var(--muted); font-weight: 600; font-size: 0.82rem; text-transform: uppercase; letter-spacing: 0.03em; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 99px; font-size: 0.78rem; background: #f1f5f9; color: #475569; }
        .badge-ok { background: #dcfce7; color: #166534; }
        .field { margin-bottom: 16px; }
        label { display: block; font-weight: 600; margin-bottom: 6px; font-size: 0.9rem; }
        input[type="text"], input[type="password"], input[type="number"], textarea { width: 100%; padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font: inherit; }
        input:focus, textarea:focus { outline: none; border-color: var(--accent); box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.15); }
        textarea { min-height: 240px; font-family: ui-monospace, monospace; font-size: 0.9rem; }
        .row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .checks { display: flex; gap: 20px; margin: 16px 0; }
        .checks label { display: flex; align-items: center; gap: 8px; font-weight: 500; cursor: pointer; }
        .error { background: #fee2e2; color: #991b1b; padding: 10px 14px; border-radius: 6px; margin-bottom: 16px; }
        .actions { display: flex; gap: 8px; align-items: center; }
    </style>
</head>
<body>
<header>
    <div class="wrap">
        <div class="nav-links">
            <a class="brand" href="/admin" title="<?= $e($site_name) ?>">
                <svg xmlns="http://w3.org" viewBox="0 0 64 64" width="28" height="28" aria-hidden="true" style="display:block;flex-shrink:0;">
                    <rect width="64" height="64" rx="14" fill="#0f172a"/>
                    <g fill="none" stroke="#ffffff" stroke-width="5.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 22 10 32 20 42"/>
                        <polyline points="44 22 54 32 44 42"/>
                        <line x1="37" y1="14" x2="27" y2="50" stroke="#f97316"/>
                    </g>
                </svg>
                <div>u38 <span>CMS</span></div>
                <?php if ($cmsVer !== ''): ?>
                    <span class="badge" style="font-weight:600;font-size:0.75rem;color:var(--muted);">v<?= $e($cmsVer) ?></span>
                <?php endif; ?>
            </a>
            <?php if (!empty($_SESSION['u38_admin_logged'])): ?>
                <?php
                    $modActive = static fn(string $k): bool => \App\Services\ModuleManager::active($k);
                    $adminCtypes = [];
                    if ($modActive('ctypes') && isset($db)) {
                        try {
                            $adminCtypes = $db->fetchAll('SELECT `id`, `title` FROM {ctypes} ORDER BY `sort_order` ASC, `id` ASC');
                        } catch (\Throwable) {
                        }
                    }
                ?>
                <div class="nav-drop">
                    <button type="button" class="nav-drop-btn">Контент ▾</button>
                    <div class="nav-drop-menu">
                        <a href="/admin/pages">Страницы</a>
                        <?php if ($modActive('blog')): ?><a href="/admin/blog">Блог</a><?php endif; ?>
                        <?php if ($modActive('reference')): ?><a href="/admin/reference">Статьи</a><?php endif; ?>
                        <?php if ($modActive('albums')): ?><a href="/admin/albums">Фотоальбомы</a><?php endif; ?>
                        <?php if ($modActive('files')): ?><a href="/admin/files">Файлы</a><?php endif; ?>
                        <?php if (!empty($adminCtypes)): ?>
                            <div style="border-top:1px solid var(--border);margin:5px 0;"></div>
                            <?php foreach ($adminCtypes as $ct): ?>
                                <a href="/admin/ctypes/items?ctype_id=<?= (int)$ct['id'] ?>"><?= $e($ct['title']) ?></a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <?php if ($modActive('ctypes')): ?>
                            <div style="border-top:1px solid var(--border);margin:5px 0;"></div>
                            <a href="/admin/ctypes" style="font-weight:600;color:var(--accent);">⚙ Конструктор разделов</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($modActive('comments')): ?><a href="/admin/comments">Комментарии</a><?php endif; ?>
                <?php if ($modActive('feedback')): ?><a href="/admin/feedback">Заявки</a><?php endif; ?>
                <div class="nav-drop">
                    <button type="button" class="nav-drop-btn">Система ▾</button>
                    <div class="nav-drop-menu">
                        <a href="/admin/menu">Меню</a>
                        <a href="/admin/blocks">Блоки и виджеты</a>
                        <a href="/admin/media">Медиаменеджер</a>
                        <a href="/admin/modules" style="font-weight:600;color:var(--accent);">🧩 Модули и обновления</a>
                        <div style="border-top:1px solid var(--border);margin:5px 0;"></div>
                        <a href="/admin/themes">Темы оформления</a>
                        <a href="/admin/settings">Настройки сайта</a>
                        <a href="/admin/migrations">Миграции БД</a>
                                                <a href="/admin/redirects">Редиректы 301/302</a>
                        <a href="/admin/analytics">Статистика посещений</a>
                        <a href="/admin/backups">Резервные копии</a>
                        <a href="/admin/users">Пользователи и 2FA</a>
                        <a href="/admin/audit">Журнал аудита</a>
                        <div style="border-top:1px solid var(--border);margin:5px 0;"></div>
                        <a href="/admin/manual" style="font-weight:600;color:var(--accent);">📘 Устав и руководство</a>
                        <?php if (in_array($_SERVER['HTTP_HOST'] ?? '', ['test.u38.ru', 'u38.ru'], true)): ?><a href="/admin/update" style="font-weight:600;color:#0f172a;">📦 Сборка дистрибутива</a><?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <div class="nav-links">
            <a href="/" target="_blank">Открыть сайт ↗</a>
            <?php if (!empty($_SESSION['u38_admin_logged'])): ?>
                <a class="btn-exit" href="/admin/logout">Выход</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<main><div class="wrap">
<?php
$tplNoticeFile = dirname(__DIR__, 2) . '/storage/cache/template_audit_notice.json';
$tplNotice = is_file($tplNoticeFile) ? json_decode((string)file_get_contents($tplNoticeFile), true) : null;
if (is_array($tplNotice) && !empty($tplNotice['affected'])): ?>
<div style="background:#fef2f2;border:1px solid #ef4444;border-radius:10px;padding:16px 20px;margin-bottom:20px;color:#991b1b;">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;">
        <div>
            <strong style="display:block;font-size:1.05rem;margin-bottom:6px;">⚠️ После обновления (v<?= $e((string)($tplNotice['from'] ?? '')) ?> → v<?= $e((string)($tplNotice['to'] ?? '')) ?>) требуется проверка кастомных шаблонов!</strong>
            <p style="margin:0 0 8px;font-size:0.92rem;">В ядре обновились базовые шаблоны, переопределённые на вашем сайте. Сверьте их и перенесите изменения:</p>
            <ul style="margin:0 0 10px;padding-left:20px;font-size:0.9rem;font-family:ui-monospace,monospace;">
                <?php foreach ($tplNotice['affected'] as $aff): ?>
                    <li><strong><?= $e((string)$aff['custom_path']) ?></strong> (базовый: templates/<?= $e((string)$aff['rel']) ?>)</li>
                <?php endforeach; ?>
            </ul>
            <div style="font-size:0.84rem;color:#7f1d1d;">Подробный журнал изменений записан в файл: <code>storage/logs/template_updates.md</code></div>
        </div>
        <form method="post" action="/admin/update/dismiss-template-notice" style="margin:0;">
            <button type="submit" class="btn btn-danger" style="font-size:0.85rem;">✓ Я проверил, скрыть</button>
        </form>
    </div>
</div>
<?php endif; ?><?= $content ?></div></main>
</body>
</html>
