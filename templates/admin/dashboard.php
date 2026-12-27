<?php
$renderZoneBox = static function (string $zoneTitle, string $zoneDesc, string $posKey, array $items) use ($e): void {
?>
    <div style="border:1px dashed #cbd5e1;border-radius:10px;padding:14px 16px;background:#f8fafc;">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:<?= empty($items) ? '0' : '10px' ?>;">
            <div>
                <div style="font-weight:700;font-size:0.95rem;color:var(--text);"><?= $e($zoneTitle) ?></div>
                <div style="font-size:0.8rem;color:var(--muted);"><?= $e($zoneDesc) ?></div>
            </div>
            <a class="btn btn-outline" style="padding:5px 10px;font-size:0.82rem;background:#fff;" href="/admin/blocks/form?position=<?= $e($posKey) ?>&vis=home">+ Добавить блок</a>
        </div>
        <?php if (!empty($items)): ?>
            <div style="display:flex;flex-direction:column;gap:6px;">
                <?php foreach ($items as $b): ?>
                    <a href="/admin/blocks/form?id=<?= (int)$b['id'] ?>" style="display:flex;justify-content:space-between;align-items:center;gap:8px;padding:7px 11px;background:#fff;border:1px solid var(--border);border-radius:6px;text-decoration:none;color:var(--text);font-size:0.88rem;">
                        <span style="display:inline-flex;align-items:center;gap:7px;font-weight:500;">
                            <span style="width:8px;height:8px;border-radius:50%;background:<?= ((int)$b['is_active'] === 1) ? '#22c55e' : '#94a3b8' ?>;"></span>
                            <?= $e((string)$b['title']) ?>
                        </span>
                        <span style="color:var(--muted);font-size:0.78rem;">✎</span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
<?php
};
?>

<?php if (!empty($savedHome)): ?>
    <div style="background:#dcfce7;color:#166534;padding:12px 16px;border-radius:8px;margin-bottom:20px;font-weight:500;">
        ✓ Настройки блоков главной страницы сохранены.
    </div>
<?php endif; ?>

