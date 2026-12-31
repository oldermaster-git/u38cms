
<article>
    <nav aria-label="Хлебные крошки" style="font-size:0.88rem;color:var(--muted);margin-bottom:12px;gap:6px;">
        <a href="/" style="color:var(--muted);font-weight:400;padding:0;">Главная</a>
        <?php foreach ($breadcrumbs as $idx => $crumb): ?>
            <?php if ($idx < count($breadcrumbs) - 1): ?>
                <span>/</span>
                <a href="<?= $e($crumb['url']) ?>" style="color:var(--muted);font-weight:400;padding:0;"><?= $e($crumb['name']) ?></a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>

    <h1><?= $e($entry['title']) ?></h1>

    <div style="font-size:0.88rem;color:var(--muted);margin-bottom:18px;display:flex;gap:14px;flex-wrap:wrap;">
        <span>📅 <?= $e(date('d.m.Y', strtotime((string)$entry['published_at']))) ?></span>
        <span>👁 <?= (int)$entry['views'] ?></span>
    </div>

    <?php if (!empty($entry['cover']) && !empty($ctype['has_cover'])): ?>
        <img src="<?= $e($entry['cover']) ?>" alt="<?= $e($entry['title']) ?>"
             style="max-width:100%;max-height:420px;width:auto;height:auto;border-radius:10px;margin-bottom:20px;display:block;">
    <?php endif; ?>

    <div class="page-content">
        <?= $entry['content'] ?>
    </div>
</article>

<?php
if (!empty($hasComments)) {
    $cModule = 'ctype';
    $cTarget = (int)$entry['id'];
    $commentsPartial = dirname(__DIR__) . '/partials/comments.php';
    if (is_file($commentsPartial)) {
        require $commentsPartial;
    }
}
?>
