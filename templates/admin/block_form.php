<?php
/**
 * Шаблон формы создания и редактирования контентного блока с визуальным редактором
 * Файл: templates/admin/block_form.php
 */
$hasBlock = !empty($block);
$isEdit = $hasBlock && !empty($block['id']);
$currentPosition = $hasBlock ? (string)($block['position'] ?? 'none') : 'none';
$rawVis = $hasBlock ? (string)($block['visibility'] ?? 'all') : 'all';
$selectedVis = ($rawVis === '' || $rawVis === 'all')
    ? array_keys($visibilities)
    : array_map('trim', explode(',', $rawVis));
?>
<div class="card">
    <div class="top-bar">
        <h1><?= $e($title) ?></h1>
        <div class="actions">
            <a href="/admin" class="btn btn-outline">← На главную</a>
            <a href="/admin/blocks" class="btn btn-outline">Все блоки</a>
        </div>
    </div>

    <form id="block-form" method="post" action="/admin/blocks/save">
        <input type="hidden" name="csrf_token" id="csrf-token" value="<?= $e($csrfToken) ?>">
        <input type="hidden" name="id" value="<?= $isEdit ? (int)$block['id'] : 0 ?>">

        <div class="row-2" style="align-items:start;margin-bottom:16px;">
            <!-- Левая колонка: Название -> Slug -> Позиция + Порядок -->
            <div style="display:flex;flex-direction:column;gap:12px;">
                <div class="field" style="margin:0;">
                    <label>Название блока (для админки) *</label>
                    <input type="text" name="title" required value="<?= $hasBlock ? $e((string)($block['title'] ?? '')) : '' ?>"
                           placeholder="Например: Информация или счётчики">
                </div>

                <div class="field" style="margin:0;">
                    <label>Символьный код (slug) *</label>
                    <input type="text" name="slug" required pattern="[a-zA-Z0-9_-]+" value="<?= $hasBlock ? $e((string)($block['slug'] ?? '')) : '' ?>"
                           placeholder="my_block" style="font-family:ui-monospace,monospace;">
                </div>

                <div style="display:grid;grid-template-columns:1fr 95px;gap:12px;">
                    <div class="field" style="margin:0;">
                        <label>Позиция вывода</label>
                        <select name="position" style="width:100%;padding:9px 12px;border:1px solid #cbd5e1;border-radius:6px;font:inherit;background:#fff;">
                            <?php foreach ($positions as $posKey => $posLabel): ?>
                                <option value="<?= $e($posKey) ?>" <?= $currentPosition === $posKey ? 'selected' : '' ?>>
                                    <?= $e($posLabel) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field" style="margin:0;">
                        <label>Порядок</label>
                        <input type="number" name="sort_order" value="<?= $hasBlock ? (int)($block['sort_order'] ?? 10) : 10 ?>" placeholder="10">
                    </div>
                </div>
            </div>

            <!-- Правая колонка: Видимость -->
            <div class="field" style="margin:0;">
                <label>Где показывать блок (ничего не выбрано = везде)</label>
                <div class="checks" style="display:flex;flex-direction:column;gap:9px;margin:0;padding:12px 14px;background:#f8fafc;border:1px solid var(--border);border-radius:6px;">
                    <?php foreach ($visibilities as $visKey => $visLabel): ?>
                        <label style="margin:0;display:flex;align-items:center;gap:8px;cursor:pointer;">
                            <input type="checkbox" name="visibility[]" value="<?= $e($visKey) ?>" <?= in_array($visKey, $selectedVis, true) ? 'checked' : '' ?>>
                            <?= $e($visLabel) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="field">
            <label>Содержимое блока</label>
            <?php $editorField = 'content'; $editorValue = $hasBlock ? (string)($block['content'] ?? '') : ''; $editorWithFaq = true; require __DIR__ . '/_editor.php'; ?>
        </div>

        <div class="checks">
            <label>
                <input type="checkbox" name="is_active" value="1" <?= (!$hasBlock || !empty($block['is_active'])) ? 'checked' : '' ?>>
                Блок активен и выводится на сайте
            </label>
        </div>

        <button type="submit" class="btn">Сохранить блок</button>
    </form>
</div>
