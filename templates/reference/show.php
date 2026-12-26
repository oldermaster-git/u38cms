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

    <h1><?= $e($article['title']) ?></h1>

    <div style="font-size:0.88rem;color:var(--muted);margin-bottom:20px;display:flex;gap:14px;flex-wrap:wrap;">
        <span>📅 <?= $e(date('d.m.Y', strtotime((string)$article['published_at']))) ?></span>
        <?php if (!empty($article['author_name'])): ?>
            <span>✍️ <?= $e($article['author_name']) ?></span>
        <?php endif; ?>
        <span>👁 <?= (int)$article['views'] ?></span>
    </div>

    <div class="page-content">
        <?= $article['content'] ?>
    </div>
</article>

<?php
$commentsPartial = dirname(__DIR__) . '/partials/comments.php';
if (is_file($commentsPartial)) {
    require $commentsPartial;
}
?>
