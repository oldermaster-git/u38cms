<?php
/**
 * Публичный макет сайта с поддержкой верхнего, бокового и нижнего меню, динамических зон блоков и JSON-LD
 * Файл: templates/layout.php
 */
$headerTopHtml     = isset($blocks) ? trim($blocks('header_top')) : '';
$beforeContentHtml = isset($blocks) ? trim($blocks('before_content')) : '';
$afterContentHtml  = isset($blocks) ? trim($blocks('after_content')) : '';
$sidebarHtml       = isset($blocks) ? trim($blocks('sidebar')) : '';
$footerTopHtml     = isset($blocks) ? trim($blocks('footer_top')) : '';
$hasSidebar        = ($sidebarHtml !== '') || !empty($sidebarMenu);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <title><?= $e($title ?? $site_name) ?> — <?= $e($site_name) ?></title>
    <?php if (!empty($description)): ?>
    <meta name="description" content="<?= $e($description) ?>">
    <?php endif; ?>
    <?php
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $currentUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? '') . strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
    $ogImage = !empty($post?->cover) ? $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? '') . $post->cover : '';
    ?>
    <link rel="canonical" href="<?= $e($currentUrl) ?>">
    <meta property="og:type" content="<?= isset($post) ? 'article' : 'website' ?>">
    <meta property="og:site_name" content="<?= $e($site_name) ?>">
    <meta property="og:title" content="<?= $e($title ?? $site_name) ?>">
    <?php if (!empty($description)): ?>
    <meta property="og:description" content="<?= $e($description) ?>">
    <?php endif; ?>
    <meta property="og:url" content="<?= $e($currentUrl) ?>">
    <?php if ($ogImage !== ''): ?>
    <meta property="og:image" content="<?= $e($ogImage) ?>">
    <?php endif; ?>

    <style>
        :root { --bg: #f8fafc; --card: #ffffff; --text: #0f172a; --muted: #64748b; --accent: #ea580c; --border: #e2e8f0; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, sans-serif; background: var(--bg); color: var(--text); line-height: 1.65; }
        .wrap { max-width: 860px; margin: 0 auto; padding: 0 20px; }
        .wrap.has-sidebar { max-width: 1120px; }
        .layout-grid { display: grid; grid-template-columns: minmax(0, 1fr) 290px; gap: 28px; align-items: start; }
        .sidebar-col { display: flex; flex-direction: column; gap: 20px; }
        @media (max-width: 820px) { .layout-grid { grid-template-columns: 1fr; } }
        .zone-stack { display: flex; flex-direction: column; gap: 16px; margin-bottom: 20px; }
        .zone-stack.is-bottom { margin-top: 24px; margin-bottom: 0; }
        header { background: var(--card); border-bottom: 1px solid var(--border); padding: 16px 0; }
        header .wrap { display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; }
        .logo { font-weight: 800; font-size: 1.25rem; color: var(--accent); text-decoration: none; letter-spacing: -0.02em; }
        header nav { display: flex; gap: 18px; flex-wrap: wrap; align-items: center; }
        .nav-item { position: relative; }
        header nav a { color: var(--text); text-decoration: none; font-weight: 500; font-size: 0.95rem; display: inline-flex; align-items: center; gap: 4px; padding: 4px 0; }
        header nav a:hover, .nav-item.is-active > a { color: var(--accent); }
        .submenu { display: none; position: absolute; top: 100%; left: 0; min-width: 190px; background: var(--card); border: 1px solid var(--border); border-radius: 8px; box-shadow: 0 10px 25px rgba(15,23,42,0.08); padding: 6px 0; z-index: 50; }
        .nav-item:hover > .submenu,
        .nav-item.is-open > .submenu { display: block; }
        .submenu a { display: block; padding: 7px 14px; font-weight: 400; white-space: nowrap; }
        .submenu a:hover { background: var(--bg); }
        .sidebar-nav, .sidebar-subnav { list-style: none; margin: 0; padding: 0; }
        .sidebar-nav li + li { border-top: 1px solid var(--border); }
        .sidebar-nav a { display: block; padding: 8px 0; color: var(--text); text-decoration: none; font-weight: 500; font-size: 0.95rem; }
        .sidebar-nav a:hover, .sidebar-nav li.is-active > a { color: var(--accent); }
        .sidebar-subnav { padding-left: 14px; margin-bottom: 6px; }
        .sidebar-subnav li { border-top: none; }
        .sidebar-subnav a { padding: 4px 0; font-weight: 400; font-size: 0.9rem; color: var(--muted); }
        main { padding: 36px 0 60px; }
        article { background: var(--card); border: 1px solid var(--border); border-radius: 12px; padding: 32px; }
        h1 { margin-top: 0; font-size: 1.9rem; line-height: 1.25; }
        .page-content img { max-width: 100%; height: auto; border-radius: 8px; margin: 12px 0; }
        .page-content blockquote { border-left: 3px solid var(--accent); margin: 16px 0; padding: 8px 16px; background: #f8fafc; color: #334155; }
        footer { border-top: 1px solid var(--border); padding: 32px 0 24px; color: var(--muted); font-size: 0.9rem; text-align: center; }
        .footer-nav { display: flex; justify-content: center; gap: 22px; flex-wrap: wrap; margin-bottom: 20px; }
        .footer-nav a { color: var(--text); text-decoration: none; font-weight: 600; font-size: 0.95rem; transition: color 0.15s ease; }
        .footer-nav a:hover { color: var(--accent); }
        .footer-cols { display: flex; justify-content: center; align-items: flex-start; flex-wrap: wrap; gap: 64px; text-align: left; margin-bottom: 24px; }
        .footer-col { min-width: 140px; }
        .footer-col-title { display: block; color: var(--text); text-decoration: none; font-weight: 700; font-size: 0.95rem; margin: 0 0 10px 0; transition: color 0.15s ease; }
        .footer-col-title:hover { color: var(--accent); }
        .footer-sublist { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 6px; }
        .footer-sublist a { display: inline-block; color: var(--muted); text-decoration: none; font-weight: 400; font-size: 0.9rem; transition: color 0.15s ease; }
        .footer-sublist a:hover { color: var(--accent); }
        @media (max-width: 600px) { .footer-cols { gap: 32px; justify-content: space-around; } }
        code { background: #f1f5f9; padding: 2px 6px; border-radius: 4px; font-size: 0.9em; }
        .widget-box { background: var(--card); border: 1px solid var(--border); border-radius: 12px; padding: 20px 24px; }
        .widget-box > :first-child { margin-top: 0; }
        .widget-box > :last-child { margin-bottom: 0; }
        .widget-box h2, .widget-box h3, .widget-box h4 { margin: 0 0 10px; font-size: 1.1rem; line-height: 1.3; }
        .faq-item { border: 1px solid var(--border); border-radius: 8px; padding: 12px 16px; margin-bottom: 10px; background: var(--bg); }
        .faq-item:last-child { margin-bottom: 0; }
        .faq-item summary { font-weight: 600; cursor: pointer; list-style: none; display: flex; justify-content: space-between; align-items: center; gap: 12px; }
        .faq-item summary::-webkit-details-marker { display: none; }
        .faq-item summary::after { content: '+'; font-size: 1.2rem; color: var(--accent); font-weight: 700; }
        .faq-item[open] summary::after { content: '−'; }
        .faq-answer { margin-top: 10px; padding-top: 10px; border-top: 1px solid var(--border); color: #334155; font-size: 0.95rem; }
        .faq-answer > :first-child { margin-top: 0; }
        .faq-answer > :last-child { margin-bottom: 0; }
        .header-top-zone { padding-top: 16px; }
        .header-top-zone .widget-box { padding: 12px 20px; border-radius: 10px; }
        footer .widget-box { text-align: left; }
        .u38-cal-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; font-weight: 600; font-size: 0.92rem; }
        .u38-cal-head a { display: inline-block; padding: 2px 9px; background: var(--bg); border: 1px solid var(--border); border-radius: 4px; text-decoration: none; color: var(--text); font-weight: 700; }
        .u38-cal-head a:hover { background: var(--accent); color: #fff; border-color: var(--accent); }
        .u38-cal-grid { width: 100%; border-collapse: collapse; text-align: center; font-size: 0.84rem; }
        .u38-cal-grid th { padding: 4px 2px; color: var(--muted); font-weight: 600; border-bottom: 1px solid var(--border); }
        .u38-cal-grid td { padding: 4px 2px; color: var(--muted); }
        .u38-cal-grid td.has-post a { display: block; background: rgba(234,88,12,.12); color: var(--accent); font-weight: 700; border-radius: 4px; padding: 2px 0; text-decoration: none; }
        .u38-cal-grid td.has-post a:hover, .u38-cal-grid td.is-selected a { background: var(--accent); color: #fff; }
        .u38-docs-list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 10px; }
        .u38-docs-list li { border-bottom: 1px solid var(--border); padding-bottom: 8px; font-size: 0.9rem; }
        .u38-docs-list li:last-child { border-bottom: none; padding-bottom: 0; }
        .u38-docs-list a { text-decoration: none; color: var(--text); font-weight: 500; }
        .u38-docs-list a:hover { color: var(--accent); }
        .u38-doc-meta { font-size: 0.78rem; color: var(--muted); margin-top: 2px; }
        .u38-home-news { display: flex; flex-direction: column; gap: 16px; margin: 14px 0 24px; }
        .u38-news-card { display: flex; gap: 16px; border: 1px solid var(--border); border-radius: 8px; padding: 14px; background: var(--bg); align-items: flex-start; }
        .u38-news-thumb { flex-shrink: 0; width: 150px; height: 105px; overflow: hidden; border-radius: 6px; display: block; }
        .u38-news-thumb img { width: 100%; height: 100%; object-fit: cover; margin: 0; }
        .u38-news-body h3 { margin: 4px 0 6px; font-size: 1.08rem; line-height: 1.35; }
        .u38-news-body h3 a { text-decoration: none; color: var(--text); }
        .u38-news-body h3 a:hover { color: var(--accent); }
        .u38-news-meta { font-size: 0.8rem; color: var(--muted); }
        .u38-news-body p { margin: 0; font-size: 0.92rem; color: #334155; }
        @media (max-width: 600px) { .u38-news-card { flex-direction: column; } .u38-news-thumb { width: 100%; height: 180px; } }
        article img, .post-content img, .page-content img {
            max-width: 100%;
            height: auto;
            border-radius: 6px;
        }
.u38-breadcrumbs { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; font-size: 0.86rem; color: var(--muted); margin: 0 0 16px; line-height: 1.4; }
.u38-breadcrumbs a { color: var(--muted); text-decoration: none; transition: color 0.15s ease; }
.u38-breadcrumbs a:hover { color: var(--accent); }
.u38-crumb-sep { color: #cbd5e1; user-select: none; }
.u38-crumb-current { color: var(--text); font-weight: 500; }
    </style>
    <link rel="alternate" type="application/rss+xml" title="<?= $e($site_name) ?> — RSS" href="<?= $e($scheme . '://' . ($_SERVER['HTTP_HOST'] ?? '')) ?>/feed.xml">
    <?= $schema->render() ?>
</head>
<body>
<?php if ($headerTopHtml !== ''): ?>
<div class="header-top-zone">
    <div class="wrap"><?= $headerTopHtml ?></div>
</div>
<?php endif; ?>

<header>
    <div class="wrap<?= $hasSidebar ? ' has-sidebar' : '' ?>">
        <?php
            $logoFile = !empty($schema_org_logo) ? (string)$schema_org_logo : '/img/u38-cms-logo.svg';
            $hasLogoFile = $logoFile !== '' && is_file($_SERVER['DOCUMENT_ROOT'] . '/' . ltrim($logoFile, '/'));
        ?>
    <a class="logo" href="/">
        <?php if ($hasLogoFile): ?>
            <img src="<?= $e($logoFile) ?>" alt="<?= $e($site_name) ?>" style="height:36px;width:auto;display:block;">
        <?php else: ?>
        <?= $e($site_name) ?>
        <?php endif; ?>
    </a>
        <nav aria-label="Главное меню">
            <?php foreach ($menuTree ?? [] as $item): ?>
                <?php $hasChildren = !empty($item['children']); ?>
                <div class="nav-item<?= !empty($item['active']) ? ' is-active' : '' ?>">
                    <a href="<?= $e($item['url']) ?>"<?= !empty($item['target_blank']) ? ' target="_blank" rel="noopener"' : '' ?>>
                        <?= $e($item['title']) ?><?= $hasChildren ? ' ▾' : '' ?>
                    </a>
                    <?php if ($hasChildren): ?>
                        <div class="submenu">
                            <?php foreach ($item['children'] as $child): ?>
                                <a href="<?= $e($child['url']) ?>"<?= !empty($child['target_blank']) ? ' target="_blank" rel="noopener"' : '' ?>>
                                    <?= $e($child['title']) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            <a href="/search" title="Поиск по сайту" aria-label="Поиск">🔍</a>

            <?php if (isset($auth) && ($auth->check() || $auth->checkUser())): ?>
                <?php $displayUser = $auth->username() !== '' ? $auth->username() : 'Профиль'; ?>
                <div class="nav-item">
                    <a href="<?= $auth->check() ? '/admin' : '#' ?>" style="color:var(--accent);font-weight:600;">
                        👤 <?= $e($displayUser) ?> ▾
                    </a>
                    <div class="submenu" style="right:0;left:auto;">
                        <?php if ($auth->check()): ?>
                            <a href="/admin" style="font-weight:600;">⚙ Панель управления</a>
                        <?php endif; ?>
                        <a href="/logout" style="color:#dc2626;">Выйти</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="/login" style="font-size:0.9rem;color:var(--muted);">Войти</a>
                <?php if (!empty($allow_registration)): ?>
                <a href="/register" style="background:var(--accent);color:#fff;padding:5px 12px;border-radius:6px;font-size:0.88rem;">Регистрация</a>
                <?php endif; ?>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main>
    <div class="wrap<?= $hasSidebar ? ' has-sidebar' : '' ?>">
        <?php if ($hasSidebar): ?>
            <div class="layout-grid">
                <div class="main-col">
                    <?php if ($beforeContentHtml !== ''): ?>
                        <div class="zone-stack"><?= $beforeContentHtml ?></div>
                    <?php endif; ?>

                    <?= $schema->renderBreadcrumbsHtml() ?>
            <?= $content ?>

                    <?php if ($afterContentHtml !== ''): ?>
                        <div class="zone-stack is-bottom"><?= $afterContentHtml ?></div>
                    <?php endif; ?>
                </div>
                <aside class="sidebar-col">
                    <?php if (!empty($sidebarMenu)): ?>
                        <div class="widget-box">
                            <ul class="sidebar-nav">
                                <?php foreach ($sidebarMenu as $sItem): ?>
                                    <li class="<?= !empty($sItem['active']) ? 'is-active' : '' ?>">
                                        <a href="<?= $e($sItem['url']) ?>"<?= !empty($sItem['target_blank']) ? ' target="_blank" rel="noopener"' : '' ?>>
                                            <?= $e($sItem['title']) ?>
                                        </a>
                                        <?php if (!empty($sItem['children'])): ?>
                                            <ul class="sidebar-subnav">
                                                <?php foreach ($sItem['children'] as $sChild): ?>
                                                    <li class="<?= !empty($sChild['active']) ? 'is-active' : '' ?>">
                                                        <a href="<?= $e($sChild['url']) ?>"<?= !empty($sChild['target_blank']) ? ' target="_blank" rel="noopener"' : '' ?>>
                                                            <?= $e($sChild['title']) ?>
                                                        </a>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?= $sidebarHtml ?>
                </aside>
            </div>
        <?php else: ?>
            <?php if ($beforeContentHtml !== ''): ?>
                <div class="zone-stack"><?= $beforeContentHtml ?></div>
            <?php endif; ?>

            <?= $schema->renderBreadcrumbsHtml() ?>
            <?= $content ?>

            <?php if ($afterContentHtml !== ''): ?>
                <div class="zone-stack is-bottom"><?= $afterContentHtml ?></div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</main>

<footer>
    <div class="wrap<?= $hasSidebar ? ' has-sidebar' : '' ?>">
        <?php if (!empty($footerMenu)): ?>
            <?php
            $hasFooterCols = false;
            foreach ($footerMenu as $fCheck) {
                if (!empty($fCheck['children'])) {
                    $hasFooterCols = true;
                    break;
                }
            }
            ?>
            <?php if ($hasFooterCols): ?>
                <nav class="footer-cols" aria-label="Нижнее меню">
                    <?php foreach ($footerMenu as $fItem): ?>
                        <div class="footer-col">
                            <a href="<?= $e($fItem['url']) ?>"
                               class="footer-col-title"
                               <?= !empty($fItem['target_blank']) ? ' target="_blank" rel="noopener"' : '' ?>>
                                <?= $e($fItem['title']) ?>
                            </a>
                            <?php if (!empty($fItem['children'])): ?>
                                <ul class="footer-sublist">
                                    <?php foreach ($fItem['children'] as $fChild): ?>
                                        <li>
                                            <a href="<?= $e($fChild['url']) ?>"
                                               <?= !empty($fChild['target_blank']) ? ' target="_blank" rel="noopener"' : '' ?>>
                                                <?= $e($fChild['title']) ?>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </nav>
            <?php else: ?>
                <nav class="footer-nav" aria-label="Нижнее меню">
                    <?php foreach ($footerMenu as $fItem): ?>
                        <a href="<?= $e($fItem['url']) ?>"
                           <?= !empty($fItem['target_blank']) ? ' target="_blank" rel="noopener"' : '' ?>>
                            <?= $e($fItem['title']) ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($footerTopHtml !== ''): ?>
            <div class="zone-stack" style="margin-bottom: 16px;"><?= $footerTopHtml ?></div>
        <?php endif; ?>

        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;padding-top:12px;border-top:1px solid rgba(128,128,128,0.2);">
            <div>&copy; <?= date('Y') ?> <strong><?= $e($site_name) ?></strong></div>

            <div class="u38-powered-banner">
                <a href="https://u38.ru" target="_blank" rel="noopener" title="u38 CMS — модульная система управления сайтом на чистом PHP 8.2+"
                   style="display:inline-flex;align-items:center;gap:8px;padding:4px 12px 4px 5px;border:1px solid rgba(15,23,42,0.16);border-radius:8px;background:#f8fafc;text-decoration:none;font-size:0.88rem;color:#0f172a;transition:border-color .15s;">
                    <svg xmlns="http://w3.org" viewBox="0 0 64 64" width="22" height="22" aria-hidden="true" style="display:block;flex-shrink:0;">
                        <rect width="64" height="64" rx="14" fill="#0f172a"/>
                        <g fill="none" stroke="#ffffff" stroke-width="6" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 22 10 32 20 42"/>
                            <polyline points="44 22 54 32 44 42"/>
                            <line x1="37" y1="14" x2="27" y2="50" stroke="#f97316"/>
                        </g>
                    </svg>
                    <span>Работает на <strong style="color:#0f172a;">u38</strong><strong style="color:#f97316;">CMS</strong></span>
                </a>
            </div>
        </div>
    </div>
</footer>
<script>
document.addEventListener('toggle', function (e) {
    if (e.target.tagName === 'DETAILS' && e.target.classList.contains('faq-item') && e.target.open) {
        document.querySelectorAll('details.faq-item[open]').forEach(function (el) {
            if (el !== e.target) el.removeAttribute('open');
        });
    }
}, true);
</script>
<script id="u38-touch-submenu">
(function() {
    document.addEventListener('click', function (e) {
        const parentLink = e.target.closest('.nav-item > a');
        const isTouch = ('ontouchstart' in window) || (navigator.maxTouchPoints > 0) || window.innerWidth <= 900;

        if (parentLink && isTouch) {
            const navItem = parentLink.parentElement;
            const submenu = navItem ? navItem.querySelector('.submenu') : null;
            if (submenu && !navItem.classList.contains('is-open')) {
                e.preventDefault();
                e.stopPropagation();
                document.querySelectorAll('.nav-item.is-open').forEach(function (el) {
                    if (el !== navItem) el.classList.remove('is-open');
                });
                navItem.classList.add('is-open');
                return;
            }
        }

        if (!e.target.closest('.nav-item')) {
            document.querySelectorAll('.nav-item.is-open').forEach(function (el) {
                el.classList.remove('is-open');
            });
        }
    }, true);
})();
</script>
</body>
</html>
