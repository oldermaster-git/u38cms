<style>
main article.u38-blog-card { padding: 22px; display: flex; gap: 20px; align-items: flex-start; }
main article.u38-blog-card a.u38-blog-cover { flex: 0 0 160px; display: flex; align-items: center; justify-content: center; background: transparent; border: none; padding: 0; }
main article.u38-blog-card a.u38-blog-cover img { max-width: 160px; max-height: 110px; width: auto; height: auto; border-radius: 8px; display: block; padding: 0; background: transparent; border: none; }
@media (max-width: 640px) {
    main article.u38-blog-card { flex-direction: column; gap: 12px; padding: 18px; }
    main article.u38-blog-card a.u38-blog-cover { flex: none; width: 100%; justify-content: flex-start; }
    main article.u38-blog-card a.u38-blog-cover img { max-width: 210px; max-height: 72px; }
}
</style>

<?php if (!empty($years)): ?>
<div style="margin-bottom:10px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
    <?php foreach ($years as $yr): ?>
        <?php $href = ($yr === $years[0]) ? '/blog' : '/news?year=' . $yr; ?>
        <a href="<?= $href ?>" style="padding:6px 16px;border-radius:99px;text-decoration:none;font-size:0.92rem;font-weight:600;<?= ($currentYear === $yr) ? 'background:var(--accent);color:#fff;border:1px solid var(--accent);' : 'background:#fff;color:#334155;border:1px solid var(--border);' ?>"><?= $yr ?></a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (empty($posts)): ?>
    <article><p>За выбранный период публикаций пока нет.</p></article>
<?php else: ?>
    <div style="display:grid;gap:18px;">
        <?php foreach ($posts as $p): ?>
            <article class="u38-blog-card">
                <?php if ($p->cover): ?>
                    <a href="/blog/<?= $e($p->slug) ?>" class="u38-blog-cover"><img src="<?= $e($p->cover) ?>" alt="<?= $e($p->title) ?>"></a>
                <?php endif; ?>
                <div style="flex:1;min-width:0;">
                    <div style="font-size:0.85rem;color:var(--muted);margin-bottom:6px;display:flex;gap:10px;flex-wrap:wrap;">
                        <?php if ($p->categorySlug !== ''): ?><a href="/blog/<?= $e($p->categorySlug) ?>" style="color:var(--accent);text-decoration:none;font-weight:600;"><?= $e($p->categoryTitle) ?></a><span>•</span><?php endif; ?>
                        <span><?= date('d.m.Y', strtotime($p->publishedAt)) ?></span>
                        <span>• 👁 <?= $p->views ?></span>
                    </div>
                    <h2 style="margin:0 0 8px;font-size:1.25rem;line-height:1.35;"><a href="/blog/<?= $e($p->slug) ?>" style="color:var(--text);text-decoration:none;"><?= $e($p->title) ?></a></h2>
                    <?php if ($p->excerpt !== ''): ?><div style="color:#475569;font-size:0.95rem;margin-bottom:10px;"><?= $p->excerpt ?></div><?php endif; ?>
                    <a href="/blog/<?= $e($p->slug) ?>" style="color:var(--accent);text-decoration:none;font-weight:600;font-size:0.92rem;">Читать далее →</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
