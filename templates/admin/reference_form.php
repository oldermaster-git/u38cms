<?php
/**
 * Шаблон формы создания и редактирования статьи справочника (с визуальным редактором и загрузкой изображений)
 * Файл: templates/admin/reference_form.php
 */
$isEdit = !empty($article);
?>
<style>
    .editor-wrap { border: 1px solid var(--border); border-radius: 6px; overflow: hidden; background: #fff; }
    .editor-toolbar { display: flex; flex-wrap: wrap; gap: 4px; padding: 8px; background: #f8fafc; border-bottom: 1px solid var(--border); align-items: center; }
    .ed-btn { padding: 5px 9px; border: 1px solid #cbd5e1; background: #fff; border-radius: 4px; cursor: pointer; font-size: 0.85rem; color: #0f172a; }
    .ed-btn:hover { background: #e2e8f0; }
    .ed-btn.active { background: #2563eb; color: #fff; border-color: #2563eb; }
    .editor-toolbar select.ed-btn { width: auto; padding: 4px 8px; }
    .editor-area { min-height: 280px; padding: 14px; outline: none; line-height: 1.65; }
    .editor-area img { max-width: 100%; height: auto; border-radius: 6px; margin: 8px 0; }
    #html-source { display: none; width: 100%; min-height: 280px; border: none; padding: 14px; }
    select { width: 100%; padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font: inherit; background: #fff; }
</style>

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
            <div class="editor-wrap">
                <div class="editor-toolbar" id="ed-toolbar">
                    <button type="button" class="ed-btn" data-cmd="formatBlock" data-val="P">¶ Текст</button>
                    <button type="button" class="ed-btn" data-cmd="formatBlock" data-val="H2"><b>H2</b></button>
                    <button type="button" class="ed-btn" data-cmd="formatBlock" data-val="H3"><b>H3</b></button>
                    <button type="button" class="ed-btn" data-cmd="bold"><b>Ж</b></button>
                    <button type="button" class="ed-btn" data-cmd="italic"><i>К</i></button>
                    <button type="button" class="ed-btn" data-cmd="insertUnorderedList">• Список</button>
                    <button type="button" class="ed-btn" data-cmd="insertOrderedList">1. Список</button>
                    <button type="button" class="ed-btn" data-cmd="justifyLeft" title="По левому краю">По левому</button>
                    <button type="button" class="ed-btn" data-cmd="justifyCenter" title="По центру">По центру</button>
                    <button type="button" class="ed-btn" data-cmd="formatBlock" data-val="BLOCKQUOTE">❝ Цитата</button>
                    <button type="button" class="ed-btn" id="btn-link">🔗 Ссылка</button>
                    <button type="button" class="ed-btn" id="btn-img">🖼 Картинка</button>
                    <?php $allBlocks = isset($availableBlocks) ? $availableBlocks() : []; ?>
                    <?php if (!empty($allBlocks)): ?>
                    <select id="btn-insert-block" class="ed-btn" title="Вставить блок в текст">
                        <option value="">🧩 Вставить блок...</option>
                        <?php foreach ($allBlocks as $b): ?>
                            <option value="<?= $e($b['slug']) ?>"><?= $e($b['title']) ?> ([block:<?= $e($b['slug']) ?>])</option>
                        <?php endforeach; ?>
                    </select>
                    <?php endif; ?>
                    <button type="button" class="ed-btn" id="btn-source">&lt;/&gt; HTML</button>
                </div>
                <div id="visual-editor" class="editor-area" contenteditable="true"><?= $isEdit ? $article['content'] : '<p></p>' ?></div>
                <textarea id="html-source" name="content"><?= $isEdit ? $e($article['content']) : '' ?></textarea>
            </div>
            <input type="file" id="img-input" accept="image/jpeg,image/png,image/gif,image/webp" style="display:none;">
            <input type="file" id="cover-input" accept="image/jpeg,image/png,image/gif,image/webp" style="display:none;">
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
(() => {
    const visual = document.getElementById('visual-editor');
    const source = document.getElementById('html-source');
    const form = document.getElementById('ref-form');
    const btnSource = document.getElementById('btn-source');
    const imgInput = document.getElementById('img-input');
    const coverInput = document.getElementById('cover-input');
    let isSourceMode = false;

    document.querySelectorAll('#ed-toolbar [data-cmd]').forEach(btn => {
        btn.addEventListener('click', () => {
            if (isSourceMode) return;
            visual.focus();
            document.execCommand(btn.dataset.cmd, false, btn.dataset.val || null);
        });
    });

    document.getElementById('btn-link').addEventListener('click', () => {
        if (isSourceMode) return;
        const url = prompt('Введите URL:', 'https://');
        if (url) { visual.focus(); document.execCommand('createLink', false, url); }
    });

    btnSource.addEventListener('click', () => {
        isSourceMode = !isSourceMode;
        if (isSourceMode) {
            source.value = visual.innerHTML;
            visual.style.display = 'none';
            source.style.display = 'block';
            btnSource.classList.add('active');
        } else {
            visual.innerHTML = source.value;
            source.style.display = 'none';
            visual.style.display = 'block';
            btnSource.classList.remove('active');
        }
    });

    async function uploadFile(file, onSuccess) {
        const fd = new FormData();
        fd.append('image', file);
        fd.append('csrf', document.getElementById('csrf-token').value);
        try {
            const res = await fetch('/admin/upload/image', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.ok) onSuccess(data.url);
            else alert(data.error || 'Ошибка загрузки');
        } catch (err) {
            alert('Ошибка загрузки: ' + err.message);
        }
    }

    document.getElementById('btn-img').addEventListener('click', () => !isSourceMode && imgInput.click());
    imgInput.addEventListener('change', () => {
        if (imgInput.files[0]) uploadFile(imgInput.files[0], url => { visual.focus(); document.execCommand('insertImage', false, url); });
        imgInput.value = '';
    });

    document.getElementById('btn-cover').addEventListener('click', () => coverInput.click());
    coverInput.addEventListener('change', () => {
        if (coverInput.files[0]) uploadFile(coverInput.files[0], url => document.getElementById('cover-url').value = url);
        coverInput.value = '';
    });

    const blockSelect = document.getElementById('btn-insert-block');
    if (blockSelect) {
        blockSelect.addEventListener('change', () => {
            const slug = blockSelect.value;
            if (!slug) return;
            const tag = '[block:' + slug + ']';
            if (isSourceMode) {
                source.value += '\n' + tag;
            } else {
                visual.focus();
                document.execCommand('insertText', false, tag);
            }
            blockSelect.value = '';
        });
    }
    const titleInp = form.querySelector('input[name="title"]');
    const slugInp = form.querySelector('input[name="slug"]');
    let slugTouched = slugInp.value.trim() !== '';
    slugInp.addEventListener('input', () => { slugTouched = true; });
    titleInp.addEventListener('input', () => {
        if (slugTouched) return;
        const map = {'а':'a','б':'b','в':'v','г':'g','д':'d','е':'e','ё':'yo','ж':'zh','з':'z','и':'i','й':'y','к':'k','л':'l','м':'m','н':'n','о':'o','п':'p','р':'r','с':'s','т':'t','у':'u','ф':'f','х':'kh','ц':'ts','ч':'ch','ш':'sh','щ':'shch','ъ':'','ы':'y','ь':'','э':'e','ю':'yu','я':'ya'};
        slugInp.value = titleInp.value.toLowerCase().split('').map(c => map[c] ?? c).join('').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
    });

    form.addEventListener('submit', () => {
        if (!isSourceMode) source.value = visual.innerHTML;
    });
})();
</script>
