<?php
/**
 * Шаблон управления клонируемыми разделами (типами контента)
 * Файл: templates/admin/ctypes.php
 */
$isEdit = !empty($editType);
$token = (string)($csrfToken ?? (isset($auth) ? $auth->csrfToken() : ''));
?>
<div class="card" style="margin-bottom:24px;">
    <div class="top-bar">
        <h1><?= $isEdit ? 'Настроить раздел' : 'Создать новый раздел сайта (Тип контента)' ?></h1>
    </div>

    <form method="post" action="/admin/ctypes/save">
        <input type="hidden" name="csrf_token" value="<?= $e($token) ?>">
        <input type="hidden" name="id" value="<?= $isEdit ? (int)$editType['id'] : 0 ?>">

        <div class="row-2">
            <div class="field">
                <label>Название раздела *</label>
                <input type="text" id="ct-title" name="title" required value="<?= $isEdit ? $e($editType['title']) : '' ?>" placeholder="Например: Новости, Обзоры, Кейсы">
            </div>

            <div class="field">
                <label>URL-префикс (латиницей) *</label>
                <input type="text" id="ct-slug" name="slug" required pattern="[a-z0-9_-]+" value="<?= $isEdit ? $e($editType['slug']) : '' ?>" placeholder="news" style="font-family:ui-monospace,monospace;">
            </div>
        </div>

        <div class="row-2">
            <div class="field">
                <label>Описание раздела (Meta Description)</label>
                <input type="text" name="description" value="<?= $isEdit ? $e($editType['description']) : '' ?>">
            </div>

            <div class="field" style="max-width:180px;">
                <label>Порядок в списке</label>
                <input type="number" name="sort_order" value="<?= $isEdit ? (int)$editType['sort_order'] : 50 ?>">
            </div>
        </div>

        <div class="checks" style="flex-wrap:wrap;">
            <label><input type="checkbox" name="has_categories" value="1" <?= (!$isEdit || !empty($editType['has_categories'])) ? 'checked' : '' ?>> Включить категории</label>
            <label><input type="checkbox" name="has_cover" value="1" <?= (!$isEdit || !empty($editType['has_cover'])) ? 'checked' : '' ?>> Включить обложки/миниатюры</label>
            <label><input type="checkbox" name="has_comments" value="1" <?= (!$isEdit || !empty($editType['has_comments'])) ? 'checked' : '' ?>> Включить комментарии</label>
            <label><input type="checkbox" name="is_active" value="1" <?= (!$isEdit || !empty($editType['is_active'])) ? 'checked' : '' ?>> Раздел активен</label>
        </div>

        <div class="actions">
            <button type="submit" class="btn"><?= $isEdit ? 'Сохранить раздел' : '+ Создать раздел' ?></button>
            <?php if ($isEdit): ?>
                <a href="/admin/ctypes" class="btn btn-outline">Отмена</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <h2 style="margin-top:0;font-size:1.25rem;">Клонированные разделы сайта</h2>
    <table>
        <thead>
            <tr>
                <th>Раздел / URL</th>
                <th>Записей</th>
                <th>Опции</th>
                <th>Статус</th>
                <th style="width:290px;">Управление</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($types)): ?>
                <tr><td colspan="5" style="color:var(--muted);">Вы ещё не создали ни одного клонированного раздела.</td></tr>
            <?php endif; ?>

            <?php foreach ($types as $t): ?>
                <tr>
                    <td>
                        <div style="font-weight:700;"><?= $e($t['title']) ?></div>
                        <a href="/<?= $e($t['slug']) ?>" target="_blank" style="font-size:0.82rem;color:var(--muted);font-family:ui-monospace,monospace;">/<?= $e($t['slug']) ?> ↗</a>
                    </td>
                    <td><strong><?= (int)$t['items_count'] ?></strong></td>
                    <td style="font-size:0.82rem;color:#475569;">
                        <?= !empty($t['has_categories']) ? 'Категории • ' : '' ?>
                        <?= !empty($t['has_cover']) ? 'Фото • ' : '' ?>
                        <?= !empty($t['has_comments']) ? 'Комментарии' : '' ?>
                    </td>
                    <td><?= !empty($t['is_active']) ? '<span class="badge badge-ok">Активен</span>' : '<span class="badge">Скрыт</span>' ?></td>
                    <td class="actions">
                        <a href="/admin/ctypes/items?ctype_id=<?= (int)$t['id'] ?>" class="btn">Записи</a>
                        <?php if (!empty($t['has_categories'])): ?>
                            <a href="/admin/ctypes/categories?ctype_id=<?= (int)$t['id'] ?>" class="btn btn-outline">Рубрики</a>
                        <?php endif; ?>
                        <a href="/admin/menu/form?title=<?= urlencode((string)$t['title']) ?>&url=<?= urlencode('/' . $t['slug']) ?>" class="btn btn-outline" title="Добавить в меню сайта">+ В меню</a>
                        <a href="/admin/ctypes?edit=<?= (int)$t['id'] ?>" class="btn btn-outline">⚙</a>
                        <form method="post" action="/admin/ctypes/delete" onsubmit="return confirm('Удалить раздел и все его записи?');" style="margin:0;">
                            <input type="hidden" name="csrf_token" value="<?= $e($token) ?>">
                            <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                            <button type="submit" class="btn btn-danger">×</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
const ctTitle = document.getElementById('ct-title');
const ctSlug = document.getElementById('ct-slug');
let ctTouched = ctSlug.value.trim() !== '';
ctSlug.addEventListener('input', () => { ctTouched = true; });
ctTitle.addEventListener('input', () => {
    if (ctTouched) return;
    const map = {'а':'a','б':'b','в':'v','г':'g','д':'d','е':'e','ё':'yo','ж':'zh','з':'z','и':'i','й':'y','к':'k','л':'l','м':'m','н':'n','о':'o','п':'p','р':'r','с':'s','т':'t','у':'u','ф':'f','х':'kh','ц':'ts','ч':'ch','ш':'sh','щ':'shch','ъ':'','ы':'y','ь':'','э':'e','ю':'yu','я':'ya'};
    ctSlug.value = ctTitle.value.toLowerCase().split('').map(c => map[c] ?? c).join('').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
});
</script>
