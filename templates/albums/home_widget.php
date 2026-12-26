<?php
/**
 * Блок последних фотографий для главной страницы
 * Файл: templates/albums/home_widget.php
 */
?>
<section style="margin-top: 28px; padding-top: 22px; border-top: 1px solid var(--border);">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
        <h2 style="margin:0; font-size:1.3rem;">Новые фотографии</h2>
        <a href="/albums" style="font-size:0.92rem; color:var(--accent); text-decoration:none; font-weight:500;">
            Все альбомы →
        </a>
    </div>

    <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(160px, 1fr)); gap:14px;">
        <?php foreach ($photos as $p): ?>
            <a href="/photos/<?= (int)$p['id'] ?>-<?= $e($p['slug']) ?>"
               style="display:block; border:1px solid var(--border); border-radius:8px; overflow:hidden; background:#f8fafc; text-decoration:none; color:var(--text);">
                <img src="<?= $e($thumb($p['file_path'])) ?>" alt="<?= $e($p['title']) ?>"
                     style="width:100%; height:125px; object-fit:cover; display:block;">
                <div style="padding:8px 10px;">
                    <div style="font-weight:600; font-size:0.86rem; line-height:1.3;"><?= $e($p['title']) ?></div>
                    <div style="font-size:0.75rem; color:var(--muted); margin-top:2px;"><?= $e($p['album_title']) ?></div>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</section>
