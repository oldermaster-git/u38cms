<?php
/**
 * Шаблон формы создания и редактирования статьи справочника (с визуальным редактором и загрузкой изображений)
 * Файл: templates/admin/reference_form.php
 */
$isEdit = !empty($article);
?>
<div class="card">
    <div class="top-bar">
        <h1><?= $e($title) ?></h1>
        <a href="/admin/reference" class="btn btn-outline">← Назад к статьям</a>
    </div>

    <form id="ref-form" method="post" action="/admin/reference/save">
        <input type="hidden" name="csrf_token" id="csrf-token" value="<?= $e($csrfToken) ?>">
        <input type="hidden" name="id" value="<?= $isEdit ? (int)$article['id'] : 0 ?>">

        <div class="row-2">
            <div class="field">
                <label>Заголовок статьи *</label>
                <input type="text" name="title" required value="<?= $isEdit ? $e($article['title']) : '' ?>">
            </div>

            <div class="field">
                <label>Раздел каталога *</label>
                <select name="category_id" required>
                    <option value="">— Выберите раздел —</option>
                    <?php foreach ($tree as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>" <?= ($isEdit && (int)$article['category_id'] === (int)$cat['id']) ? 'selected' : '' ?>>
                            <?= $e($cat['title']) ?>
                        </option>
                        <?php foreach ($cat['children'] ?? [] as $sub): ?>
                            <option value="<?= (int)$sub['id'] ?>" <?= ($isEdit && (int)$article['category_id'] === (int)$sub['id']) ? 'selected' : '' ?>>
                                — <?= $e($sub['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="row-2">
            <div class="field">
                <label>URL-слаг (без .html) *</label>
                <input type="text" name="slug" required placeholder="how-aristarchus-measured-the-planets"
                       value="<?= $isEdit ? $e($article['slug']) : '' ?>" style="font-family:ui-monospace,monospace;">
            </div>

            <div class="field">
                <label>Обложка</label>
                <div style="display:flex; gap:8px;">
                    <input type="text" name="cover" id="cover-url" placeholder="/uploads/..." value="<?= $isEdit ? $e($article['cover']) : '' ?>">
                    <button type="button" class="btn btn-outline" id="btn-cover">Загрузить</button>
                </div>
            </div>
        </div>

        <div class="field">
            <label>Meta Description (для SEO)</label>
            <input type="text" name="description" value="<?= $isEdit ? $e($article['description']) : '' ?>">
        </div>

        <div class="field">
            <label>Краткий анонс (в списке раздела)</label>
            <textarea name="excerpt" style="min-height:70px;font-family:inherit;"><?= $isEdit ? $e($article['excerpt']) : '' ?></textarea>
        </div>

        <div class="field">
            <label>Текст статьи *</label>
            <?php $editorField = 'content'; $editorValue = $isEdit ? (string)$article['content'] : ''; $editorWithBlocks = true; require __DIR__ . '/_editor.php'; ?>
        </div>
        <div class="row-2">
            <div class="field" style="max-width:180px;">
                <label>Порядок сортировки</label>
                <input type="number" name="sort_order" value="<?= $isEdit ? (int)$article['sort_order'] : 50 ?>">
            </div>
            <div class="checks" style="align-items:center;">
                <label>
                    <input type="checkbox" name="is_active" value="1" <?= (!$isEdit || !empty($article['is_active'])) ? 'checked' : '' ?>>
                    Опубликована на сайте
                </label>
            </div>
        </div>

        <button type="submit" class="btn">Сохранить статью</button>
    </form>
</div>

<script>
(()=>{const f=document.querySelector("form"),t=f?.querySelector("input[name='title']"),s=f?.querySelector("input[name='slug']");if(!t||!s)return;let touch=s.value.trim()!=="";s.addEventListener("input",()=>touch=true);t.addEventListener("input",()=>{if(touch)return;const m={"а":"a","б":"b","в":"v","г":"g","д":"d","е":"e","ё":"yo","ж":"zh","з":"z","и":"i","й":"y","к":"k","л":"l","м":"m","н":"n","о":"o","п":"p","р":"r","с":"s","т":"t","у":"u","ф":"f","х":"kh","ц":"ts","ч":"ch","ш":"sh","щ":"shch","ъ":"","ы":"y","ь":"","э":"e","ю":"yu","я":"ya"};s.value=t.value.toLowerCase().split("").map(c=>m[c]??c).join("").replace(/[^a-z0-9]+/g,"-").replace(/^-+|-+$/g,"");});})();
</script>

