<?php
/**
 * Шаблон медиаменеджера в панели администратора
 * Файл: templates/admin/media.php
 */

$formatSize = static function (int $bytes): string {
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2, '.', ' ') . ' МБ';
    }
    return max(1, (int)round($bytes / 1024)) . ' КБ';
};
?>
<div class="card">
    <div class="top-bar">
        <?php if (!empty($_GET['optimized'])): ?>
        <div class="alert alert-success" style="margin-bottom:14px;">
            Оптимизация завершена: недостающие миниатюры и WebP-версии созданы.
        </div>
        <?php endif; ?>
        <div>
            <h1 style="margin:0;">Медиаменеджер</h1>
            <div style="font-size:0.88rem;color:#64748b;margin-top:4px;">
                Файлов: <strong><?= count($files) ?></strong> • Общий размер (с учётом WebP и превью): <strong><?= $formatSize($totalSize) ?></strong>
            </div>
        </div>
        <div class="actions">
            <input type="file" id="media-upload-input" accept="image/jpeg,image/png,image/gif,image/webp" multiple style="display:none;">
            <button type="button" class="btn" id="btn-media-upload">+ Загрузить картинки</button>
        </div>
        <div class="actions" style="display:flex;gap:8px;align-items:center;">
            <form method="post" action="/admin/media/optimize" style="margin:0;">
                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                <button type="submit" class="btn btn-outline" title="Создать WebP и превью для старых картинок">
                    ⚡ Оптимизировать старые
                </button>
            </form>
            <input type="file" id="media-upload-input" accept="image/jpeg,image/png,image/gif,image/webp" multiple style="display:none;">
            <button type="button" class="btn" id="btn-media-upload">+ Загрузить картинки</button>
        </div>
    </div>
    </div>

    <div id="media-upload-error" class="alert alert-danger" style="display:none;margin-bottom:14px;"></div>

    <?php if (empty($files)): ?>
        <p style="color:#64748b;">В папке <code>uploads/</code> пока нет загруженных изображений.</p>
    <?php else: ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:16px;">
            <?php foreach ($files as $file): ?>
                <div style="border:1px solid var(--border);border-radius:8px;overflow:hidden;background:#fff;display:flex;flex-direction:column;">
                    <a href="<?= $e($file['url']) ?>" target="_blank" rel="noopener"
                       style="position:relative;display:block;height:145px;background:#f8fafc;border-bottom:1px solid var(--border);overflow:hidden;">
                        <img src="<?= $e($file['thumb_url']) ?>" alt="<?= $e($file['name']) ?>" loading="lazy"
                             style="width:100%;height:100%;object-fit:cover;">
                        <?php if ($file['webp_url'] !== null): ?>
                            <span style="position:absolute;top:8px;right:8px;background:rgba(15,23,42,0.78);color:#fff;font-size:0.68rem;font-weight:700;padding:2px 6px;border-radius:4px;letter-spacing:0.03em;">
                                +WebP
                            </span>
                        <?php endif; ?>
                    </a>
                    <div style="padding:10px 12px;flex:1;display:flex;flex-direction:column;justify-content:space-between;gap:8px;">
                        <div>
                            <div style="font-size:0.82rem;font-weight:600;word-break:break-all;margin-bottom:4px;">
                                <?= $e($file['name']) ?>
                            </div>
                            <div style="font-size:0.78rem;color:#64748b;display:flex;justify-content:space-between;align-items:center;">
                                <span><?= $formatSize($file['size']) ?> • <?= date('d.m.Y', $file['mtime']) ?></span>
                                <?php if ($file['in_use']): ?>
                                    <span class="badge badge-ok" title="Файл найден в контенте сайта">Используется</span>
                                <?php else: ?>
                                    <span class="badge" title="Ссылок на файл в БД не найдено">Свободен</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div style="display:flex;gap:5px;margin-top:4px;">
                            <button type="button" class="btn btn-outline" style="flex:1;padding:5px 8px;font-size:0.78rem;"
                                    onclick="copyMediaUrl(this, '<?= $e($file['url']) ?>', 'URL')">
                                URL
                            </button>
                            <?php if ($file['webp_url'] !== null): ?>
                                <button type="button" class="btn btn-outline" style="padding:5px 8px;font-size:0.78rem;"
                                        title="Скопировать ссылку на WebP-версию"
                                        onclick="copyMediaUrl(this, '<?= $e($file['webp_url']) ?>', 'WebP')">
                                    WebP
                                </button>
                            <?php endif; ?>
                            <form method="post" action="/admin/media/delete" style="margin:0;"
                                  onsubmit="return confirm('<?= $file['in_use'] ? 'ВНИМАНИЕ: этот файл используется на сайте! Всё равно удалить?' : 'Удалить файл и его копии безвозвратно?' ?>');">
                                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                <input type="hidden" name="path" value="<?= $e($file['path']) ?>">
                                <button type="submit" class="btn btn-danger" style="padding:5px 9px;font-size:0.78rem;" title="Удалить файл">✕</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
function copyMediaUrl(btn, url, defaultLabel) {
    navigator.clipboard.writeText(url).then(() => {
        btn.textContent = '✓';
        setTimeout(() => { btn.textContent = defaultLabel; }, 1200);
    });
}

(() => {
    const input = document.getElementById('media-upload-input');
    const btn = document.getElementById('btn-media-upload');
    const errBox = document.getElementById('media-upload-error');
    const csrf = '<?= $e($csrf) ?>';

    btn.addEventListener('click', () => input.click());
    input.addEventListener('change', async () => {
        if (!input.files.length) return;
        btn.disabled = true;
        btn.textContent = 'Оптимизация...';
        errBox.style.display = 'none';

        const errors = [];
        for (const file of input.files) {
            const fd = new FormData();
            fd.append('image', file);
            fd.append('csrf', csrf);
            try {
                const res = await fetch('/admin/upload/image', { method: 'POST', body: fd });
                const data = await res.json();
                if (!data.ok) {
                    errors.push(file.name + ': ' + (data.error || 'ошибка'));
                }
            } catch (e) {
                errors.push(file.name + ': сбой сети');
            }
        }

        if (errors.length > 0) {
            errBox.textContent = errors.join(' | ');
            errBox.style.display = 'block';
            btn.disabled = false;
            btn.textContent = '+ Загрузить картинки';
            return;
        }

        location.reload();
    });
})();
</script>
