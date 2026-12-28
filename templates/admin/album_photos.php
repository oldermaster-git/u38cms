<?php
/**
 * Шаблон пакетной загрузки и управления фотографиями и видео внутри альбома
 * Файл: templates/admin/album_photos.php
 */
?>
<div class="card" style="margin-bottom:24px;">
    <div class="top-bar">
        <h1><?= $e($title) ?></h1>
        <div class="actions">
            <a href="/albums/<?= $e($album['slug']) ?>" target="_blank" class="btn btn-outline">Открыть на сайте ↗</a>
            <a href="/admin/albums" class="btn btn-outline">← К альбомам</a>
        </div>
    </div>

    <?php if (!empty($editPhoto)): ?>
        <form method="post" action="/admin/albums/photos/save" enctype="multipart/form-data" style="background:#f8fafc;padding:18px;border-radius:8px;border:1px solid var(--border);">
            <h3 style="margin:0 0 14px;font-size:1.1rem;">Редактировать элемент #<?= (int)$editPhoto['id'] ?></h3>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
            <input type="hidden" name="album_id" value="<?= (int)$album['id'] ?>">
            <input type="hidden" name="id" value="<?= (int)$editPhoto['id'] ?>">

            <div class="row-2">
                <div class="field">
                    <label>Название *</label>
                    <input type="text" name="title" required value="<?= $e($editPhoto['title']) ?>">
                </div>
                <div class="field">
                    <label>URL-слаг (после <?= (int)$editPhoto['id'] ?>-) *</label>
                    <input type="text" name="slug" required value="<?= $e($editPhoto['slug']) ?>" style="font-family:ui-monospace,monospace;">
                </div>
            </div>

            <div class="field">
                <label>Заменить файл (фото или видео, необязательно)</label>
                <div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap;">
                    <?php if (preg_match('/\.(mp4|webm)$/i', (string)$editPhoto['file_path'])): ?>
                        <video src="<?= $e($editPhoto['file_path']) ?>#t=0.5" muted preload="metadata" style="width:96px;height:64px;object-fit:cover;background:#0f172a;border:1px solid var(--border);border-radius:6px;"></video>
                    <?php else: ?>
                        <img src="<?= $e($thumb($editPhoto['file_path'])) ?>" alt="" style="width:96px;height:64px;object-fit:contain;background:#fff;border:1px solid var(--border);border-radius:6px;padding:4px;">
                    <?php endif; ?>
                    <input type="file" name="photo_file" accept="image/jpeg,image/png,image/gif,image/webp,video/mp4,video/webm">
                </div>
            </div>

            <div class="field">
                <label>Описание / цитата (HTML)</label>
                <textarea name="description" style="min-height:100px;"><?= $e($editPhoto['description']) ?></textarea>
            </div>

            <div class="row-2">
                <div class="field" style="max-width:160px;">
                    <label>Порядок</label>
                    <input type="number" name="sort_order" value="<?= (int)$editPhoto['sort_order'] ?>">
                </div>
                <div class="checks" style="align-items:center;">
                    <label><input type="checkbox" name="is_active" value="1" <?= !empty($editPhoto['is_active']) ? 'checked' : '' ?>> Отображать на сайте</label>
                </div>
            </div>

            <div class="actions">
                <button type="submit" class="btn">Сохранить изменения</button>
                <a href="/admin/albums/photos?album_id=<?= (int)$album['id'] ?>" class="btn btn-outline">Отмена</a>
            </div>
        </form>
    <?php else: ?>
        <form method="post" action="/admin/albums/photos/upload" enctype="multipart/form-data" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
            <input type="hidden" name="album_id" value="<?= (int)$album['id'] ?>">
            <input type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/gif,image/webp,video/mp4,video/webm" required>
            <button type="submit" class="btn">Загрузить выбранные файлы</button>
        </form>
    <?php endif; ?>
</div>

<div class="card">
    <h2 style="margin-top:0;font-size:1.2rem;">Файлы в альбоме (<?= count($photos) ?>)</h2>
    <?php if (empty($photos)): ?>
        <p style="color:var(--muted);">В альбоме пока нет файлов. Выберите один или несколько фото/видео выше и нажмите «Загрузить».</p>
    <?php else: ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:16px;">
            <?php foreach ($photos as $p): ?>
                <div style="border:1px solid var(--border);border-radius:8px;overflow:hidden;background:#fff;display:flex;flex-direction:column;">
                    <?php if (preg_match('/\.(mp4|webm)$/i', (string)$p['file_path'])): ?>
                        <video src="<?= $e($p['file_path']) ?>#t=0.5" muted preload="metadata" style="width:100%;height:140px;object-fit:cover;background:#0f172a;"></video>
                    <?php else: ?>
                        <img src="<?= $e($thumb($p['file_path'])) ?>" alt="<?= $e($p['title']) ?>" style="width:100%;height:140px;object-fit:contain;background:#f8fafc;padding:6px;">
                    <?php endif; ?>
                    <div style="padding:10px;flex:1;display:flex;flex-direction:column;justify-content:space-between;gap:8px;">
                        <div>
                            <div style="font-weight:600;font-size:0.9rem;line-height:1.3;"><?= $e($p['title']) ?></div>
                            <div style="font-size:0.78rem;color:var(--muted);margin-top:3px;">#<?= (int)$p['id'] ?> • 👁 <?= (int)$p['views'] ?></div>
                        </div>
                        <div class="actions">
                            <a href="/admin/albums/photos?album_id=<?= (int)$album['id'] ?>&edit=<?= (int)$p['id'] ?>" class="btn btn-outline" style="padding:4px 8px;font-size:0.82rem;">Изменить</a>
                            <form method="post" action="/admin/albums/photos/delete" onsubmit="return confirm('Удалить файл?');" style="margin:0;">
                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                <input type="hidden" name="album_id" value="<?= (int)$album['id'] ?>">
                                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                <button type="submit" class="btn btn-danger" style="padding:4px 8px;font-size:0.82rem;">×</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
