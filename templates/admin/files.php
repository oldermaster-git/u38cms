<?php
/**
 * Шаблон списка файлов в панели администратора
 * Файл: templates/admin/files.php
 */
use App\Modules\Files\FileRepository;
?>
<div class="card">
    <div class="top-bar">
        <h1>Каталог файлов</h1>
        <div class="actions">
            <a href="/admin/files/categories" class="btn btn-outline">Категории</a>
            <a href="/admin/files/form" class="btn">+ Добавить файл</a>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Название / URL</th>
                <th>Категория</th>
                <th>Тип / Размер</th>
                <th style="width:90px;">Скачиваний</th>
                <th style="width:90px;">Статус</th>
                <th style="width:185px;">Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($files)): ?>
                <tr><td colspan="6" style="color:var(--muted);">Файлы ещё не добавлены.</td></tr>
            <?php endif; ?>

            <?php foreach ($files as $f): ?>
                <?php $sizeText = FileRepository::formatSize((int)$f['file_size']); ?>
                <tr>
                    <td>
                        <div style="font-weight:600;">
                            <?= $e($f['title']) ?>
                            <?php if (!empty($f['version'])): ?>
                                <span class="badge" style="margin-left:4px;">v<?= $e($f['version']) ?></span>
                            <?php endif; ?>
                        </div>
                        <a href="/files/item/<?= (int)$f['id'] ?>-<?= $e($f['slug']) ?>" target="_blank"
                           style="font-size:0.82rem;color:var(--muted);font-family:ui-monospace,monospace;">
                            /files/item/<?= (int)$f['id'] ?>-<?= $e($f['slug']) ?> ↗
                        </a>
                    </td>
                    <td style="font-size:0.9rem;"><?= $e($f['category_title'] ?? '—') ?></td>
                    <td style="font-size:0.86rem;color:#475569;">
                        <?= !empty($f['external_url']) ? '🔗 Внешняя ссылка' : strtoupper($e($f['file_ext'] ?: 'файл')) ?>
                        <?= $sizeText !== '' ? ' • ' . $e($sizeText) : '' ?>
                    </td>
                    <td><strong><?= (int)$f['downloads'] ?></strong></td>
                    <td>
                        <?= !empty($f['is_active'])
                            ? '<span class="badge badge-ok">Активен</span>'
                            : '<span class="badge">Скрыт</span>' ?>
                    </td>
                    <td class="actions">
                        <a href="/admin/files/form?id=<?= (int)$f['id'] ?>" class="btn btn-outline">Изменить</a>
                        <form method="post" action="/admin/files/delete" onsubmit="return confirm('Удалить файл?');" style="margin:0;">
                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
                            <button type="submit" class="btn btn-danger">Удалить</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
