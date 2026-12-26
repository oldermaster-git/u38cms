<?php
/**
 * Шаблон управления двухуровневым каталогом разделов справочника
 * Файл: templates/admin/reference_categories.php
 */
$isEdit = !empty($editCat);
?>
<div class="card" style="margin-bottom:24px;">
    <div class="top-bar">
        <h1><?= $isEdit ? 'Редактировать раздел' : 'Новый раздел справочника' ?></h1>
        <a href="/admin/reference" class="btn btn-outline">← К статьям справочника</a>
    </div>

    <form method="post" action="/admin/reference/categories/save">
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
        <input type="hidden" name="id" value="<?= $isEdit ? (int)$editCat['id'] : 0 ?>">

        <div class="row-2">
            <div class="field">
                <label>Название раздела *</label>
                <input type="text" name="title" required value="<?= $isEdit ? $e($editCat['title']) : '' ?>">
            </div>

            <div class="field">
                <label>Родительский раздел (1-й уровень)</label>
                <select name="parent_id" style="width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:6px;font:inherit;background:#fff;">
                    <option value="">— Корневой раздел (1-й уровень) —</option>
                    <?php foreach ($tree as $cat): ?>
                        <?php if ($isEdit && (int)$cat['id'] === (int)$editCat['id']) continue; ?>
                        <option value="<?= (int)$cat['id'] ?>" <?= ($isEdit && (int)$editCat['parent_id'] === (int)$cat['id']) ? 'selected' : '' ?>>
                            <?= $e($cat['title']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="row-2">
            <div class="field">
                <label>URL-слаг раздела *</label>
                <input type="text" name="slug" required placeholder="natural-sciences или astronomy"
                       value="<?= $isEdit ? $e($editCat['slug']) : '' ?>" style="font-family:ui-monospace,monospace;">
            </div>

            <div class="field">
                <label>Порядок сортировки</label>
                <input type="number" name="sort_order" value="<?= $isEdit ? (int)$editCat['sort_order'] : 50 ?>">
            </div>
        </div>

        <div class="field">
            <label>Описание раздела (Meta Description и вступление)</label>
            <input type="text" name="description" value="<?= $isEdit ? $e($editCat['description']) : '' ?>">
        </div>

        <div class="checks">
            <label>
                <input type="checkbox" name="is_active" value="1" <?= (!$isEdit || !empty($editCat['is_active'])) ? 'checked' : '' ?>>
                Отображать на сайте
            </label>
        </div>

        <div class="actions">
            <button type="submit" class="btn"><?= $isEdit ? 'Сохранить раздел' : 'Добавить раздел' ?></button>
            <?php if ($isEdit): ?>
                <a href="/admin/reference/categories" class="btn btn-outline">Отмена</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <h2 style="margin-top:0;font-size:1.25rem;">Структура каталога (2 уровня)</h2>
    <table>
        <thead>
            <tr>
                <th style="width:70px;">Порядок</th>
                <th>Раздел</th>
                <th>URL</th>
                <th>Статус</th>
                <th style="width:185px;">Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($tree)): ?>
                <tr><td colspan="5" style="color:var(--muted);">Разделы ещё не созданы.</td></tr>
            <?php endif; ?>

            <?php foreach ($tree as $cat): ?>
                <tr>
                    <td style="color:var(--muted);"><?= (int)$cat['sort_order'] ?></td>
                    <td style="font-weight:600;"><?= $e($cat['title']) ?></td>
                    <td style="font-family:ui-monospace,monospace;font-size:0.86rem;">/reference/<?= $e($cat['slug']) ?></td>
                    <td><?= !empty($cat['is_active']) ? '<span class="badge badge-ok">Активен</span>' : '<span class="badge">Скрыт</span>' ?></td>
                    <td class="actions">
                        <a href="/admin/reference/categories?edit=<?= (int)$cat['id'] ?>" class="btn btn-outline">Изменить</a>
                        <a href="/admin/menu/form?title=<?= urlencode((string)$cat['title']) ?>&url=<?= urlencode($catUrl) ?>" class="btn btn-outline">+ В меню</a>
                        <form method="post" action="/admin/reference/categories/delete" onsubmit="return confirm('Удалить раздел?');" style="margin:0;">
                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                            <button type="submit" class="btn btn-danger">Удалить</button>
                        </form>
                    </td>
                </tr>
                <?php foreach ($cat['children'] ?? [] as $sub): ?>
                    <tr>
                        <td style="color:var(--muted);"><?= (int)$sub['sort_order'] ?></td>
                        <td><span style="color:#94a3b8;margin-right:6px;">—</span><?= $e($sub['title']) ?></td>
                        <td style="font-family:ui-monospace,monospace;font-size:0.86rem;">/reference/<?= $e($cat['slug']) ?>/<?= $e($sub['slug']) ?></td>
                        <td><?= !empty($sub['is_active']) ? '<span class="badge badge-ok">Активен</span>' : '<span class="badge">Скрыт</span>' ?></td>
                        <td class="actions">
                            <a href="/admin/reference/categories?edit=<?= (int)$sub['id'] ?>" class="btn btn-outline">Изменить</a>
                            <form method="post" action="/admin/reference/categories/delete" onsubmit="return confirm('Удалить подраздел?');" style="margin:0;">
                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= (int)$sub['id'] ?>">
                                <button type="submit" class="btn btn-danger">Удалить</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
