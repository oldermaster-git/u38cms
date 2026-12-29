<?php
/**
 * Шаблон формы создания и редактирования статьи блога (с полем тегов, выравниванием и вставкой блоков)
 * Файл: templates/admin/blog_post_form.php
 */
?>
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
                <label style="display:flex;justify-content:space-between;align-items:center;"><span>Категория *</span><a href="/admin/blog/categories" style="font-size:0.82rem;font-weight:400;">+ Управление категориями</a></label>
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
            <?php $editorField = 'content'; $editorValue = (string)($post?->content ?? ''); $editorWithBlocks = true; require __DIR__ . '/_editor.php'; ?>
        </div>
        <button class="btn" type="submit">Сохранить статью</button>
    </form>
</div>

