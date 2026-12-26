<?php
/**
 * Шаблон встроенной статистики посещений в панели администратора
 * Файл: templates/admin/analytics.php
 */

$maxDayViews = 1;
foreach ($byDay as $d) {
    $maxDayViews = max($maxDayViews, (int)$d['views']);
}
?>
<div class="card" style="margin-bottom:20px;">
    <div class="top-bar">
        <h1 style="margin:0;">Статистика посещений</h1>
        <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
            <?php foreach ([7 => '7 дн.', 14 => '14 дн.', 30 => '30 дн.', 90 => '90 дн.'] as $d => $label): ?>
                <a href="/admin/analytics?days=<?= $d ?>"
                   class="btn <?= $days === $d ? '' : 'btn-outline' ?>"
                   style="padding:5px 10px;font-size:0.83rem;"><?= $label ?></a>
            <?php endforeach; ?>
            <form method="post" action="/admin/analytics/clear" style="margin:0 0 0 8px;"
                  onsubmit="return confirm('Очистить всю накопленную статистику посещений?');">
                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                <button type="submit" class="btn btn-danger" style="padding:5px 10px;font-size:0.83rem;">Очистить</button>
            </form>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;margin-top:16px;">
        <div style="background:#f8fafc;border:1px solid var(--border);border-radius:8px;padding:14px;">
            <div style="font-size:0.8rem;color:#64748b;">Сегодня (просмотры)</div>
            <div style="font-size:1.6rem;font-weight:700;margin-top:4px;"><?= (int)$today['views'] ?></div>
        </div>
        <div style="background:#f8fafc;border:1px solid var(--border);border-radius:8px;padding:14px;">
            <div style="font-size:0.8rem;color:#64748b;">Сегодня (уникальные)</div>
            <div style="font-size:1.6rem;font-weight:700;margin-top:4px;"><?= (int)$today['uniques'] ?></div>
        </div>
        <div style="background:#f8fafc;border:1px solid var(--border);border-radius:8px;padding:14px;">
            <div style="font-size:0.8rem;color:#64748b;">За <?= $days ?> дн. (просмотры)</div>
            <div style="font-size:1.6rem;font-weight:700;margin-top:4px;"><?= (int)$totals['total_views'] ?></div>
        </div>
        <div style="background:#f8fafc;border:1px solid var(--border);border-radius:8px;padding:14px;">
            <div style="font-size:0.8rem;color:#64748b;">За <?= $days ?> дн. (уникальные)</div>
            <div style="font-size:1.6rem;font-weight:700;margin-top:4px;"><?= (int)$totals['total_uniques'] ?></div>
        </div>
    </div>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:20px;">
    <div class="card">
        <h2 style="margin:0 0 12px;font-size:1.1rem;">Посещаемость по дням</h2>
        <?php if (empty($byDay)): ?>
            <p style="color:#64748b;margin:0;">Данных за выбранный период пока нет.</p>
        <?php else: ?>
            <table style="width:100%;border-collapse:collapse;font-size:0.88rem;">
                <thead>
                    <tr style="border-bottom:1px solid var(--border);text-align:left;">
                        <th style="padding:6px;">Дата</th>
                        <th style="padding:6px;">График</th>
                        <th style="padding:6px;text-align:right;">Просм. / Уник.</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($byDay as $row): ?>
                        <?php $pct = (int)round(((int)$row['views'] / $maxDayViews) * 100); ?>
                        <tr style="border-bottom:1px solid var(--border);">
                            <td style="padding:6px;white-space:nowrap;"><?= date('d.m.Y', strtotime((string)$row['visit_date'])) ?></td>
                            <td style="padding:6px;width:45%;">
                                <div style="background:#e2e8f0;border-radius:4px;height:8px;overflow:hidden;">
                                    <div style="background:#2563eb;height:100%;width:<?= $pct ?>%;"></div>
                                </div>
                            </td>
                            <td style="padding:6px;text-align:right;white-space:nowrap;">
                                <strong><?= (int)$row['views'] ?></strong> / <?= (int)$row['uniques'] ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2 style="margin:0 0 12px;font-size:1.1rem;">Популярные страницы (ТОП-25)</h2>
        <?php if (empty($topPages)): ?>
            <p style="color:#64748b;margin:0;">Данных пока нет.</p>
        <?php else: ?>
            <table style="width:100%;border-collapse:collapse;font-size:0.88rem;">
                <thead>
                    <tr style="border-bottom:1px solid var(--border);text-align:left;">
                        <th style="padding:6px;">URL страницы</th>
                        <th style="padding:6px;text-align:right;">Просм. / Уник.</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($topPages as $p): ?>
                        <tr style="border-bottom:1px solid var(--border);">
                            <td style="padding:6px;word-break:break-all;">
                                <a href="<?= $e($p['path']) ?>" target="_blank" rel="noopener"><?= $e($p['path']) ?></a>
                            </td>
                            <td style="padding:6px;text-align:right;white-space:nowrap;">
                                <strong><?= (int)$p['views'] ?></strong> / <?= (int)$p['uniques'] ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
