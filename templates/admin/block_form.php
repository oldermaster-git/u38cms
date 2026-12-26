<?php
/**
 * Шаблон формы создания и редактирования контентного блока с визуальным редактором
 * Файл: templates/admin/block_form.php
 */
$currentVisibility = $isEdit ? (string)($block['visibility'] ?? 'all') : 'all';
$isEdit = !empty($block);
$currentPosition = $isEdit ? (string)($block['position'] ?? 'none') : 'none';
$isEdit = !empty($block);
$currentPosition = $isEdit ? (string)($block['position'] ?? 'none') : 'none';
$rawVis = $isEdit ? (string)($block['visibility'] ?? 'all') : 'all';
$selectedVis = ($rawVis === '' || $rawVis === 'all')
    ? array_keys($visibilities)
    : array_map('trim', explode(',', $rawVis));
?>
<div class="card">
    <div class="top-bar">
        <h1><?= $e($title) ?></h1>
        <a href="/admin/blocks" class="btn btn-outline">← Назад к списку</a>
    </div>

    <form id="block-form" method="post" action="/admin/blocks/save">
        <input type="hidden" name="csrf_token" id="csrf-token" value="<?= $e($csrfToken) ?>">
        <input type="hidden" name="id" value="<?= $isEdit ? (int)$block['id'] : 0 ?>">

        <div class="row-2">
            <div class="field">
                <label>Название блока (для админки) *</label>
                <input type="text" name="title" required value="<?= $isEdit ? $e($block['title']) : '' ?>"
                       placeholder="Например: Текст в футере">
            </div>

            <div class="field">
                <label>Символьный код (slug) *</label>
                <input type="text" name="slug" required pattern="[a-zA-Z0-9_-]+" value="<?= $isEdit ? $e($block['slug']) : '' ?>"
                       placeholder="footer_info" style="font-family:ui-monospace,monospace;">
            </div>
        </div>

        <div class="row-2">
            <div class="field">
                <label>Позиция вывода в шаблоне</label>
                <select name="position">
                    <?php foreach ($positions as $posKey => $posLabel): ?>
                        <option value="<?= $e($posKey) ?>" <?= $currentPosition === $posKey ? 'selected' : '' ?>>
                            <?= $e($posLabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

        <div class="field">
            <label>Где показывать блок (если не выбрано ни одно — показывается везде)</label>
            <div class="checks" style="display:flex;flex-wrap:wrap;gap:14px;padding:10px 12px;background:#f8fafc;border:1px solid var(--border);border-radius:6px;">
                <?php foreach ($visibilities as $visKey => $visLabel): ?>
                    <label style="margin:0;display:inline-flex;align-items:center;gap:6px;cursor:pointer;">
                        <input type="checkbox" name="visibility[]" value="<?= $e($visKey) ?>" <?= in_array($visKey, $selectedVis, true) ? 'checked' : '' ?>>
                        <?= $e($visLabel) ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
            <div class="field">
                <label>Порядок сортировки (внутри одной позиции)</label>
                <input type="number" name="sort_order" value="<?= $isEdit ? (int)($block['sort_order'] ?? 0) : 0 ?>"
                       placeholder="0">
            </div>
        </div>

        <div class="field">
            <label>Содержимое блока</label>
            <?php $editorField = 'content'; $editorValue = $isEdit ? (string)$block['content'] : ''; $editorWithFaq = true; require __DIR__ . '/_editor.php'; ?>
        </div>

        <div class="checks">
            <label>
                <input type="checkbox" name="is_active" value="1" <?= (!$isEdit || !empty($block['is_active'])) ? 'checked' : '' ?>>
                Блок активен и выводится на сайте
            </label>
        </div>

        <button type="submit" class="btn">Сохранить блок</button>
    </form>
</div>


