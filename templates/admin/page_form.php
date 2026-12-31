<div class="card">
    <div class="top-bar">
        <h1><?= $e($title) ?></h1>
        <a class="btn btn-outline" href="<?= ($page?->slug === 'home') ? '/admin' : '/admin/pages' ?>">← Назад к списку</a>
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
            <?php $editorField = 'content'; $editorValue = (string)($page?->content ?? ''); $editorWithBlocks = true; require __DIR__ . '/_editor.php'; ?>
        </div>

        <button class="btn" type="submit">Сохранить страницу</button>
    </form>
</div>


