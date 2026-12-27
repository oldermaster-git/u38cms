<?php
/**
 * Шаблон списка статей в панели администратора с фильтром и пагинацией
 * Файл: templates/admin/reference.php
 */
$tree = $tree ?? [];
$filterCat = $filterCat ?? 0;
$filterQuery = $filterQuery ?? '';
$page = $page ?? 1;
$totalPages = $totalPages ?? 1;
$totalItems = $totalItems ?? count($articles);
?>
<div class="card">
    <div class="top-bar">
        <h1>Статьи <span style="font-size:0.9rem;font-weight:400;color:var(--muted);">(<?= (int)$totalItems ?>)</span></h1>
        <div class="actions">
            <a href="/admin/reference/categories" class="btn btn-outline">Разделы каталога</a>
            <a href="/admin/reference/form" class="btn">+ Добавить статью</a>
        </div>
    </div>

    <form method="get" action="/admin/reference" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;align-items:center;">
        <select name="cat" style="padding:7px 10px;border:1px solid var(--border);border-radius:6px;background:#fff;min-width:200px;">
            <option value="0">Все разделы</option>
            <?php foreach ($tree as $root): ?>
                <option value="<?= (int)$root['id'] ?>" <?= $filterCat === (int)$root['id'] ? 'selected' : '' ?>>
                    <?= $e($root['title']) ?>
                </option>
                <?php foreach ($root['children'] ?? [] as $sub): ?>
                    <option value="<?= (int)$sub['id'] ?>" <?= $filterCat === (int)$sub['id'] ? 'selected' : '' ?>>
                        — <?= $e($sub['title']) ?>
                    </option>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </select>

        <input type="text" name="q" value="<?= $e($filterQuery) ?>" placeholder="Поиск по заголовку или URL..."
               style="padding:7px 10px;border:1px solid var(--border);border-radius:6px;min-width:220px;">

        <button type="submit" class="btn btn-outline">Найти</button>
        <?php if ($filterCat > 0 || $filterQuery !== ''): ?>
            <a href="/admin/reference" style="font-size:0.88rem;color:var(--muted);text-decoration:none;">Сбросить</a>
        <?php endif; ?>
    </form>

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
                <tr><td colspan="5" style="color:var(--muted);">Статьи не найдены.</td></tr>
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

    <?php if ($totalPages > 1): ?>
        <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:16px;align-items:center;">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <?php
                $query = ['page' => $i];
                if ($filterCat > 0) $query['cat'] = $filterCat;
                if ($filterQuery !== '') $query['q'] = $filterQuery;
                $url = '/admin/reference?' . http_build_query($query);
                ?>
                <?php if ($i === $page): ?>
                    <span class="btn" style="padding:5px 11px;"><?= $i ?></span>
                <?php else: ?>
                    <a href="<?= $e($url) ?>" class="btn btn-outline" style="padding:5px 11px;"><?= $i ?></a>
                <?php endif; ?>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>
