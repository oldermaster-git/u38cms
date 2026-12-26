<style>
    .editor-wrap { border: 1px solid var(--border); border-radius: 6px; overflow: hidden; background: #fff; }
    .editor-toolbar { display: flex; flex-wrap: wrap; gap: 4px; padding: 8px; background: #f8fafc; border-bottom: 1px solid var(--border); }
    .ed-btn { padding: 5px 9px; border: 1px solid #cbd5e1; background: #fff; border-radius: 4px; cursor: pointer; font-size: 0.85rem; color: #0f172a; }
    .ed-btn:hover { background: #e2e8f0; }
    .ed-btn.active { background: #2563eb; color: #fff; border-color: #2563eb; }
    .editor-area { min-height: 300px; padding: 14px; outline: none; line-height: 1.65; }
    .editor-area img { max-width: 100%; height: auto; border-radius: 6px; margin: 8px 0; }
    .editor-area pre, .editor-area code { background: #f1f5f9; padding: 2px 6px; border-radius: 4px; font-family: monospace; }
    .editor-area blockquote { border-left: 3px solid #2563eb; margin: 10px 0; padding: 6px 14px; color: #475569; background: #f8fafc; }
    #html-source { display: none; width: 100%; min-height: 300px; border: none; border-radius: 0; padding: 14px; resize: vertical; }
    .upload-status { font-size: 0.85rem; color: #2563eb; margin-left: auto; align-self: center; }
</style>

<div class="card">
    <div class="top-bar">
        <h1><?= $e($title) ?></h1>
        <a class="btn btn-outline" href="/admin">← Назад к списку</a>
    </div>
    <?php if (!empty($error)): ?><div class="error"><?= $e($error) ?></div><?php endif; ?>
    <form id="page-form" method="post" action="<?= $page ? '/admin/pages/edit/' . $page->id : '/admin/pages/create' ?>">
        <input type="hidden" name="csrf" id="csrf-token" value="<?= $e($csrf) ?>">
        <div class="row-2">
            <div class="field"><label>Заголовок страницы *</label><input type="text" name="title" value="<?= $e($page?->title ?? '') ?>" required></div>
            <div class="field"><label>ЧПУ (slug, пусто = авто)</label><input type="text" name="slug" value="<?= $e($page?->slug ?? '') ?>" <?= ($page?->slug === 'home') ? 'readonly' : '' ?>></div>
        </div>
        <div class="row-2">
            <div class="field"><label>SEO Description</label><input type="text" name="description" value="<?= $e($page?->description ?? '') ?>"></div>
            <div class="field"><label>Порядок в меню</label><input type="number" name="sort_order" value="<?= $page?->sortOrder ?? 10 ?>"></div>
        </div>
        <div class="checks">
            <label><input type="checkbox" name="is_active" <?= ($page === null || $page->isActive) ? 'checked' : '' ?>> Опубликована</label>
            <label><input type="checkbox" name="in_menu" <?= ($page === null || $page->inMenu) ? 'checked' : '' ?>> Показывать в верхнем меню</label>
        </div>

        <div class="field">
            <label>Содержимое страницы</label>
            <div class="editor-wrap">
                <div class="editor-toolbar" id="ed-toolbar">
                    <button type="button" class="ed-btn" data-cmd="formatBlock" data-val="P" title="Обычный абзац">¶ Текст</button>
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
                    <button type="button" class="ed-btn" id="btn-source">&lt;/&gt; HTML</button>
                    <span class="upload-status" id="upload-status"></span>
                </div>
                <div id="visual-editor" class="editor-area" contenteditable="true"><?= $page?->content ?? '<p></p>' ?></div>
                <textarea id="html-source" name="content"><?= $e($page?->content ?? '') ?></textarea>
            </div>
            <input type="file" id="img-input" accept="image/jpeg,image/png,image/gif,image/webp" style="display:none;">
        </div>

        <button class="btn" type="submit">Сохранить страницу</button>
    </form>
</div>

<script>
(() => {
    const visual = document.getElementById('visual-editor');
    const source = document.getElementById('html-source');
    const form = document.getElementById('page-form');
    const btnSource = document.getElementById('btn-source');
    const imgInput = document.getElementById('img-input');
    const status = document.getElementById('upload-status');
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
        const url = prompt('Введите адрес ссылки (URL):', 'https://');
        if (url) {
            visual.focus();
            document.execCommand('createLink', false, url);
        }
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

    document.getElementById('btn-img').addEventListener('click', () => {
        if (isSourceMode) {
            alert('Переключитесь из режима HTML в визуальный режим для вставки картинки.');
            return;
        }
        imgInput.click();
    });

    imgInput.addEventListener('change', async () => {
        const file = imgInput.files[0];
        if (!file) return;

        const fd = new FormData();
        fd.append('image', file);
        fd.append('csrf', document.getElementById('csrf-token').value);

        status.textContent = 'Загрузка...';
        try {
            const res = await fetch('/admin/upload/image', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.ok) {
                visual.focus();
                document.execCommand('insertImage', false, data.url);
                status.textContent = 'Готово!';
                setTimeout(() => status.textContent = '', 2000);
            } else {
                alert(data.error || 'Ошибка загрузки');
                status.textContent = '';
            }
        } catch (e) {
            alert('Ошибка сети при загрузке');
            status.textContent = '';
        }
        imgInput.value = '';
    });

    form.addEventListener('submit', () => {
        if (!isSourceMode) {
            source.value = visual.innerHTML;
        }
    });
})();
</script>