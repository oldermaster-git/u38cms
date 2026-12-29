<?php
/**
 * Блок свежих документов и файлов для главной страницы
 * Файл: templates/files/home_widget.php
 */
if (empty($files)) {
    return;
}
?>
<section class="home-widget home-widget-files" style="margin-top: 28px; padding-top: 22px; border-top: 1px solid var(--border);">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
        <h2 style="margin:0; font-size:1.3rem;"><?= $e($title !== '' ? $title : 'Свежие файлы') ?></h2>
        <a href="/files" style="font-size:0.92rem; color:var(--accent); text-decoration:none; font-weight:500;">Все файлы →</a>
    </div>
    <ul style="list-style:none; padding:0; margin:0;">
        <?php foreach ($files as $f): ?>
            <?php $date = !empty($f['created_at']) ? date('d.m.Y', strtotime((string)$f['created_at'])) : ''; ?>
            <?php $catSlug = !empty($f['category_slug']) ? (string)$f['category_slug'] : 'documents'; ?>
            <li style="padding:9px 0; border-bottom:1px solid var(--border); display:flex; justify-content:space-between; align-items:center; gap:12px;">
                <a href="/files/<?= $e($catSlug) ?>/<?= $e((string)$f['slug']) ?>" style="text-decoration:none; font-weight:500;">
                    <?= $e((string)$f['title']) ?>
                </a>
                <?php if ($date !== ''): ?>
                    <span style="color:var(--muted); font-size:0.86rem; white-space:nowrap;"><?= $date ?></span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
</section>