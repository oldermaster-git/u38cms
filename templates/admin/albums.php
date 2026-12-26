<?php
/**
 * Шаблон списка фотоальбомов в панели администратора
 * Файл: templates/admin/albums.php
 */
?>
<div class="card">
    <div class="top-bar">
        <h1>Фотоальбомы</h1>
        <a href="/admin/albums/form" class="btn">+ Создать альбом</a>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:70px;">Порядок</th>
                <th>Альбом / URL</th>
                <th style="width:110px;">Фотографий</th>
                <th style="width:100px;">Статус</th>
                <th style="width:270px;">Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($albums)): ?>
                <tr><td colspan="5" style="color:var(--muted);">Фотоальбомы ещё не созданы.</td></tr>
            <?php endif; ?>

            <?php foreach ($albums as $alb): ?>
                <tr>
                    <td style="color:var(--muted);"><?= (int)$alb['sort_order'] ?></td>
                    <td>
                        <div style="font-weight:600;"><?= $e($alb['title']) ?></div>
                        <a href="/albums/<?= $e($alb['slug']) ?>" target="_blank"
                           style="font-size:0.82rem;color:var(--muted);font-family:ui-monospace,monospace;">
                            /albums/<?= $e($alb['slug']) ?> ↗
                        </a>
                    </td>
                    <td><strong><?= (int)$alb['photos_count'] ?></strong></td>
                    <td>
                        <?= !empty($alb['is_active'])
                            ? '<span class="badge badge-ok">Активен</span>'
                            : '<span class="badge">Скрыт</span>' ?>
                    </td>
                    <td class="actions">
                        <a href="/admin/albums/photos?album_id=<?= (int)$alb['id'] ?>" class="btn">Фотографии</a>
                        <a href="/admin/albums/form?id=<?= (int)$alb['id'] ?>" class="btn btn-outline">Настройки</a>
                        <a href="/admin/menu/form?title=<?= urlencode((string)$alb['title']) ?>&url=<?= urlencode('/albums/' . $alb['slug']) ?>" class="btn btn-outline">+ В меню</a>
                        <form method="post" action="/admin/albums/delete" onsubmit="return confirm('Удалить альбом и все фото в нём?');" style="margin:0;">
                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= (int)$alb['id'] ?>">
                            <button type="submit" class="btn btn-danger">×</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