<div class="card">
    <div class="top-bar">
        <div>
            <h1>Конструктор главной страницы</h1>
            <div style="color:var(--muted);font-size:0.9rem;margin-top:4px;">Визуальная схема зон сайта, боковика и лент контента</div>
        </div>
        <div class="actions">
            <a class="btn btn-outline" href="/admin/blocks">Все блоки</a>
            <a class="btn btn-outline" href="/admin/pages">Все страницы →</a>
        </div>
    </div>

    <div style="display:flex;flex-direction:column;gap:16px;">
        <!-- 1. ШАПКА ШИРОКАЯ -->
        <?php $renderZoneBox('Шапка широкая', 'На всю ширину экрана над меню и основным макетом', 'header_top', $zoneBlocks['header_top'] ?? []); ?>

        <!-- 2. СРЕДНЯЯ ЧАСТЬ: ОСНОВНАЯ ПОЛОСА + БОКОВИК -->
        <div style="display:grid;grid-template-columns:minmax(0, 1fr) 270px;gap:16px;align-items:stretch;">
            <!-- Левая широкая колонка -->
            <div style="display:flex;flex-direction:column;gap:16px;">
                <!-- Шапка узкая -->
                <?php $renderZoneBox('Шапка узкая', 'Шириной с основную полосу (над статьями и новостями)', 'before_content', $zoneBlocks['before_content'] ?? []); ?>

                <!-- Основная полоса главной -->
                <div style="border:2px solid #fed7aa;border-radius:10px;padding:16px;background:#fff;">
                    <div style="font-weight:700;font-size:1rem;margin-bottom:10px;color:var(--text);">Основная полоса главной страницы</div>
                    <?php if (!empty($homeWidgets)): ?>
                    <form method="post" action="/admin/home-widgets">
                        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                        <table style="margin-top:0;">
                            <thead>
                                <tr>
                                    <th style="width:45px;padding:8px 6px;">Вкл</th>
                                    <th style="padding:8px 6px;">Блок и заголовок</th>
                                    <th style="width:75px;padding:8px 6px;">Шт.</th>
                                    <th style="width:75px;padding:8px 6px;">Порядок</th>
                                    <th style="width:105px;padding:8px 6px;">Раздел</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php
                            $links = [
                                'blog'      => ['/admin/blog', 'Новости'],
                                'files'     => ['/admin/files', 'Файлы'],
                                'reference' => ['/admin/reference', 'Справочник'],
                                'albums'    => ['/admin/albums', 'Альбомы'],
                            ];
                            foreach ($homeWidgets as $w):
                                $id = (int)$w['id'];
                                $slug = (string)$w['slug'];
                                $modLink = $links[$slug] ?? null;
                            ?>
                                <tr>
                                    <td style="padding:8px 6px;">
                                        <input type="checkbox" name="widgets[<?= $id ?>][is_active]" value="1" <?= ((int)$w['is_active'] === 1) ? 'checked' : '' ?> style="width:17px;height:17px;cursor:pointer;">
                                    </td>
                                    <td style="padding:8px 6px;">
                                        <?php if ($slug === 'content'): ?>
                                            <input type="hidden" name="widgets[<?= $id ?>][title]" value="<?= $e($w['title']) ?>">
                                            <?php if (!empty($homePage)): ?>
                                                <a class="btn btn-outline" href="/admin/pages/edit/<?= (int)$homePage->id ?>" style="display:block;width:100%;text-align:center;border-color:var(--accent);color:var(--accent);background:#fff7ed;padding:7px 10px;font-size:0.86rem;">
                                                    ✎ Редактировать текст и SEO главной
                                                </a>
                                            <?php else: ?>
                                                <span class="badge">Страница home не найдена</span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <input type="text" name="widgets[<?= $id ?>][title]" value="<?= $e($w['title']) ?>" required style="padding:7px 10px;font-size:0.9rem;">
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding:8px 6px;">
                                        <?php if ($slug === 'content'): ?>
                                            <input type="hidden" name="widgets[<?= $id ?>][items_limit]" value="1">
                                            <span style="color:var(--muted);font-size:0.85rem;display:block;text-align:center;">—</span>
                                        <?php else: ?>
                                            <input type="number" name="widgets[<?= $id ?>][items_limit]" value="<?= (int)$w['items_limit'] ?>" min="1" max="50" style="padding:7px 8px;font-size:0.9rem;">
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding:8px 6px;">
                                        <input type="number" name="widgets[<?= $id ?>][sort_order]" value="<?= (int)$w['sort_order'] ?>" style="padding:7px 8px;font-size:0.9rem;">
                                    </td>
                                    <td style="padding:8px 6px;">
                                        <?php if ($slug === 'content'): ?>
                                            <span class="badge">Статья</span>
                                        <?php elseif ($modLink): ?>
                                            <a class="btn btn-outline" style="padding:5px 8px;font-size:0.8rem;" href="<?= $modLink[0] ?>"><?= $modLink[1] ?> →</a>
                                        <?php else: ?>
                                            <span class="badge"><?= $e($slug) ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                        <div style="margin-top:14px;display:flex;justify-content:flex-end;">
                            <button class="btn" type="submit">Сохранить порядок и ленты</button>
                        </div>
                    </form>
                    <?php endif; ?>
                </div>

                <!-- Нижний блок основной полосы -->
                <?php $renderZoneBox('Нижний блок основной полосы', 'Основное содержание под статьями и лентами', 'after_content', $zoneBlocks['after_content'] ?? []); ?>
            </div>

            <!-- Правая колонка: БОКОВИК -->
            <div style="display:flex;flex-direction:column;">
                <div style="flex:1;display:flex;flex-direction:column;">
                    <?php $renderZoneBox('Боковик (Sidebar)', 'Правая колонка сайта', 'sidebar', $zoneBlocks['sidebar'] ?? []); ?>
                </div>
            </div>
        </div>

        <!-- 3. ФУТЕР ШИРОКИЙ -->
        <?php $renderZoneBox('Футер широкий', 'На всю ширину в подвале сайта (счётчики, реквизиты, баннеры)', 'footer_top', $zoneBlocks['footer_top'] ?? []); ?>
    </div>
</div>
