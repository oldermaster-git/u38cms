<?php
/**
 * Управление и редактор тем оформления с нативной подсветкой синтаксиса
 * Файл: templates/admin/themes.php
 */
$isDefaultTheme = ($selectedTheme === 'default');
$hasMultipleThemes = count($themes) > 1;
?>
<style>
.u38-ce-wrap { position: relative; border: 1px solid #cbd5e1; border-radius: 8px; overflow: hidden; height: 520px; background: #fff; }
.u38-ce-wrap.is-dark { background: #0f172a; border-color: #334155; }
.u38-ce-layer {
    position: absolute; inset: 0; margin: 0; padding: 12px; border: 0; width: 100%; height: 100%;
    font: 13.5px/1.5 ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    tab-size: 4; white-space: pre; overflow: auto; box-sizing: border-box;
}
.u38-ce-pre { pointer-events: none; color: #0f172a; z-index: 1; }
.u38-ce-wrap.is-dark .u38-ce-pre { color: #e2e8f0; }
.u38-ce-ta {
    z-index: 2; background: transparent; color: transparent; caret-color: #0f172a;
    resize: none; outline: none; -webkit-text-fill-color: transparent;
}
.u38-ce-wrap.is-dark .u38-ce-ta { caret-color: #f8fafc; }
.u38-ce-ta::selection { background: rgba(37, 99, 235, 0.25); }
.tok-php { color: #dc2626; font-weight: 600; }
.tok-tag { color: #2563eb; }
.tok-str { color: #059669; }
.tok-com { color: #64748b; font-style: italic; }
.tok-kw  { color: #7c3aed; font-weight: 600; }
.u38-ce-wrap.is-dark .tok-php { color: #f87171; }
.u38-ce-wrap.is-dark .tok-tag { color: #60a5fa; }
.u38-ce-wrap.is-dark .tok-str { color: #34d399; }
.u38-ce-wrap.is-dark .tok-com { color: #94a3b8; }
.u38-ce-wrap.is-dark .tok-kw  { color: #c084fc; }
</style>

<div class="card">
    <div class="top-bar">
        <h1>Темы оформления</h1>
        <a class="btn btn-outline" href="/admin/settings">← Настройки сайта</a>
    </div>

    <?php if (!empty($flash)): ?>
        <div style="background:#dcfce7;color:#166534;padding:10px 14px;border-radius:6px;margin-bottom:16px;">✅ <?= $e($flash) ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="error"><?= $e($error) ?></div>
    <?php endif; ?>

    <div style="display:flex;gap:16px;flex-wrap:wrap;align-items:flex-end;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:14px;margin-bottom:18px;">
        <form method="get" action="/admin/themes" style="margin:0;">
            <label style="display:block;font-size:0.85rem;font-weight:600;margin-bottom:4px;">Редактируемая тема</label>
            <select name="theme" onchange="this.form.submit()" style="padding:7px 10px;border:1px solid #cbd5e1;border-radius:6px;min-width:180px;">
                <?php foreach ($themes as $th): ?>
                    <option value="<?= $e($th) ?>" <?= $selectedTheme === $th ? 'selected' : '' ?>>
                        <?= $e($th) ?><?= $th === $activeTheme ? ' (активна)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>

        <?php if ($hasMultipleThemes && $selectedTheme !== '' && $activeTheme !== $selectedTheme): ?>
            <form method="post" action="/admin/themes/activate" style="margin:0;">
                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                <input type="hidden" name="theme" value="<?= $e($selectedTheme) ?>">
                <button class="btn" type="submit">Сделать активной</button>
            </form>
        <?php elseif ($hasMultipleThemes && $activeTheme === $selectedTheme && $selectedTheme !== ''): ?>
            <span style="padding:8px 12px;background:#dcfce7;color:#166534;border-radius:6px;font-size:0.88rem;font-weight:600;">Активная тема</span>
        <?php endif; ?>

        <form method="post" action="/admin/themes/create" style="margin:0;margin-left:auto;display:flex;gap:8px;align-items:flex-end;flex-wrap:wrap;">
            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
            <input type="hidden" name="source_theme" value="<?= $e($selectedTheme) ?>">
            <div>
                <label style="display:block;font-size:0.85rem;font-weight:600;margin-bottom:4px;">Создать новую тему (клон «<?= $e($selectedTheme) ?>»)</label>
                <input type="text" name="new_theme" placeholder="my_theme" pattern="[a-zA-Z0-9_-]{2,40}" required style="padding:7px 10px;border:1px solid #cbd5e1;border-radius:6px;width:170px;">
            </div>
            <button class="btn btn-outline" type="submit">+ Создать</button>
        </form>
    </div>

    <?php if ($isDefaultTheme): ?>
        <div style="background:#fef9c3;color:#854d0e;padding:10px 14px;border-radius:6px;margin-bottom:16px;font-size:0.9rem;">
            ⚠️ Тема <strong>default</strong> обновляется вместе с ядром u38 CMS. Чтобы ваши правки не затёрлись при обновлении, создайте копию этой темы выше (например, <code>my_theme</code>) и редактируйте её.
        </div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:250px 1fr;gap:18px;align-items:start;">
        <div style="border:1px solid #e2e8f0;border-radius:8px;padding:12px;background:#f8fafc;">
            <div style="font-weight:700;font-size:0.9rem;margin-bottom:8px;">Файлы темы «<?= $e($selectedTheme) ?>»</div>
            <ul style="list-style:none;padding:0;margin:0 0 14px;font-size:0.88rem;">
                <?php foreach ($themeFiles as $tf): ?>
                    <li style="margin-bottom:4px;">
                        <a href="/admin/themes?theme=<?= urlencode($selectedTheme) ?>&file=<?= urlencode($tf) ?>"
                           style="display:block;padding:5px 8px;border-radius:5px;text-decoration:none;<?= $selectedFile === $tf ? 'background:#2563eb;color:#fff;font-weight:600;' : 'color:#1e293b;' ?>">
                            <?= $e($tf) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <form method="post" action="/admin/themes/override" style="border-top:1px solid #e2e8f0;padding-top:10px;margin:0;">
                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                <input type="hidden" name="theme" value="<?= $e($selectedTheme) ?>">
                <label style="display:block;font-size:0.8rem;font-weight:600;margin-bottom:4px;">Переопределить базовый файл:</label>
                <select name="base_file" style="width:100%;padding:6px;border:1px solid #cbd5e1;border-radius:5px;font-size:0.84rem;margin-bottom:6px;">
                    <?php foreach ($baseTemplates as $bt): ?>
                        <?php if (!in_array($bt, $themeFiles, true)): ?>
                            <option value="<?= $e($bt) ?>"><?= $e($bt) ?></option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-outline" type="submit" style="width:100%;font-size:0.84rem;">+ Добавить в тему</button>
            </form>
        </div>

        <div>
            <?php if ($selectedFile !== ''): ?>
                <form method="post" action="/admin/themes/save">
                    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                    <input type="hidden" name="theme" value="<?= $e($selectedTheme) ?>">
                    <input type="hidden" name="file" value="<?= $e($selectedFile) ?>">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:8px;">
                        <code style="font-size:0.9rem;font-weight:600;">templates/themes/<?= $e($selectedTheme) ?>/<?= $e($selectedFile) ?></code>
                        <div style="display:flex;gap:8px;align-items:center;">
                            <button type="button" class="btn btn-outline" id="toggle-editor-bg" style="font-size:0.82rem;padding:6px 10px;">🌓 Фон редактора</button>
                            <button class="btn" type="submit">Сохранить файл</button>
                        </div>
                    </div>
                    <div class="u38-ce-wrap" id="u38-ce-wrap">
                        <pre class="u38-ce-layer u38-ce-pre" id="u38-ce-pre" aria-hidden="true"></pre>
                        <textarea id="theme-code-editor" class="u38-ce-layer u38-ce-ta" name="content" spellcheck="false"><?= $e($fileContent) ?></textarea>
                    </div>
                    <div style="font-size:0.82rem;color:var(--muted);margin-top:6px;">
                        Перед сохранением автоматически проверяется синтаксис PHP и создаётся резервная копия в <code>storage/backups/</code>.
                    </div>
                </form>
                <script>
                (function(){
                    const wrap = document.getElementById('u38-ce-wrap');
                    const pre  = document.getElementById('u38-ce-pre');
                    const ta   = document.getElementById('theme-code-editor');
                    const btn  = document.getElementById('toggle-editor-bg');
                    if (!wrap || !pre || !ta) return;

                    const esc = s => s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
                    const highlight = code => {
                        let h = esc(code);
                        h = h.replace(/(\/\*[\s\S]*?\*\/|\/\/[^\n]*|&lt;!--[\s\S]*?--&gt;)/g, '<span class="tok-com">$1</span>');
                        h = h.replace(/(&lt;\?php|&lt;\?=|\?&gt;)/g, '<span class="tok-php">$1</span>');
                        h = h.replace(/(&lt;\/?[a-zA-Z0-9-]+(?:\s[^&]*?)?&gt;)/g, '<span class="tok-tag">$1</span>');
                        h = h.replace(/('(?:\\.|[^'\\])*'|"(?:\\.|[^"\\])*")/g, '<span class="tok-str">$1</span>');
                        h = h.replace(/\b(if|else|elseif|endif|foreach|endforeach|for|endfor|while|return|echo|function|use|namespace|isset|empty)\b/g, '<span class="tok-kw">$1</span>');
                        return h + (code.endsWith('\n') ? ' ' : '');
                    };

                    const sync = () => { pre.innerHTML = highlight(ta.value); };
                    ta.addEventListener('input', sync);
                    ta.addEventListener('scroll', () => { pre.scrollTop = ta.scrollTop; pre.scrollLeft = ta.scrollLeft; });
                    ta.addEventListener('keydown', e => {
                        if (e.key === 'Tab') {
                            e.preventDefault();
                            const s = ta.selectionStart, end = ta.selectionEnd;
                            ta.value = ta.value.substring(0, s) + '    ' + ta.value.substring(end);
                            ta.selectionStart = ta.selectionEnd = s + 4;
                            sync();
                        }
                    });
                    sync();

                    let isDark = localStorage.getItem('u38_editor_dark') === '1';
                    wrap.classList.toggle('is-dark', isDark);
                    if (btn) btn.addEventListener('click', () => {
                        isDark = !isDark;
                        localStorage.setItem('u38_editor_dark', isDark ? '1' : '0');
                        wrap.classList.toggle('is-dark', isDark);
                    });
                })();
                </script>
            <?php else: ?>
                <div style="padding:20px;border:1px dashed #cbd5e1;border-radius:8px;color:var(--muted);">
                    Выберите файл шаблона слева или добавьте базовый шаблон в тему.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>