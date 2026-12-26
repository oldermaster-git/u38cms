<?php
/**
 * Шаблон списка записей клонированного раздела
 * Файл: templates/ctypes/list.php
 */
$baseUrl = '/' . $ctype['slug'];
?>
<article>
    <div style="font-size:0.88rem;color:var(--muted);margin-bottom:10px;">
        <a href="/" style="color:var(--muted);text-decoration:none;">Главная</a>
        <?php if ($currentCat): ?>
            <span> / </span>
            <a href="<?= $e($baseUrl) ?>" style="color:var(--muted);text-decoration:none;"><?= $e($ctype['title']) ?></a>
        <?php endif; ?>
    </div>

    <h1><?= $e($title) ?></h1>

    <?php if (!empty($description)): ?>
        <p style="color:var(--muted);margin-top:-8px;margin-bottom:22px;"><?= $e($description) ?></p>
    <?php endif; ?>

    <?php if (!empty($categories)): ?>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:24px;">
            <a href="<?= $e($baseUrl) ?>"
               style="padding:6px 14px;border-radius:8px;text-decoration:none;font-size:0.9rem;font-weight:500;border:1px solid <?= !$currentCat ? 'var(--accent)' : 'var(--border)' ?>;background:<?= !$currentCat ? 'var(--accent)' : '#f8fafc' ?>;color:<?= !$currentCat ? '#fff' : 'var(--text)' ?>;">
                Все
            </a>
            <?php foreach ($categories as $cat): ?>
                <?php $isAct = $currentCat && (int)$currentCat['id'] === (int)$cat['id']; ?>
                <a href="<?= $e($baseUrl) ?>/cat/<?= $e($cat['slug']) ?>"
                   style="padding:6px 14px;border-radius:8px;text-decoration:none;font-size:0.9rem;font-weight:500;border:1px solid <?= $isAct ? 'var(--accent)' : 'var(--border)' ?>;background:<?= $isAct ? 'var(--accent)' : '#f8fafc' ?>;color:<?= $isAct ? '#fff' : 'var(--text)' ?>;">
                    <?= $e($cat['title']) ?> (<?= (int)$cat['items_count'] ?>)
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (empty($items)): ?>
        <p style="color:var(--muted);">В этом разделе пока нет публикаций.</p>
    <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:16px;">
            <?php foreach ($items as $row): ?>
                <div style="display:flex;gap:16px;align-items:flex-start;padding-bottom:16px;border-bottom:1px solid var(--border);">
                    <?php if (!empty($row['cover']) && !empty($ctype['has_cover'])): ?>
                        <a href="<?= $e($baseUrl) ?>/<?= $e($row['slug']) ?>" style="flex-shrink:0;">
                            <img src="<?= $e($thumb($row['cover'])) ?>" alt="<?= $e($row['title']) ?>"
                                 style="width:116px;height:78px;object-fit:cover;border-radius:8px;display:block;border:1px solid var(--border);">
                        </a>
                    <?php endif; ?>
                    <div style="min-width:0;flex:1;">
                        <a href="<?= $e($baseUrl) ?>/<?= $e($row['slug']) ?>" style="font-size:1.1rem;font-weight:600;color:var(--accent);text-decoration:none;">
                            <?= $e($row['title']) ?>
                        </a>
                        <div style="font-size:0.83rem;color:var(--muted);margin:4px 0;">
                            📅 <?= $e(date('d.m.Y', strtotime((string)$row['published_at']))) ?>
                            <?php if (!empty($row['category_title'])): ?> • <?= $e($row['category_title']) ?><?php endif; ?>
                            • 👁 <?= (int)$row['views'] ?>
                        </div>
                        <?php if (!empty($row['excerpt'])): ?>
                            <p style="margin:6px 0 0;color:#334155;font-size:0.95rem;"><?= $e($row['excerpt']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</article>
