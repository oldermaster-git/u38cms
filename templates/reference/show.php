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

        <?php if (!empty($article['cover']) && !str_contains((string)$article['content'], (string)$article['cover'])): ?>
        <figure style="margin: 0 0 20px;">
            <img src="<?= $e($article['cover']) ?>" alt="<?= $e($article['title']) ?>" style="max-width: 100%; max-height: 480px; width: auto; height: auto; border-radius: 8px; display: block; margin: 0 auto;">
        </figure>
    <?php endif; ?>

    <div class="page-content">
        <?= $article['content'] ?>
    </div>
</article>

<?php
$cModule = 'reference';
$cTarget = (int)$article['id'];
$commentsPartial = dirname(__DIR__) . '/partials/comments.php';
if (is_file($commentsPartial)) {
    require $commentsPartial;
}
?>
