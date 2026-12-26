<?php
/**
 * Шаблон формы создания и редактирования пункта меню
 * Файл: templates/admin/menu_form.php
 */
$isEdit = !empty($item['id']);
$currentParents = $parentsByLoc[$currentLoc] ?? [];
?>
<div class="card">
    <div class="top-bar">
        <h1><?= $e($title) ?></h1>
        <a href="/admin/menu?location=<?= $e($currentLoc) ?>" class="btn btn-outline">← Назад к списку</a>
    </div>

    <form method="post" action="/admin/menu/save">
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
        <input type="hidden" name="id" value="<?= $isEdit ? (int)$item['id'] : 0 ?>">

        <div class="row-2">
            <div class="field">
                <label>Расположение меню *</label>
                <select id="menu-location" name="location" style="width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:6px;font:inherit;background:#fff;">
                    <?php foreach ($locations as $locKey => $locTitle): ?>
                        <option value="<?= $e($locKey) ?>" <?= $currentLoc === $locKey ? 'selected' : '' ?>>
                            <?= $e($locTitle) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label>Родительский пункт (для подменю)</label>
                <select id="menu-parent" name="parent_id" style="width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:6px;font:inherit;background:#fff;">
                    <option value="">— Корневой уровень —</option>
                    <?php foreach ($currentParents as $parent): ?>
                        <option value="<?= (int)$parent['id'] ?>"
                            <?= ($isEdit && (int)$item['parent_id'] === (int)$parent['id']) ? 'selected' : '' ?>>
                            <?= $e($parent['label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="field">
            <label>Быстрый выбор из разделов сайта</label>
            <select id="quick-link" style="width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:6px;font:inherit;background:#f8fafc;">
                <option value="">— Автозаполнение из страниц или рубрик —</option>
                <optgroup label="Страницы">
                    <?php foreach ($pages as $p): ?>
                        <?php $pUrl = ($p['slug'] === 'home' || $p['slug'] === 'Home') ? '/' : '/' . ltrim((string)$p['slug'], '/'); ?>
                        <option value="<?= $e($pUrl) ?>" data-title="<?= $e($p['title']) ?>">
                            <?= $e($p['title']) ?> (<?= $e($pUrl) ?>)
                        </option>
                    <?php endforeach; ?>
                </optgroup>
                <optgroup label="Фотогалерея">
                        <option value="/albums" data-title="Фотоальбомы">Все фотоальбомы (/albums)</option>
                        <?php foreach ($albums ?? [] as $alb): ?>
                            <?php $aUrl = '/albums/' . ltrim((string)$alb['slug'], '/'); ?>
                            <option value="<?= $e($aUrl) ?>" data-title="<?= $e($alb['title']) ?>">
                                <?= $e($alb['title']) ?> (<?= $e($aUrl) ?>)
                            </option>
                        <?php endforeach; ?>
                </optgroup>
                <optgroup label="Каталог файлов">
                    <option value="/files" data-title="Файлы">Весь каталог файлов (/files)</option>
                    <?php foreach ($fileCats ?? [] as $fc): ?>
                        <?php $fUrl = '/files/' . ltrim((string)$fc['slug'], '/'); ?>
                        <option value="<?= $e($fUrl) ?>" data-title="<?= $e($fc['title']) ?>">
                            <?= $e($fc['title']) ?> (<?= $e($fUrl) ?>)
                        </option>
                    <?php endforeach; ?>
                </optgroup>

                <optgroup label="Рубрики блога">
                    <?php foreach ($categories as $cat): ?>
                        <?php $cUrl = '/blog/' . ltrim((string)$cat['slug'], '/'); ?>
                        <option value="<?= $e($cUrl) ?>" data-title="<?= $e($cat['title']) ?>">
                            <?= $e($cat['title']) ?> (<?= $e($cUrl) ?>)
                        </option>
                    <?php endforeach; ?>
                </optgroup>
            </select>
        </div>

        <div class="row-2">
            <div class="field">
                <label>Название пункта *</label>
                <input type="text" id="menu-title" name="title" required
                       value="<?= $isEdit ? $e($item['title']) : '' ?>">
            </div>

            <div class="field">
                <label>Адрес (URL) *</label>
                <input type="text" id="menu-url" name="url" required placeholder="/about или https://..."
                       value="<?= $isEdit ? $e($item['url']) : '' ?>"
                       style="font-family:ui-monospace,monospace;">
            </div>
        </div>

        <div class="field" style="max-width:180px;">
            <label>Порядок сортировки</label>
            <input type="number" name="sort_order" value="<?= $isEdit ? (int)$item['sort_order'] : 50 ?>">
        </div>

        <div class="checks">
            <label>
                <input type="checkbox" name="is_active" value="1" <?= (!$isEdit || !empty($item['is_active'])) ? 'checked' : '' ?>>
                Отображать на сайте
            </label>
            <label>
                <input type="checkbox" name="target_blank" value="1" <?= ($isEdit && !empty($item['target_blank'])) ? 'checked' : '' ?>>
                Открывать в новой вкладке
            </label>
        </div>

        <button type="submit" class="btn">Сохранить пункт меню</button>
    </form>
</div>

<script>
const parentsByLoc = <?= json_encode($parentsByLoc, JSON_UNESCAPED_UNICODE) ?>;

document.getElementById('menu-location').addEventListener('change', function () {
    const parentSelect = document.getElementById('menu-parent');
    const list = parentsByLoc[this.value] || [];
    parentSelect.innerHTML = '<option value="">— Корневой уровень —</option>';
    list.forEach(item => {
        const opt = document.createElement('option');
        opt.value = item.id;
        opt.textContent = item.label;
        parentSelect.appendChild(opt);
    });
});

document.getElementById('quick-link').addEventListener('change', function () {
    const opt = this.options[this.selectedIndex];
    if (!opt.value) return;
    document.getElementById('menu-url').value = opt.value;
    const titleInput = document.getElementById('menu-title');
    if (!titleInput.value.trim()) {
        titleInput.value = opt.dataset.title || '';
    }
});
</script>
