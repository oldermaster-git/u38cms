<?php
/**
 * Шаблон просмотра фотоальбома (сетка превью фотографий и видео)
 * Файл: templates/albums/album.php
 */
?>
<style>
.u38-album-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 18px; }
.u38-album-card { display: flex; flex-direction: column; border: 1px solid var(--border); border-radius: 10px; overflow: hidden; background: #fff; text-decoration: none; color: var(--text); transition: transform .15s ease, border-color .15s ease, box-shadow .15s ease; }
.u38-album-card:hover { transform: translateY(-2px); border-color: var(--accent); box-shadow: 0 8px 20px rgba(249, 115, 22, 0.12); }
.u38-album-thumb { position: relative; height: 165px; display: flex; align-items: center; justify-content: center; background: #fffaf5; border-bottom: 1px solid #fed7aa; padding: 10px; }
.u38-album-num { position: absolute; top: 8px; left: 8px; background: #ffedd5; color: #c2410c; border: 1px solid #fdba74; font-size: 0.76rem; font-weight: 700; padding: 2px 8px; border-radius: 6px; transition: background .15s ease, color .15s ease; z-index: 2; }
.u38-album-card:hover .u38-album-num { background: #f97316; color: #fff; border-color: #f97316; }
</style>

<article>
    <div style="font-size:0.88rem;color:var(--muted);margin-bottom:10px;">
        <a href="/" style="color:var(--muted);text-decoration:none;">Главная</a>
        <span> / </span>
        <a href="/albums" style="color:var(--muted);text-decoration:none;">Фотоальбомы</a>
    </div>

    <h1><?= $e($album['title']) ?></h1>

    <?php if (!empty($album['description'])): ?>
        <p style="color:var(--muted);margin-top:-8px;margin-bottom:22px;"><?= $e($album['description']) ?></p>
    <?php endif; ?>

    <?php if (empty($photos)): ?>
        <p style="color:var(--muted);">В этом альбоме пока нет фотографий и видео.</p>
    <?php else: ?>
        <div class="u38-album-grid">
            <?php foreach ($photos as $idx => $p): ?>
                <a href="/photos/<?= (int)$p['id'] ?>-<?= $e($p['slug']) ?>" class="u38-album-card">
                    <div class="u38-album-thumb">
                        <span class="u38-album-num"><?= $idx + 1 ?></span>
                        <?php if (preg_match('/\.(mp4|webm)$/i', (string)$p['file_path'])): ?>
                            <video src="<?= $e($p['file_path']) ?>#t=0.5" muted preload="metadata" playsinline
                                   style="max-width:100%;max-height:100%;object-fit:contain;display:block;border-radius:4px;background:#000;"></video>
                            <span style="position:absolute;bottom:8px;right:8px;background:rgba(15,23,42,0.82);color:#fff;font-size:0.74rem;font-weight:700;padding:2px 8px;border-radius:6px;">▶ Видео</span>
                        <?php else: ?>
                            <img src="<?= $e($thumb($p['file_path'])) ?>" alt="<?= $e($p['title']) ?>"
                                 style="max-width:100%;max-height:100%;object-fit:contain;display:block;border-radius:4px;">
                        <?php endif; ?>
                    </div>
                    <div style="padding:12px 14px;flex:1;display:flex;flex-direction:column;justify-content:space-between;gap:6px;">
                        <div style="font-size:0.94rem;font-weight:600;line-height:1.35;">
                            <?= $e($p['title']) ?>
                        </div>
                        <div style="font-size:0.78rem;color:var(--muted);">
                            👁 <?= (int)$p['views'] ?>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</article>
