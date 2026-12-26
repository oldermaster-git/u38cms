<?php
/**
 * Шаблон управления 301/302-редиректами в панели администратора
 * Файл: templates/admin/redirects.php
 */
?>
<div class="card" style="margin-bottom:20px;">
    <h1 style="margin:0 0 14px;">Редиректы 301 / 302</h1>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger" style="margin-bottom:14px;"><?= $e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="/admin/redirects/store"
          style="display:grid;grid-template-columns:1fr 1.2fr 120px auto;gap:10px;align-items:end;">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
        <div>
            <label style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:4px;">Откуда (путь) *</label>
            <input type="text" name="source_path" placeholder="/old-page" required
                   style="width:100%;padding:8px 10px;border:1px solid var(--border);border-radius:6px;">
        </div>
        <div>
            <label style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:4px;">Куда (путь или полный URL) *</label>
            <input type="text" name="target_url" placeholder="/new-page или https://..." required
                   style="width:100%;padding:8px 10px;border:1px solid var(--border);border-radius:6px;">
        </div>
        <div>
            <label style="display:block;font-size:0.82rem;font-weight:600;margin-bottom:4px;">Код</label>
            <select name="status_code" style="width:100%;padding:8px 10px;border:1px solid var(--border);border-radius:6px;">
                <option value="301">301 (Пост.)</option>
                <option value="302">302 (Врем.)</option>
            </select>
        </div>
        <button type="submit" class="btn">+ Добавить</button>
    </form>
</div>

<div class="card">
    <?php if (empty($redirects)): ?>
        <p style="color:#64748b;margin:0;">Правила редиректов пока не добавлены.</p>
    <?php else: ?>
        <table style="width:100%;border-collapse:collapse;font-size:0.9rem;">
            <thead>
                <tr style="border-bottom:2px solid var(--border);text-align:left;">
                    <th style="padding:8px;">Откуда</th>
                    <th style="padding:8px;">Куда</th>
                    <th style="padding:8px;">Код</th>
                    <th style="padding:8px;">Переходы</th>
                    <th style="padding:8px;">Статус</th>
                    <th style="padding:8px;text-align:right;">Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($redirects as $r): ?>
                    <tr style="border-bottom:1px solid var(--border);">
                        <td style="padding:8px;"><code><?= $e($r['source_path']) ?></code></td>
                        <td style="padding:8px;word-break:break-all;"><?= $e($r['target_url']) ?></td>
                        <td style="padding:8px;"><span class="badge"><?= (int)$r['status_code'] ?></span></td>
                        <td style="padding:8px;font-weight:600;"><?= (int)$r['hits'] ?></td>
                        <td style="padding:8px;">
                            <?php if ((int)$r['is_active'] === 1): ?>
                                <span class="badge badge-ok">Активен</span>
                            <?php else: ?>
                                <span class="badge">Выключен</span>
                            <?php endif; ?>
                        </td>
                        <td style="padding:8px;text-align:right;white-space:nowrap;">
                            <form method="post" action="/admin/redirects/toggle" style="display:inline;">
                                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                <button type="submit" class="btn btn-outline" style="padding:4px 8px;font-size:0.8rem;">
                                    <?= (int)$r['is_active'] === 1 ? 'Выкл' : 'Вкл' ?>
                                </button>
                            </form>
                            <form method="post" action="/admin/redirects/delete" style="display:inline;"
                                  onsubmit="return confirm('Удалить правило редиректа?');">
                                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                <button type="submit" class="btn btn-danger" style="padding:4px 8px;font-size:0.8rem;">✕</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
