<?php
/**
 * Шаблон формы создания и редактирования статьи блога (с полем тегов, выравниванием и вставкой блоков)
 * Файл: templates/admin/blog_post_form.php
 */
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
    select, input[type="datetime-local"] { width: 100%; padding: 9px 12px; border: 1px solid var(--border); border-radius: 6px; font: inherit; background: #fff; }
</style>

<div class="card">
    <div class="top-bar">
        <h1><?= $e($title) ?></h1>
        <a class="btn btn-outline" href="/admin/blog">← К списку статей</a>
    </div>
    <?php if (!empty($error)): ?><div class="error"><?= $e($error) ?></div><?php endif; ?>
    <form id="post-form" method="post" action="<?= $post ? '/admin/blog/edit/' . $post->id : '/admin/blog/create' ?>">
        <input type="hidden" name="csrf" id="csrf-token" value="<?= $e($csrf) ?>">
        <div class="row-2">
            <div class="field"><label>Заголовок статьи *</label><input type="text" name="title" value="<?= $e($post?->title ?? '') ?>" required></div>
            <div class="field"><label>ЧПУ (slug, пусто = авто)</label><input type="text" name="slug" value="<?= $e($post?->slug ?? '') ?>"></div>
        </div>
        <div class="row-2">
            <div class="field">
                <label>Категория *</label>
                <select name="category_id" required>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c->id ?>" <?= ($post?->categoryId === $c->id) ? 'selected' : '' ?>><?= $e($c->title) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Дата публикации</label>
                <input type="datetime-local" name="published_at" value="<?= $post ? date('Y-m-d\TH:i', strtotime($post->publishedAt)) : date('Y-m-d\TH:i') ?>">
            </div>
        </div>
        <div class="row-2">
            <div class="field"><label>SEO Description</label><input type="text" name="description" value="<?= $e($post?->description ?? '') ?>"></div>
            <div class="field">
                <label>Обложка</label>
                <div style="display:flex; gap:8px;">
                    <input type="text" name="cover" id="cover-url" value="<?= $e($post?->cover ?? '') ?>" placeholder="/uploads/...">
                    <button type="button" class="btn btn-outline" id="btn-cover">Загрузить</button>
                </div>
            </div>
        </div>
        <div class="checks">
            <label><input type="checkbox" name="is_active" <?= ($post === null || $post->isActive) ? 'checked' : '' ?>> Опубликована</label>
        </div>
        <div class="field">
            <label>Краткий анонс</label>
            <textarea name="excerpt" style="min-height: 90px; font-family: inherit;"><?= $e($post?->excerpt ?? '') ?></textarea>
        </div>
        <div class="field">
            <label>Полный текст статьи</label>
            <div class="editor-wrap">
                <div class="editor-toolbar" id="ed-toolbar">
                    <button type="button" class="ed-btn" data-cmd="formatBlock" data-val="P">¶ Текст</button>
                    <button type="button" class="ed-btn" data-cmd="formatBlock" data-val="H2"><b>H2</b></button>
                    <button type="button" class="ed-btn" data-cmd="formatBlock" data-val="H3"><b>H3</b></button>
                    <button type="button" class="ed-btn" data-cmd="bold"><b>Ж</b></button>
                    <button type="button" class="ed-btn" data-cmd="italic"><i>К</i></button>
                    <button type="button" class="ed-btn" data-cmd="insertUnorderedList">• Список</button>
                    <button type="button" class="ed-btn" data-cmd="insertOrderedList">1. Список</button>
                    <button type="button" class="ed-btn" data-cmd="justifyLeft" title="По левому краю" aria-label="По левому краю">
                        <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" style="vertical-align:-2px;"><path d="M2 3h12v1.5H2V3zm0 3.5h8V8H2V6.5zm0 3.5h12v1.5H2V10zm0 3.5h8V15H2v-1.5z"/></svg>
                    </button>
                    <button type="button" class="ed-btn" data-cmd="justifyCenter" title="По центру" aria-label="По центру">
                        <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" style="vertical-align:-2px;"><path d="M2 3h12v1.5H2V3zm2 3.5h8V8H4V6.5zM2 10h12v1.5H2V10zm2 3.5h8V15H4v-1.5z"/></svg>
                    </button>
                    <button type="button" class="ed-btn" data-cmd="justifyRight" title="По правому краю" aria-label="По правому краю">
                        <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" style="vertical-align:-2px;"><path d="M2 3h12v1.5H2V3zm4 3.5h8V8H6V6.5zM2 10h12v1.5H2V10zm4 3.5h8V15H6v-1.5z"/></svg>
                    </button>
                    <button type="button" class="ed-btn" data-cmd="justifyFull" title="По ширине" aria-label="По ширине">
                        <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" style="vertical-align:-2px;"><path d="M2 3h12v1.5H2V3zm0 3.5h12V8H2V6.5zm0 3.5h12v1.5H2V10zm0 3.5h12V15H2v-1.5z"/></svg>
                    </button>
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
                <div id="visual-editor" class="editor-area" contenteditable="true"><?= $post?->content ?? '<p></p>' ?></div>
                <textarea id="html-source" name="content"><?= $e($post?->content ?? '') ?></textarea>
            </div>
            <input type="file" id="img-input" accept="image/jpeg,image/png,image/gif,image/webp" style="display:none;">
            <input type="file" id="cover-input" accept="image/jpeg,image/png,image/gif,image/webp" style="display:none;">
        </div>
        <button class="btn" type="submit">Сохранить статью</button>
    </form>
</div>
<script>
(() => {
    const visual = document.getElementById('visual-editor');
    const source = document.getElementById('html-source');
    const form = document.getElementById('post-form');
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

    form.addEventListener('submit', () => {
        if (!isSourceMode) source.value = visual.innerHTML;
    });
})();
</script>
