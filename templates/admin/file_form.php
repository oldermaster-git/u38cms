<?php
/**
 * Шаблон формы создания и редактирования файла (загрузка с диска или внешняя ссылка)
 * Файл: templates/admin/file_form.php
 */
$isEdit = is_array($item ?? null) && !empty($item);
$token = (string)($csrfToken ?? $csrf ?? (isset($auth) ? $auth->csrfToken() : ''));
$categories = is_array($categories ?? null) ? $categories : [];
?>
<div class="card">
    <div class="top-bar">
        <h1><?= $e((string)($title ?? 'Добавить файл')) ?></h1>
        <a href="/admin/files" class="btn btn-outline">← Назад к файлам</a>
    </div>

    <form id="file-form" method="post" action="/admin/files/save" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" id="csrf-token" value="<?= $e($token) ?>">
        <input type="hidden" name="id" value="<?= $isEdit ? (int)$item['id'] : 0 ?>">

        <div class="row-2">
            <div class="field">
                <label>Название файла *</label>
                <input type="text" id="file-title" name="title" required value="<?= $isEdit ? $e($item['title']) : '' ?>">
            </div>

            <div class="field">
                <label>Категория *</label>
                <select name="category_id" required style="width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:6px;font:inherit;background:#fff;">
                    <option value="">— Выберите категорию —</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>" <?= ($isEdit && (int)$item['category_id'] === (int)$cat['id']) ? 'selected' : '' ?>>
                            <?= $e($cat['title']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="row-2">
            <div class="field">
                <label>URL-слаг *</label>
                <input type="text" id="file-slug" name="slug" required value="<?= $isEdit ? $e($item['slug']) : '' ?>" style="font-family:ui-monospace,monospace;">
            </div>

            <div class="field" style="max-width:200px;">
                <label>Версия (необязательно)</label>
                <input type="text" name="version" placeholder="1.0.0" value="<?= $isEdit ? $e($item['version']) : '' ?>">
            </div>
        </div>

        <div class="row-2">
            <div class="field">
                <label>Загрузить файл с компьютера (ZIP, PDF, DOC, MP3...)</label>
                <input type="file" name="upload_file" style="padding:6px 0;">
                <?php if ($isEdit && !empty($item['file_name'])): ?>
                    <div style="font-size:0.84rem;color:#166534;margin-top:4px;">
                        Текущий файл: <strong><?= $e($item['file_name']) ?></strong>
                    </div>
                <?php endif; ?>
            </div>

            <div class="field">
                <label>Или внешняя ссылка на скачивание (если файл на облаке/GitHub)</label>
                <input type="text" name="external_url" placeholder="https://..." value="<?= $isEdit ? $e($item['external_url']) : '' ?>" style="font-family:ui-monospace,monospace;">
            </div>
        </div>

        <div class="field">
            <label>Краткий анонс (в списке каталога)</label>
            <textarea name="excerpt" style="min-height:70px;font-family:inherit;"><?= $isEdit ? $e($item['excerpt']) : '' ?></textarea>
        </div>

        <div class="field">
            <label>Подробное описание (HTML)</label>
            <?php $editorField = 'description'; $editorValue = $isEdit ? (string)$item['description'] : ''; $editorWithBlocks = true; require __DIR__ . '/_editor.php'; ?>
        </div>

        <div class="row-2">
            <div class="field" style="max-width:180px;">
                <label>Порядок сортировки</label>
                <input type="number" name="sort_order" value="<?= $isEdit ? (int)$item['sort_order'] : 50 ?>">
            </div>
            <div class="checks" style="align-items:center;">
                <label>
                    <input type="checkbox" name="is_active" value="1" <?= (!$isEdit || !empty($item['is_active'])) ? 'checked' : '' ?>>
                    Опубликован на сайте
                </label>
            </div>
        </div>

        <button type="submit" class="btn">Сохранить файл</button>
    </form>
</div>

<script>
const fTitle = document.getElementById('file-title');
const fSlug = document.getElementById('file-slug');
let fSlugTouched = fSlug.value.trim() !== '';
fSlug.addEventListener('input', () => { fSlugTouched = true; });
fTitle.addEventListener('input', () => {
    if (fSlugTouched) return;
    const map = {'а':'a','б':'b','в':'v','г':'g','д':'d','е':'e','ё':'yo','ж':'zh','з':'z','и':'i','й':'y','к':'k','л':'l','м':'m','н':'n','о':'o','п':'p','р':'r','с':'s','т':'t','у':'u','ф':'f','х':'kh','ц':'ts','ч':'ch','ш':'sh','щ':'shch','ъ':'','ы':'y','ь':'','э':'e','ю':'yu','я':'ya'};
    fSlug.value = fTitle.value.toLowerCase().split('').map(c => map[c] ?? c).join('').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
});
</script>

