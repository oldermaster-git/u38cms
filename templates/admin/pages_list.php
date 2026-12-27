<div class="card">
    <div class="top-bar">
        <h1>Статические страницы</h1>
        <a class="btn" href="/admin/pages/create">+ Добавить страницу</a>
    </div>
    <table>
        <thead><tr><th>Порядок</th><th>Заголовок</th><th>Адрес (URL)</th><th>Статус</th><th>Действия</th></tr></thead>
        <tbody>
        <?php foreach ($pages as $p): ?>
            <tr>
                <td><?= $p->sortOrder ?></td>
                <td><strong><?= $e($p->title) ?></strong></td>
                <td><code>/<?= $p->slug === 'home' ? '' : $e($p->slug) ?></code></td>
                <td>
                    <?php if ($p->isActive): ?><span class="badge badge-ok">Активна</span><?php else: ?><span class="badge">Скрыта</span><?php endif; ?>
                    <?php if ($p->inMenu): ?><span class="badge">В меню</span><?php endif; ?>
                </td>
                <td class="actions">
                    <a class="btn btn-outline" href="/admin/pages/edit/<?= $p->id ?>">Изменить</a>
                    <?php if ($p->slug !== 'home'): ?>
                    <form method="post" action="/admin/pages/delete/<?= $p->id ?>" onsubmit="return confirm('Удалить страницу?');" style="margin:0;">
                        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                        <button class="btn btn-danger" type="submit">Удалить</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
