<?php if (!empty($cleared)): ?>
    <div style="background:#dcfce7;color:#166534;padding:12px 16px;border-radius:8px;margin-bottom:20px;font-weight:500;">
        ✓ Журнал аудита очищен.
    </div>
<?php endif; ?>

<div class="card">
    <div class="top-bar">
        <div>
            <h1>Журнал аудита</h1>
            <div style="color:var(--muted);font-size:0.9rem;margin-top:4px;">Показано событий: <?= count($logs) ?> (лимит — до 200 последних записей)</div>
        </div>
        <div class="actions">
            <?php if (!empty($logs)): ?>
                <form method="post" action="/admin/audit/clear" onsubmit="return confirm('Очистить весь журнал аудита?');" style="margin:0;">
                    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                    <button class="btn btn-danger" type="submit">Очистить журнал</button>
                </form>
            <?php endif; ?>
            <a class="btn btn-outline" href="/admin">← На главную</a>
        </div>
    </div>

    <?php if (!empty($logs)): ?>
        <table>
            <thead>
                <tr>
                    <th style="width:155px;">Дата и время</th>
                    <th style="width:130px;">Пользователь</th>
                    <th style="width:160px;">Событие</th>
                    <th>Подробности</th>
                    <th style="width:130px;">IP-адрес</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($logs as $row): ?>
                <?php
                    $action = (string)($row['action'] ?? '');
                    $isWarn = str_contains($action, 'fail') || str_contains($action, 'error') || str_contains($action, 'block');
                ?>
                <tr>
                    <td style="font-size:0.86rem;color:var(--muted);white-space:nowrap;">
                        <?= $e(date('d.m.Y H:i:s', strtotime((string)$row['created_at']))) ?>
                    </td>
                    <td><strong><?= $e((string)($row['username'] ?? 'system')) ?></strong></td>
                    <td>
                        <span class="badge" style="<?= $isWarn ? 'background:#fee2e2;color:#991b1b;' : '' ?>">
                            <?= $e($action) ?>
                        </span>
                    </td>
                    <td style="font-size:0.9rem;"><?= $e((string)($row['details'] ?? '')) ?></td>
                    <td><code style="font-size:0.84rem;"><?= $e((string)($row['ip_address'] ?? '')) ?></code></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p style="color:var(--muted);margin:12px 0 0;">Записей в журнале пока нет.</p>
    <?php endif; ?>
</div>
