<?php
/**
 * Шаблон просмотра отдельной фотографии или видео
 * Файл: templates/albums/photo.php
 */
$isVideo = (bool)preg_match('/\.(mp4|webm)$/i', (string)$photo['file_path']);
?>
<article>
    <nav aria-label="Хлебные крошки" style="font-size:0.88rem;color:var(--muted);margin-bottom:12px;display:flex;flex-wrap:wrap;gap:6px;">
        <a href="/" style="color:var(--muted);font-weight:400;padding:0;text-decoration:none;">Главная</a>
        <span>/</span>
        <a href="/albums" style="color:var(--muted);font-weight:400;padding:0;text-decoration:none;">Фотоальбомы</a>
        <span>/</span>
        <a href="/albums/<?= $e($photo['album_slug']) ?>" style="color:var(--muted);font-weight:400;padding:0;text-decoration:none;"><?= $e($photo['album_title']) ?></a>
    </nav>

    <h1><?= $e($photo['title']) ?></h1>

    <div style="margin:18px 0;text-align:center;background:#f8fafc;padding:14px;border-radius:10px;border:1px solid var(--border);position:relative;">
        <?php if ($isVideo): ?>
            <video controls preload="metadata" playsinline
                   style="width:100%;max-height:600px;border-radius:6px;background:#000;display:block;">
                <source src="<?= $e($photo['file_path']) ?>" type="video/<?= strtolower(pathinfo((string)$photo['file_path'], PATHINFO_EXTENSION)) ?>">
                Ваш браузер не поддерживает воспроизведение видео.
            </video>
        <?php else: ?>
            <img id="u38PhotoMain" src="<?= $e($photo['file_path']) ?>" alt="<?= $e($photo['title']) ?>"
                 title="Нажмите, чтобы увеличить в полный размер"
                 style="max-width:100%;height:auto;border-radius:6px;display:inline-block;cursor:zoom-in;">
            <div style="margin-top:8px;font-size:0.8rem;color:var(--muted);">
                🔍 Нажмите на изображение для просмотра в полном размере
            </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($photo['description'])): ?>
        <div class="page-content" style="margin:18px 0;">
            <?= $photo['description'] ?>
        </div>
    <?php endif; ?>

    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;padding-top:14px;border-top:1px solid var(--border);font-size:0.86rem;color:var(--muted);">
        <div>
            📅 <?= $e(date('d.m.Y', strtotime((string)$photo['created_at']))) ?>
            <?php if (!empty($photo['width']) && !empty($photo['height'])): ?>
                • 📐 <?= (int)$photo['width'] ?>×<?= (int)$photo['height'] ?>
            <?php endif; ?>
            • 👁 <?= (int)$photo['views'] ?>
            • <a href="<?= $e($photo['file_path']) ?>" target="_blank" style="color:var(--accent);text-decoration:none;">Оригинал ↗</a>
        </div>
        <div style="display:flex;gap:14px;">
            <?php if (!empty($adjacent['prev'])): ?>
                <a href="/photos/<?= (int)$adjacent['prev']['id'] ?>-<?= $e($adjacent['prev']['slug']) ?>" style="color:var(--accent);text-decoration:none;font-weight:500;">
                    ← Предыдущее
                </a>
            <?php endif; ?>
            <?php if (!empty($adjacent['next'])): ?>
                <a href="/photos/<?= (int)$adjacent['next']['id'] ?>-<?= $e($adjacent['next']['slug']) ?>" style="color:var(--accent);text-decoration:none;font-weight:500;">
                    Следующее →
                </a>
            <?php endif; ?>
        </div>
    </div>
</article>

<?php if (!$isVideo): ?>
<!-- Лайтбокс для просмотра оригинала 1:1 -->
<div id="u38Lightbox" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.9);z-index:9999;overflow:auto;padding:24px;text-align:center;cursor:zoom-out;">
    <button type="button" id="u38LightboxClose" aria-label="Закрыть"
            style="position:fixed;top:16px;right:20px;background:#ffffff;color:#0f172a;border:none;border-radius:99px;width:38px;height:38px;font-size:20px;font-weight:700;cursor:pointer;box-shadow:0 4px 12px rgba(0,0,0,0.3);z-index:10000;">✕</button>
    <img src="<?= $e($photo['file_path']) ?>" alt="<?= $e($photo['title']) ?>"
         style="max-width:none;height:auto;border-radius:6px;box-shadow:0 10px 30px rgba(0,0,0,0.5);margin:auto;">
</div>

<script>
(function() {
    const img = document.getElementById('u38PhotoMain');
    const lb = document.getElementById('u38Lightbox');
    const closeBtn = document.getElementById('u38LightboxClose');
    if (!img || !lb) return;

    const openLb = () => { lb.style.display = 'flex'; document.body.style.overflow = 'hidden'; };
    const closeLb = () => { lb.style.display = 'none'; document.body.style.overflow = ''; };

    img.addEventListener('click', openLb);
    lb.addEventListener('click', (e) => { if (e.target === lb || e.target === closeBtn) closeLb(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && lb.style.display !== 'none') closeLb(); });
})();
</script>
<?php endif; ?>

<?php
$cModule = 'photo';
$cTarget = (int)$photo['id'];
$commentsPartial = dirname(__DIR__) . '/partials/comments.php';
if (is_file($commentsPartial)) {
    require $commentsPartial;
}
?>
