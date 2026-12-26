<?php
/**
 * Шаблон списка входящих сообщений обратной связи в админке
 * Файл: templates/admin/feedback.php
 */
$totalCount = (int)($totalCount ?? count($messages));
$unreadCount = (int)($unreadCount ?? count(array_filter($messages, static fn(array $m): bool => empty($m['is_read']))));
?>
<div class="card">
    <div class="top-bar">
        <div>
            <h1>Обратная связь</h1>
            <div style="font-size:0.88rem;color:var(--muted);margin-top:4px;">
                Всего сообщений: <strong><?= $totalCount ?></strong>
                <?php if ($unreadCount >= 1): ?>
                    • Новых: <strong style="color:var(--accent);"><?= $unreadCount ?></strong>
                <?php endif; ?>
            </div>
        </div>

    <?php if (empty($messages)): ?>
        <p style="color:var(--muted);">Входящих сообщений пока нет.</p>
    <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:14px;">
            <?php foreach ($messages as $m): ?>
                <?php $isNew = empty($m['is_read']); ?>
                <div style="border:1px solid <?= $isNew ? '#93c5fd' : 'var(--border)' ?>;background:<?= $isNew ? '#eff6ff' : '#fff' ?>;border-radius:10px;padding:16px 18px;">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;margin-bottom:10px;">
                        <div>
                            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                <strong><?= $e($m['name']) ?></strong>
                                <a href="mailto:<?= $e($m['email']) ?>" style="color:var(--accent);font-size:0.9rem;text-decoration:none;">
                                    <?= $e($m['email']) ?>
                                </a>
                                <?php if ($isNew): ?>
                                    <span class="badge" style="background:#2563eb;color:#fff;">Новое</span>
                                <?php else: ?>
                                    <span class="badge">Прочитано</span>
                                <?php endif; ?>
                            </div>
                            <?php if ((string)$m['subject'] !== ''): ?>
                                <div style="font-weight:600;margin-top:4px;font-size:0.95rem;">
                                    Тема: <?= $e($m['subject']) ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div style="font-size:0.82rem;color:var(--muted);text-align:right;">
                            <div><?= date('d.m.Y H:i', strtotime((string)$m['created_at'])) ?></div>
                            <?php if ((string)$m['ip'] !== ''): ?>
                                <div style="font-family:ui-monospace,monospace;">IP: <?= $e($m['ip']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div style="background:#fff;border:1px solid var(--border);border-radius:8px;padding:12px 14px;white-space:pre-line;font-size:0.95rem;color:#1e293b;margin-bottom:12px;">
                        <?= $e($m['message']) ?>
                    </div>

                    <div class="actions">
                        <?php if ($isNew): ?>
                            <form method="post" action="/admin/feedback/read" style="margin:0;">
                                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                                <button type="submit" class="btn btn-outline">Отметить прочитанным</button>
                            </form>
                        <?php endif; ?>

                        <form method="post" action="/admin/feedback/delete" onsubmit="return confirm('Удалить это сообщение?');" style="margin:0;">
                            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                            <button type="submit" class="btn btn-danger">Удалить</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php
        $baseUrl = '/admin/feedback';
        require __DIR__ . '/pagination.php';
        ?>
    <?php endif; ?>
</div>

