<?php
/**
 * Шаблон управления категориями каталога файлов
 * Файл: templates/admin/file_categories.php
 */
$isEdit = !empty($editCat);
?>
<div class="card" style="margin-bottom:24px;">
    <div class="top-bar">
        <h1><?= $isEdit ? 'Редактировать категорию' : 'Новая категория файлов' ?></h1>
        <a href="/admin/files" class="btn btn-outline">← К списку файлов</a>
    </div>

    <form method="post" action="/admin/files/categories/save">
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
        <input type="hidden" name="id" value="<?= $isEdit ? (int)$editCat['id'] : 0 ?>">

        <div class="row-2">
            <div class="field">
                <label>Название категории *</label>
                <input type="text" id="fcat-title" name="title" required value="<?= $isEdit ? $e($editCat['title']) : '' ?>">
            </div>

            <div class="field">
                <label>URL-слаг *</label>
                <input type="text" id="fcat-slug" name="slug" required value="<?= $isEdit ? $e($editCat['slug']) : '' ?>" style="font-family:ui-monospace,monospace;">
            </div>
        </div>

        <div class="row-2">
            <div class="field">
                <label>Описание категории</label>
                <input type="text" name="description" value="<?= $isEdit ? $e($editCat['description']) : '' ?>">
            </div>

            <div class="field" style="max-width:180px;">
                <label>Порядок сортировки</label>
                <input type="number" name="sort_order" value="<?= $isEdit ? (int)$editCat['sort_order'] : 50 ?>">
            </div>
        </div>

        <div class="checks">
            <label>
                <input type="checkbox" name="is_active" value="1" <?= (!$isEdit || !empty($editCat['is_active'])) ? 'checked' : '' ?>>
                Отображать на сайте
            </label>
        </div>

        <div class="actions">
            <button type="submit" class="btn"><?= $isEdit ? 'Сохранить' : 'Добавить категорию' ?></button>
            <?php if ($isEdit): ?>
                <a href="/admin/files/categories" class="btn btn-outline">Отмена</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <h2 style="margin-top:0;font-size:1.2rem;">Список категорий</h2>
    <table>
        <thead>
            <tr>
                <th style="width:70px;">Порядок</th>
                <th>Название</th>
                <th>URL</th>
                <th>Статус</th>
                <th style="width:185px;">Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($categories)): ?>
                <tr><td colspan="5" style="color:var(--muted);">Категории ещё не созданы.</td></tr>
            <?php endif; ?>
            <?php foreach ($categories as $cat): ?>
                <tr>
                    <td style="color:var(--muted);"><?= (int)$cat['sort_order'] ?></td>
                    <td style="font-weight:600;"><?= $e($cat['title']) ?></td>
                    <td style="font-family:ui-monospace,monospace;font-size:0.86rem;">/files/<?= $e($cat['slug']) ?></td>
                    <td><?= !empty($cat['is_active']) ? '<span class="badge badge-ok">Активна</span>' : '<span class="badge">Скрыта</span>' ?></td>
                    <td class="actions">
                        <a href="/admin/files/categories?edit=<?= (int)$cat['id'] ?>" class="btn btn-outline">Изменить</a>
                        <a href="/admin/menu/form?title=<?= urlencode((string)$cat['title']) ?>&url=<?= urlencode('/files/' . $cat['slug']) ?>" class="btn btn-outline">+ В меню</a>
                        <form method="post" action="/admin/files/categories/delete" onsubmit="return confirm('Удалить категорию?');" style="margin:0;">
                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                            <button type="submit" class="btn btn-danger">Удалить</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
const fcTitle = document.getElementById('fcat-title');
const fcSlug = document.getElementById('fcat-slug');
let fcTouched = fcSlug.value.trim() !== '';
fcSlug.addEventListener('input', () => { fcTouched = true; });
fcTitle.addEventListener('input', () => {
    if (fcTouched) return;
    const map = {'а':'a','б':'b','в':'v','г':'g','д':'d','е':'e','ё':'yo','ж':'zh','з':'z','и':'i','й':'y','к':'k','л':'l','м':'m','н':'n','о':'o','п':'p','р':'r','с':'s','т':'t','у':'u','ф':'f','х':'kh','ц':'ts','ч':'ch','ш':'sh','щ':'shch','ъ':'','ы':'y','ь':'','э':'e','ю':'yu','я':'ya'};
    fcSlug.value = fcTitle.value.toLowerCase().split('').map(c => map[c] ?? c).join('').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
});
</script>
