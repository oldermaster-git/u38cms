<?php
/**
 * Шаблон списка контентных блоков и быстрых виджетов комментариев
 * Файл: templates/admin/blocks.php
 */
?>
<div class="card" style="margin-bottom:24px;">
    <h2 style="margin:0 0 6px;font-size:1.15rem;">Быстрые виджеты комментариев</h2>
    <p style="margin:0 0 14px;color:var(--muted);font-size:0.9rem;">
        Отметьте нужные блоки галочкой и выберите место вывода (по умолчанию показываются на главной и в каталоге соответствующего раздела).
    </p>

    <form method="post" action="/admin/blocks/presets">
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">

        <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:16px;">
            <?php foreach ($presets as $pSlug => $pData): ?>
                <div style="display:flex;justify-content:space-between;align-items:center;gap:16px;padding:10px 14px;border:1px solid var(--border);border-radius:8px;background:#f8fafc;flex-wrap:wrap;">
                    <label style="margin:0;display:inline-flex;align-items:center;gap:10px;cursor:pointer;font-weight:600;">
                        <input type="checkbox" name="preset_active[<?= $e($pSlug) ?>]" value="1" <?= !empty($pData['active']) ? 'checked' : '' ?>>
                        <?= $e($pData['label']) ?>
                    </label>

                    <select name="preset_position[<?= $e($pSlug) ?>]" style="padding:6px 10px;border:1px solid #cbd5e1;border-radius:6px;font:inherit;background:#fff;min-width:250px;">
                        <?php foreach ($positions as $posKey => $posLabel): ?>
                            <?php if ($posKey === 'none') continue; ?>
                            <option value="<?= $e($posKey) ?>" <?= $pData['position'] === $posKey ? 'selected' : '' ?>>
                                <?= $e($posLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endforeach; ?>
        </div>

        <button type="submit" class="btn">Применить виджеты</button>
    </form>
</div>

<div class="card">
    <div class="top-bar">
        <h1>Блоки и виджеты</h1>
        <a href="/admin/blocks/form" class="btn">+ Добавить блок</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>Название</th>
                <th>Позиция (зона)</th>
                <th>Шорткод для текста</th>
                <th style="width:80px;">Порядок</th>
                <th style="width:100px;">Статус</th>
                <th style="width:190px;">Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($blocks)): ?>
                <tr>
                    <td colspan="6" style="color:var(--muted);">Блоки ещё не созданы.</td>
                </tr>
            <?php endif; ?>

            <?php foreach ($blocks as $item): ?>
                <?php
                    $posKey = (string)($item['position'] ?? 'none');
                    $posLabel = $positions[$posKey] ?? $posKey;
                    $rawVis = (string)($item['visibility'] ?? 'all');
                    if ($rawVis === '' || $rawVis === 'all') {
                        $visLabel = 'На всех страницах сайта';
                    } else {
                        $labels = [];
                        foreach (explode(',', $rawVis) as $k) {
                            $k = trim($k);
                            if (isset($visibilities[$k])) {
                                $labels[] = $visibilities[$k];
                            }
                        }
                        $visLabel = $labels !== [] ? implode(' • ', $labels) : 'На всех страницах сайта';
                    }
                    $shortcode = '[block:' . $item['slug'] . ']';
                ?>
                <tr>
                    <td style="font-weight:600;"><?= $e($item['title']) ?></td>
                    <td>
                        <div style="font-size:0.9rem;color:#334155;"><?= $e($posLabel) ?></div>
                        <div style="font-size:0.78rem;color:var(--muted);margin-top:2px;"><?= $e($visLabel) ?></div>
                    </td>
                    <td>
                        <div style="display:flex;align-items:center;gap:6px;">
                            <code style="background:#f1f5f9;padding:3px 8px;border-radius:4px;font-size:0.85rem;"><?= $e($shortcode) ?></code>
                            <button type="button"
                                    class="btn btn-outline"
                                    style="padding:2px 8px;font-size:0.8rem;"
                                    data-shortcode="<?= $e($shortcode) ?>"
                                    onclick="navigator.clipboard.writeText(this.dataset.shortcode); this.textContent='Скопировано'; setTimeout(() => this.textContent='Копировать', 1500);">
                                Копировать
                            </button>
                        </div>
                    </td>
                    <td><?= (int)($item['sort_order'] ?? 0) ?></td>
                    <td>
                        <?php if (!empty($item['is_active'])): ?>
                            <span class="badge badge-ok">Активен</span>
                        <?php else: ?>
                            <span class="badge">Скрыт</span>
                        <?php endif; ?>
                    </td>
                    <td class="actions">
                        <a href="/admin/blocks/form?id=<?= (int)$item['id'] ?>" class="btn btn-outline">Изменить</a>
                        <form method="post" action="/admin/blocks/delete" onsubmit="return confirm('Удалить этот блок?');" style="margin:0;">
                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                            <button type="submit" class="btn btn-danger">Удалить</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
