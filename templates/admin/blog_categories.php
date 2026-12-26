<?php
/**
 * Шаблон управления категориями блога в панели администратора
 * Файл: templates/admin/blog_categories.php
 */
?>
<div class="card" style="margin-bottom:20px;">
    <div class="top-bar">
        <h1><?= $editCat ? 'Редактирование категории' : 'Новая категория' ?></h1>
        <a class="btn btn-outline" href="/admin/blog">← К статьям</a>
    </div>

    <form method="post" action="/admin/blog/categories/save">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
        <input type="hidden" name="id" value="<?= $editCat?->id ?? 0 ?>">

        <div class="row-2">
            <div class="field">
                <label>Название *</label>
                <input type="text" name="title" value="<?= $e($editCat?->title ?? '') ?>" required>
            </div>
            <div class="field">
                <label>ЧПУ (slug, пусто = авто)</label>
                <input type="text" name="slug" value="<?= $e($editCat?->slug ?? '') ?>">
            </div>
        </div>

        <div class="row-2">
            <div class="field">
                <label>Описание</label>
                <input type="text" name="description" value="<?= $e($editCat?->description ?? '') ?>">
            </div>
            <div class="field">
                <label>Порядок</label>
                <input type="number" name="sort_order" value="<?= $editCat?->sortOrder ?? 10 ?>">
            </div>
        </div>

        <div class="actions">
            <button class="btn" type="submit">Сохранить категорию</button>
            <?php if ($editCat): ?>
                <a class="btn btn-outline" href="/admin/blog/categories">Отмена</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <h1>Список категорий</h1>
    <table>
        <thead>
            <tr>
                <th>Порядок</th>
                <th>Название</th>
                <th>URL</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($categories as $c): ?>
                <tr>
                    <td><?= $c->sortOrder ?></td>
                    <td><strong><?= $e($c->title) ?></strong></td>
                    <td><code>/blog/<?= $e($c->slug) ?></code></td>
                    <td class="actions">
                        <a class="btn btn-outline" href="/admin/blog/categories/edit/<?= $c->id ?>">Изменить</a>
                        <form method="post" action="/admin/blog/categories/delete/<?= $c->id ?>" onsubmit="return confirm('Удалить категорию?');" style="margin:0;">
                            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                            <button class="btn btn-danger" type="submit">Удалить</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
