<?php
/**
 * Шаблон формы создания и редактирования фотоальбома
 * Файл: templates/admin/album_form.php
 */
$isEdit = !empty($album);
?>
<div class="card">
    <div class="top-bar">
        <h1><?= $e($title) ?></h1>
        <a href="/admin/albums" class="btn btn-outline">← Назад к альбомам</a>
    </div>

    <form method="post" action="/admin/albums/save">
        <input type="hidden" name="csrf_token" id="csrf-token" value="<?= $e($csrfToken) ?>">
        <input type="hidden" name="id" value="<?= $isEdit ? (int)$album['id'] : 0 ?>">

        <div class="row-2">
            <div class="field">
                <label>Название альбома *</label>
                <input type="text" name="title" required value="<?= $isEdit ? $e($album['title']) : '' ?>" placeholder="Например: Цитаты блогеров">
            </div>

            <div class="field">
                <label>URL-слаг *</label>
                <input type="text" name="slug" required value="<?= $isEdit ? $e($album['slug']) : '' ?>" placeholder="blogers" style="font-family:ui-monospace,monospace;">
            </div>
        </div>

        <div class="row-2">
            <div class="field">
                <label>Обложка альбома (если пусто — берётся первое фото)</label>
                <div style="display:flex;gap:8px;">
                    <input type="text" name="cover" id="cover-url" value="<?= $isEdit ? $e($album['cover']) : '' ?>" placeholder="/uploads/...">
                    <button type="button" class="btn btn-outline" id="btn-cover">Загрузить</button>
                </div>
                <input type="file" id="cover-input" accept="image/jpeg,image/png,image/gif,image/webp" style="display:none;">
            </div>

            <div class="field" style="max-width:180px;">
                <label>Порядок сортировки</label>
                <input type="number" name="sort_order" value="<?= $isEdit ? (int)$album['sort_order'] : 50 ?>">
            </div>
        </div>

        <div class="field">
            <label>Описание альбома</label>
            <textarea name="description" style="min-height:90px;font-family:inherit;"><?= $isEdit ? $e($album['description']) : '' ?></textarea>
        </div>

        <div class="checks">
            <label>
                <input type="checkbox" name="is_active" value="1" <?= (!$isEdit || !empty($album['is_active'])) ? 'checked' : '' ?>>
                Альбом активен и виден на сайте
            </label>
        </div>

        <button type="submit" class="btn">Сохранить альбом</button>
    </form>
</div>

<script>
const coverInput = document.getElementById('cover-input');
document.getElementById('btn-cover').addEventListener('click', () => coverInput.click());
coverInput.addEventListener('change', async () => {
    if (!coverInput.files[0]) return;
    const fd = new FormData();
    fd.append('image', coverInput.files[0]);
    fd.append('csrf', document.getElementById('csrf-token').value);
    const res = await fetch('/admin/upload/image', { method: 'POST', body: fd });
    const data = await res.json();
    if (data.ok) document.getElementById('cover-url').value = data.url;
    else alert(data.error || 'Ошибка загрузки');
    coverInput.value = '';
});
const albTitle = document.querySelector('input[name="title"]');
const albSlug = document.querySelector('input[name="slug"]');
let albSlugTouched = albSlug.value.trim() !== '';
albSlug.addEventListener('input', () => { albSlugTouched = true; });
albTitle.addEventListener('input', () => {
    if (albSlugTouched) return;
    const map = {'а':'a','б':'b','в':'v','г':'g','д':'d','е':'e','ё':'yo','ж':'zh','з':'z','и':'i','й':'y','к':'k','л':'l','м':'m','н':'n','о':'o','п':'p','р':'r','с':'s','т':'t','у':'u','ф':'f','х':'kh','ц':'ts','ч':'ch','ш':'sh','щ':'shch','ъ':'','ы':'y','ь':'','э':'e','ю':'yu','я':'ya'};
    albSlug.value = albTitle.value.toLowerCase().split('').map(c => map[c] ?? c).join('').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
});
</script>
