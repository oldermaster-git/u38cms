<?php
/**
 * Шаблон управления рубриками клонированного раздела
 * Файл: templates/admin/ctype_categories.php
 */
$isEdit = !empty($editCat);
$token = (string)($csrfToken ?? (isset($auth) ? $auth->csrfToken() : ''));
?>
<div class="card" style="margin-bottom:24px;">
    <div class="top-bar">
        <h1><?= $e($ctype['title']) ?> — <?= $isEdit ? 'Редактировать рубрику' : 'Новая рубрика' ?></h1>
        <a href="/admin/ctypes/items?ctype_id=<?= (int)$ctype['id'] ?>" class="btn btn-outline">← К записям раздела</a>
    </div>

    <form method="post" action="/admin/ctypes/categories/save">
        <input type="hidden" name="csrf_token" value="<?= $e($token) ?>">
        <input type="hidden" name="ctype_id" value="<?= (int)$ctype['id'] ?>">
        <input type="hidden" name="id" value="<?= $isEdit ? (int)$editCat['id'] : 0 ?>">

        <div class="row-2">
            <div class="field">
                <label>Название рубрики *</label>
                <input type="text" id="cc-title" name="title" required value="<?= $isEdit ? $e($editCat['title']) : '' ?>">
            </div>
            <div class="field">
                <label>URL-слаг *</label>
                <input type="text" id="cc-slug" name="slug" required value="<?= $isEdit ? $e($editCat['slug']) : '' ?>" style="font-family:ui-monospace,monospace;">
            </div>
        </div>

        <div class="row-2">
            <div class="field">
                <label>Описание</label>
                <input type="text" name="description" value="<?= $isEdit ? $e($editCat['description']) : '' ?>">
            </div>
            <div class="field" style="max-width:180px;">
                <label>Порядок</label>
                <input type="number" name="sort_order" value="<?= $isEdit ? (int)$editCat['sort_order'] : 50 ?>">
            </div>
        </div>

        <div class="checks">
            <label><input type="checkbox" name="is_active" value="1" <?= (!$isEdit || !empty($editCat['is_active'])) ? 'checked' : '' ?>> Отображать на сайте</label>
        </div>

        <div class="actions">
            <button type="submit" class="btn"><?= $isEdit ? 'Сохранить' : 'Добавить рубрику' ?></button>
            <?php if ($isEdit): ?><a href="/admin/ctypes/categories?ctype_id=<?= (int)$ctype['id'] ?>" class="btn btn-outline">Отмена</a><?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <table>
        <thead><tr><th>Порядок</th><th>Название</th><th>URL</th><th>Статус</th><th style="width:185px;">Действия</th></tr></thead>
        <tbody>
            <?php if (empty($categories)): ?><tr><td colspan="5" style="color:var(--muted);">Рубрики ещё не созданы.</td></tr><?php endif; ?>
            <?php foreach ($categories as $cat): ?>
                <tr>
                    <td style="color:var(--muted);"><?= (int)$cat['sort_order'] ?></td>
                    <td style="font-weight:600;"><?= $e($cat['title']) ?></td>
                    <td style="font-family:ui-monospace,monospace;font-size:0.86rem;">/<?= $e($ctype['slug']) ?>/cat/<?= $e($cat['slug']) ?></td>
                    <td><?= !empty($cat['is_active']) ? '<span class="badge badge-ok">Активна</span>' : '<span class="badge">Скрыта</span>' ?></td>
                    <td class="actions">
                        <a href="/admin/ctypes/categories?ctype_id=<?= (int)$ctype['id'] ?>&edit=<?= (int)$cat['id'] ?>" class="btn btn-outline">Изменить</a>
                        <form method="post" action="/admin/ctypes/categories/delete" onsubmit="return confirm('Удалить рубрику?');" style="margin:0;">
                            <input type="hidden" name="csrf_token" value="<?= $e($token) ?>">
                            <input type="hidden" name="ctype_id" value="<?= (int)$ctype['id'] ?>">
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
const ccTitle = document.getElementById('cc-title');
const ccSlug = document.getElementById('cc-slug');
let ccTouched = ccSlug.value.trim() !== '';
ccSlug.addEventListener('input', () => { ccTouched = true; });
ccTitle.addEventListener('input', () => {
    if (ccTouched) return;
    const map = {'а':'a','б':'b','в':'v','г':'g','д':'d','е':'e','ё':'yo','ж':'zh','з':'z','и':'i','й':'y','к':'k','л':'l','м':'m','н':'n','о':'o','п':'p','р':'r','с':'s','т':'t','у':'u','ф':'f','х':'kh','ц':'ts','ч':'ch','ш':'sh','щ':'shch','ъ':'','ы':'y','ь':'','э':'e','ю':'yu','я':'ya'};
    ccSlug.value = ccTitle.value.toLowerCase().split('').map(c => map[c] ?? c).join('').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
});
</script>
