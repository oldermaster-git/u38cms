<?php
/**
 * Шаблон формы создания и редактирования записи в клонированном разделе
 * Файл: templates/admin/ctype_item_form.php
 */
$isEdit = is_array($entry ?? null) && !empty($entry);
$token = (string)($csrfToken ?? (isset($auth) ? $auth->csrfToken() : ''));
?>
<div class="card">
    <div class="top-bar">
        <h1><?= $e($title) ?></h1>
        <a href="/admin/ctypes/items?ctype_id=<?= (int)$ctype['id'] ?>" class="btn btn-outline">← Назад к записям</a>
    </div>

    <form method="post" action="/admin/ctypes/item-save">
        <input type="hidden" name="csrf_token" id="csrf-token" value="<?= $e($token) ?>">
        <input type="hidden" name="ctype_id" value="<?= (int)$ctype['id'] ?>">
        <input type="hidden" name="id" value="<?= $isEdit ? (int)$entry['id'] : 0 ?>">

        <div class="row-2">
            <div class="field">
                <label>Заголовок *</label>
                <input type="text" id="ci-title" name="title" required value="<?= $isEdit ? $e($entry['title']) : '' ?>">
            </div>

            <div class="field">
                <label>URL-слаг *</label>
                <input type="text" id="ci-slug" name="slug" required value="<?= $isEdit ? $e($entry['slug']) : '' ?>" style="font-family:ui-monospace,monospace;">
            </div>
        </div>

        <div class="row-2">
            <?php if (!empty($ctype['has_categories'])): ?>
                <div class="field">
                    <label>Рубрика</label>
                    <select name="category_id" style="width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:6px;font:inherit;background:#fff;">
                        <option value="">— Без рубрики —</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int)$cat['id'] ?>" <?= ($isEdit && (int)$entry['category_id'] === (int)$cat['id']) ? 'selected' : '' ?>>
                                <?= $e($cat['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <?php if (!empty($ctype['has_cover'])): ?>
                <div class="field">
                    <label>Обложка / превью</label>
                    <div style="display:flex;gap:8px;">
                        <input type="text" name="cover" id="cover-url" value="<?= $isEdit ? $e($entry['cover']) : '' ?>" placeholder="/uploads/...">
                        <button type="button" class="btn btn-outline" id="btn-cover">Загрузить</button>
                    </div>
                    <input type="file" id="cover-input" accept="image/jpeg,image/png,image/gif,image/webp" style="display:none;">
                </div>
            <?php endif; ?>
        </div>

        <div class="field">
            <label>Краткий анонс</label>
            <textarea name="excerpt" style="min-height:70px;font-family:inherit;"><?= $isEdit ? $e($entry['excerpt']) : '' ?></textarea>
        </div>

        <div class="field">
            <label>Текст записи (HTML) *</label>
            <textarea name="content" required><?= $isEdit ? $e($entry['content']) : '' ?></textarea>
        </div>

        <div class="checks">
            <label>
                <input type="checkbox" name="is_active" value="1" <?= (!$isEdit || !empty($entry['is_active'])) ? 'checked' : '' ?>>
                Опубликована на сайте
            </label>
        </div>

        <button type="submit" class="btn">Сохранить запись</button>
    </form>
</div>

<script>
const ciTitle = document.getElementById('ci-title');
const ciSlug = document.getElementById('ci-slug');
let ciTouched = ciSlug.value.trim() !== '';
ciSlug.addEventListener('input', () => { ciTouched = true; });
ciTitle.addEventListener('input', () => {
    if (ciTouched) return;
    const map = {'а':'a','б':'b','в':'v','г':'g','д':'d','е':'e','ё':'yo','ж':'zh','з':'z','и':'i','й':'y','к':'k','л':'l','м':'m','н':'n','о':'o','п':'p','р':'r','с':'s','т':'t','у':'u','ф':'f','х':'kh','ц':'ts','ч':'ch','ш':'sh','щ':'shch','ъ':'','ы':'y','ь':'','э':'e','ю':'yu','я':'ya'};
    ciSlug.value = ciTitle.value.toLowerCase().split('').map(c => map[c] ?? c).join('').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
});

const btnCov = document.getElementById('btn-cover');
const covInp = document.getElementById('cover-input');
if (btnCov && covInp) {
    btnCov.addEventListener('click', () => covInp.click());
    covInp.addEventListener('change', async () => {
        if (!covInp.files[0]) return;
        const fd = new FormData();
        fd.append('image', covInp.files[0]);
        fd.append('csrf', document.getElementById('csrf-token').value);
        const res = await fetch('/admin/upload/image', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.ok) document.getElementById('cover-url').value = data.url;
        else alert(data.error || 'Ошибка загрузки');
        covInp.value = '';
    });
}
</script>
