
<article>
    <nav aria-label="Хлебные крошки" style="font-size:0.88rem;color:var(--muted);margin-bottom:12px;gap:6px;">
        <a href="/" style="color:var(--muted);font-weight:400;padding:0;">Главная</a>
        <span>/</span>
        <a href="/files" style="color:var(--muted);font-weight:400;padding:0;">Файлы</a>
        <span>/</span>
        <a href="/files/<?= $e($item['category_slug']) ?>" style="color:var(--muted);font-weight:400;padding:0;"><?= $e($item['category_title']) ?></a>
    </nav>

    <h1>
        <?= $e($item['title']) ?>
        <?php if (!empty($item['version'])): ?>
            <span style="font-size:0.95rem;font-weight:600;color:var(--accent);background:#eff6ff;padding:3px 10px;border-radius:8px;vertical-align:middle;">
                v<?= $e($item['version']) ?>
            </span>
        <?php endif; ?>
    </h1>

    <div style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;padding:16px 20px;margin:18px 0 22px;border:1px solid var(--border);border-radius:10px;background:#f8fafc;">
        <div style="display:flex;gap:18px;flex-wrap:wrap;font-size:0.9rem;color:#334155;">
            <?php if (!empty($item['file_ext'])): ?>
                <span>📄 Формат: <strong><?= strtoupper($e($item['file_ext'])) ?></strong></span>
            <?php endif; ?>
            <?php if ($sizeText !== ''): ?>
                <span>💾 Размер: <strong><?= $e($sizeText) ?></strong></span>
            <?php endif; ?>
            <span>📅 <?= $e(date('d.m.Y', strtotime((string)$item['created_at']))) ?></span>
            <span>⬇ Скачиваний: <strong><?= (int)$item['downloads'] ?></strong></span>
        </div>

        <a href="/files/download/<?= (int)$item['id'] ?>"<?= !empty($item['external_url']) ? ' target="_blank" rel="noopener"' : '' ?>
           style="padding:10px 20px;border-radius:8px;background:var(--accent);color:#fff;text-decoration:none;font-weight:600;font-size:0.95rem;">
            ⬇ Скачать файл
        </a>
    </div>

    <?php if (!empty($item['description'])): ?>
        <div class="page-content">
            <?= $item['description'] ?>
        </div>
    <?php elseif (!empty($item['excerpt'])): ?>
        <p><?= $e($item['excerpt']) ?></p>
    <?php endif; ?>
</article>

<?php
$cModule = 'file';
$cTarget = (int)$item['id'];
$commentsPartial = dirname(__DIR__) . '/partials/comments.php';
if (is_file($commentsPartial)) {
    require $commentsPartial;
}
?>
