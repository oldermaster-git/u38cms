<?php
/**
 * Шаблон списка статей справочника в панели администратора
 * Файл: templates/admin/reference.php
 */
?>
<div class="card">
    <div class="top-bar">
        <h1>Справочник — Статьи</h1>
        <div class="actions">
            <a href="/admin/reference/categories" class="btn btn-outline">Разделы каталога</a>
            <a href="/admin/reference/form" class="btn">+ Добавить статью</a>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Заголовок / URL</th>
                <th>Раздел</th>
                <th style="width:80px;">Просм.</th>
                <th style="width:90px;">Статус</th>
                <th style="width:185px;">Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($articles)): ?>
                <tr><td colspan="5" style="color:var(--muted);">Статьи справочника ещё не добавлены.</td></tr>
            <?php endif; ?>

            <?php foreach ($articles as $art): ?>
                <tr>
                    <td>
                        <div style="font-weight:600;"><?= $e($art['title']) ?></div>
                        <a href="/reference/<?= $e($art['slug']) ?>.html" target="_blank"
                           style="font-size:0.82rem;color:var(--muted);font-family:ui-monospace,monospace;">
                            /reference/<?= $e($art['slug']) ?>.html ↗
                        </a>
                    </td>
                    <td style="font-size:0.9rem;">
                        <?php if (!empty($art['parent_title'])): ?>
                            <span style="color:var(--muted);"><?= $e($art['parent_title']) ?> /</span>
                        <?php endif; ?>
                        <?= $e($art['category_title'] ?? '—') ?>
                    </td>
                    <td style="color:var(--muted);"><?= (int)$art['views'] ?></td>
                    <td>
                        <?= !empty($art['is_active'])
                            ? '<span class="badge badge-ok">Активна</span>'
                            : '<span class="badge">Скрыта</span>' ?>
                    </td>
                    <td class="actions">
                        <a href="/admin/reference/form?id=<?= (int)$art['id'] ?>" class="btn btn-outline">Изменить</a>
                        <form method="post" action="/admin/reference/delete" onsubmit="return confirm('Удалить статью?');" style="margin:0;">
                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= (int)$art['id'] ?>">
                            <button type="submit" class="btn btn-danger">Удалить</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
