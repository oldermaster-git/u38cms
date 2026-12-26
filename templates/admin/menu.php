<?php
/**
 * Шаблон списка пунктов навигационного меню в панели администратора
 * Файл: templates/admin/menu.php
 */
?>
<div class="card">
    <div class="top-bar">
        <h1>Навигационное меню</h1>
        <a href="/admin/menu/form?location=<?= $e($currentLoc) ?>" class="btn">+ Добавить пункт</a>
    </div>

    <div style="display:flex;gap:8px;margin-bottom:18px;border-bottom:1px solid #e2e8f0;padding-bottom:14px;flex-wrap:wrap;">
        <?php foreach ($locations as $locKey => $locTitle): ?>
            <a href="/admin/menu?location=<?= $e($locKey) ?>"
               class="btn <?= $currentLoc === $locKey ? '' : 'btn-outline' ?>">
                <?= $e($locTitle) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:80px;">Порядок</th>
                <th>Название</th>
                <th>Адрес (URL)</th>
                <th>Статус</th>
                <th style="width:190px;">Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($items)): ?>
                <tr>
                    <td colspan="5" style="color:var(--muted);">В разделе «<?= $e($locations[$currentLoc]) ?>» пока нет пунктов.</td>
                </tr>
            <?php endif; ?>

            <?php foreach ($items as $item): ?>
                <tr>
                    <td style="color:var(--muted);"><?= (int)$item['sort_order'] ?></td>
                    <td style="font-weight:<?= $item['depth'] === 0 ? '600' : '400' ?>;">
                        <?php if ($item['depth'] > 0): ?>
                            <span style="color:#94a3b8;margin-right:6px;"><?= str_repeat('— ', (int)$item['depth']) ?></span>
                        <?php endif; ?>
                        <?= $e($item['title']) ?>
                        <?php if (!empty($item['target_blank'])): ?>
                            <span style="font-size:0.8rem;color:var(--muted);" title="Открывается в новой вкладке">↗</span>
                        <?php endif; ?>
                    </td>
                    <td style="color:#475569;font-family:ui-monospace,monospace;font-size:0.88rem;">
                        <?= $e($item['url']) ?>
                    </td>
                    <td>
                        <?php if (!empty($item['is_active'])): ?>
                            <span class="badge badge-ok">Активен</span>
                        <?php else: ?>
                            <span class="badge">Скрыт</span>
                        <?php endif; ?>
                    </td>
                    <td class="actions">
                        <a href="/admin/menu/form?id=<?= (int)$item['id'] ?>" class="btn btn-outline">Изменить</a>
                        <form method="post" action="/admin/menu/delete" onsubmit="return confirm('Удалить пункт и все его подпункты?');" style="margin:0;">
                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                            <input type="hidden" name="location" value="<?= $e($currentLoc) ?>">
                            <button type="submit" class="btn btn-danger">Удалить</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
