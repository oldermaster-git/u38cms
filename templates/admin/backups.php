<?php
/**
 * Шаблон управления резервными копиями базы данных в админке
 * Файл: templates/admin/backups.php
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
        <h1>Резервное копирование БД</h1>
        <form method="post" action="/admin/backups/create" style="margin:0;">
            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
            <button type="submit" class="btn">+ Создать бэкап сейчас</button>
        </form>
    </div>

    <?php if (!empty($notice)): ?>
        <div style="background:#dcfce7;color:#166534;padding:10px 14px;border-radius:6px;margin-bottom:16px;font-weight:500;">
            <?= $e($notice) ?>
        </div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>Файл дампа</th>
                <th>Дата создания</th>
                <th>Размер</th>
                <th style="width:290px;">Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($backups)): ?>
                <tr>
                    <td colspan="4" style="color:var(--muted);">Резервных копий пока нет. Нажмите «Создать бэкап сейчас».</td>
                </tr>
            <?php endif; ?>

            <?php foreach ($backups as $b): ?>
                <tr>
                    <td style="font-family:ui-monospace,monospace;font-size:0.9rem;font-weight:600;">
                        <?= $e($b['name']) ?>
                    </td>
                    <td><?= date('d.m.Y H:i:s', $b['mtime']) ?></td>
                    <td><?= $formatSize($b['size']) ?></td>
                    <td class="actions">
                        <a href="/admin/backups/download?file=<?= urlencode($b['name']) ?>" class="btn btn-outline">Скачать</a>

                        <form method="post" action="/admin/backups/restore" style="margin:0;"
                              onsubmit="return confirm('ВНИМАНИЕ: текущие данные таблиц u38_* будут перезаписаны из этого дампа. Продолжить?');">
                            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                            <input type="hidden" name="file" value="<?= $e($b['name']) ?>">
                            <button type="submit" class="btn btn-outline">Восстановить</button>
                        </form>

                        <form method="post" action="/admin/backups/delete" style="margin:0;"
                              onsubmit="return confirm('Удалить файл резервной копии?');">
                            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                            <input type="hidden" name="file" value="<?= $e($b['name']) ?>">
                            <button type="submit" class="btn btn-danger">✕</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div style="margin-top:28px;padding-top:20px;border-top:1px solid var(--border);">
        <h2 style="font-size:1.1rem;margin:0 0 12px;">Восстановление из внешнего .sql-файла</h2>
        <form method="post" action="/admin/backups/restore" enctype="multipart/form-data"
              onsubmit="return confirm('Текущие таблицы u38_* будут перезаписаны загруженным дампом. Продолжить?');"
              style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
            <input type="file" name="sql_file" accept=".sql" required>
            <button type="submit" class="btn btn-outline">Загрузить и восстановить</button>
        </form>
    </div>
</div>
