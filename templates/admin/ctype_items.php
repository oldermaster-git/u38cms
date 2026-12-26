<?php
/**
 * Шаблон списка записей внутри клонированного раздела
 * Файл: templates/admin/ctype_items.php
 */
$token = (string)($csrfToken ?? (isset($auth) ? $auth->csrfToken() : ''));
?>
<div class="card">
    <div class="top-bar">
        <h1><?= $e($ctype['title']) ?> — Записи</h1>
        <div class="actions">
            <a href="/admin/ctypes" class="btn btn-outline">← Все разделы</a>
            <?php if (!empty($ctype['has_categories'])): ?>
                <a href="/admin/ctypes/categories?ctype_id=<?= (int)$ctype['id'] ?>" class="btn btn-outline">Рубрики</a>
            <?php endif; ?>
            <a href="/admin/ctypes/item-form?ctype_id=<?= (int)$ctype['id'] ?>" class="btn">+ Добавить запись</a>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Заголовок / URL</th>
                <?php if (!empty($ctype['has_categories'])): ?><th>Рубрика</th><?php endif; ?>
                <th style="width:80px;">Просм.</th>
                <th style="width:90px;">Статус</th>
                <th style="width:185px;">Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($items)): ?>
                <tr><td colspan="5" style="color:var(--muted);">Записей в этом разделе пока нет.</td></tr>
            <?php endif; ?>

            <?php foreach ($items as $row): ?>
                <tr>
                    <td>
                        <div style="font-weight:600;"><?= $e($row['title']) ?></div>
                        <a href="/<?= $e($ctype['slug']) ?>/<?= $e($row['slug']) ?>" target="_blank" style="font-size:0.82rem;color:var(--muted);font-family:ui-monospace,monospace;">
                            /<?= $e($ctype['slug']) ?>/<?= $e($row['slug']) ?> ↗
                        </a>
                    </td>
                    <?php if (!empty($ctype['has_categories'])): ?>
                        <td style="font-size:0.9rem;"><?= $e($row['category_title'] ?? '—') ?></td>
                    <?php endif; ?>
                    <td style="color:var(--muted);"><?= (int)$row['views'] ?></td>
                    <td><?= !empty($row['is_active']) ? '<span class="badge badge-ok">Активна</span>' : '<span class="badge">Скрыта</span>' ?></td>
                    <td class="actions">
                        <a href="/admin/ctypes/item-form?ctype_id=<?= (int)$ctype['id'] ?>&id=<?= (int)$row['id'] ?>" class="btn btn-outline">Изменить</a>
                        <form method="post" action="/admin/ctypes/item-delete" onsubmit="return confirm('Удалить запись?');" style="margin:0;">
                            <input type="hidden" name="csrf_token" value="<?= $e($token) ?>">
                            <input type="hidden" name="ctype_id" value="<?= (int)$ctype['id'] ?>">
                            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                            <button type="submit" class="btn btn-danger">Удалить</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
