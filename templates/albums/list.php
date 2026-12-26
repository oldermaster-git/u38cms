<?php
/**
 * Шаблон списка всех фотоальбомов
 * Файл: templates/albums/list.php
 */
?>
<article>
    <div style="font-size:0.88rem;color:var(--muted);margin-bottom:10px;">
        <a href="/" style="color:var(--muted);text-decoration:none;">Главная</a>
    </div>

    <h1><?= $e($title) ?></h1>

    <?php if (empty($albums)): ?>
        <p style="color:var(--muted);">Фотоальбомы пока не созданы.</p>
    <?php else: ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:20px;margin-top:20px;">
            <?php foreach ($albums as $alb): ?>
                <?php $cover = $alb['cover'] ?: ($alb['first_photo'] ?? ''); ?>
                <a href="/albums/<?= $e($alb['slug']) ?>"
                   style="display:block;border:1px solid var(--border);border-radius:10px;overflow:hidden;background:#f8fafc;text-decoration:none;color:var(--text);">
                    <?php if ($cover !== ''): ?>
                        <div style="height:170px;display:flex;align-items:center;justify-content:center;background:#f1f5f9;border-bottom:1px solid var(--border);padding:12px;">
                            <img src="<?= $e($thumb($cover)) ?>" alt="<?= $e($alb['title']) ?>"
                                 style="max-width:100%;max-height:100%;object-fit:contain;display:block;border-radius:6px;">
                        </div>
                    <?php else: ?>
                        <div style="height:170px;display:flex;align-items:center;justify-content:center;color:var(--muted);background:#f1f5f9;border-bottom:1px solid var(--border);">
                            Нет фото
                        </div>
                    <?php endif; ?>
                    <div style="padding:14px 16px;">
                        <div style="font-weight:700;font-size:1.05rem;"><?= $e($alb['title']) ?></div>
                        <div style="font-size:0.84rem;color:var(--muted);margin-top:4px;">
                            Фотографий: <?= (int)$alb['photos_count'] ?>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($latestPhotos)): ?>
        <h2 style="font-size:1.25rem;margin:32px 0 14px;padding-top:20px;border-top:1px solid var(--border);">
            Последние фотографии
        </h2>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(175px,1fr));gap:14px;">
            <?php foreach ($latestPhotos as $p): ?>
                <a href="/photos/<?= (int)$p['id'] ?>-<?= $e($p['slug']) ?>"
                   style="display:block;border:1px solid var(--border);border-radius:8px;overflow:hidden;background:#f8fafc;text-decoration:none;color:var(--text);">
                    <div style="height:135px;display:flex;align-items:center;justify-content:center;background:#f1f5f9;border-bottom:1px solid var(--border);padding:6px;">
                        <img src="<?= $e($thumb($p['file_path'])) ?>" alt="<?= $e($p['title']) ?>"
                             style="max-width:100%;max-height:100%;object-fit:contain;display:block;border-radius:4px;">
                    </div>
                    <div style="padding:8px 10px;">
                        <div style="font-weight:600;font-size:0.88rem;line-height:1.3;"><?= $e($p['title']) ?></div>
                        <div style="font-size:0.76rem;color:var(--muted);margin-top:2px;"><?= $e($p['album_title']) ?></div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</article>
