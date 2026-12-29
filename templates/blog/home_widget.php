<?php
/**
 * Блок последних записей блога для главной страницы
 * Файл: templates/blog/home_widget.php
 */
if (empty($posts)) {
    return;
}
$limit = (int)($limit ?? count($posts));
?>
<section class="home-widget home-widget-blog" style="margin-top: 28px; padding-top: 22px; border-top: 1px solid var(--border);">
    <?php if ($title !== ''): ?>
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <h2 style="margin:0; font-size:1.3rem;"><?= $e($title) ?></h2>
            <a href="/blog" style="font-size:0.92rem; color:var(--accent); text-decoration:none; font-weight:500;">Все записи →</a>
        </div>
    <?php endif; ?>

    <?php if ($limit === 1): ?>
        <?php $p = $posts[0]; ?>
        <?php $date = !empty($p->publishedAt) ? date('d.m.Y', strtotime($p->publishedAt)) : ''; ?>
        <div>
            <?php if (!empty($p->cover) && !str_contains((string)$p->content, (string)$p->cover)): ?>
                <img src="<?= $e($p->cover) ?>" alt="<?= $e($p->title) ?>" style="width:100%; max-height:480px; object-fit:cover; border-radius:10px; margin-bottom:16px; display:block;">
            <?php endif; ?>
            <h3 style="margin:0 0 6px;"><a href="/blog/<?= $e($p->slug) ?>" style="text-decoration:none;"><?= $e($p->title) ?></a></h3>
            <?php if ($date !== ''): ?>
                <div style="color:var(--muted); font-size:0.88rem; margin-bottom:14px;"><?= $date ?></div>
            <?php endif; ?>
            <div class="blog-full-content"><?= $p->content ?></div>
        </div>
    <?php else: ?>
        <div class="u38-home-news" style="display:flex; flex-direction:column; gap:14px;">
            <?php foreach ($posts as $p): ?>
                <?php $date = !empty($p->publishedAt) ? date('d.m.Y', strtotime($p->publishedAt)) : ''; ?>
                <div class="u38-news-card" style="display:flex; gap:16px; border:1px solid var(--border); border-radius:8px; padding:14px; background:#f8fafc; align-items:flex-start;">
                    <?php if (!empty($p->cover)): ?>
                        <a class="u38-news-thumb" href="/blog/<?= $e($p->slug) ?>" style="flex-shrink:0; width:150px; height:105px; overflow:hidden; border-radius:6px; display:block;">
                            <img src="<?= $e($thumb($p->cover)) ?>" alt="<?= $e($p->title) ?>" loading="lazy" style="width:100%; height:100%; object-fit:cover;">
                        </a>
                    <?php endif; ?>
                    <div class="u38-news-body">
                        <?php if ($date !== ''): ?>
                            <div class="u38-news-meta" style="font-size:0.8rem; color:var(--muted);"><?= $date ?></div>
                        <?php endif; ?>
                        <h3 style="margin:4px 0 6px; font-size:1.06rem; line-height:1.35;">
                            <a href="/blog/<?= $e($p->slug) ?>" style="text-decoration:none; color:var(--text);"><?= $e($p->title) ?></a>
                        </h3>
                        <?php if (trim((string)$p->excerpt) !== ''): ?>
                            <p style="margin:0; font-size:0.92rem; color:var(--muted);"><?= $e($p->excerpt) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>