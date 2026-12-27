<?php
/**
 * Шаблон каталога статей (корень, раздел 1-го и 2-го уровня) с миниатюрами и пагинацией
 * Файл: templates/reference/catalog.php
 */
$page = $page ?? 1;
$totalPages = $totalPages ?? 1;
$baseUrl = $baseUrl ?? '/reference';
?>
<article>
    <?php if ($currentCat): ?>
        <nav aria-label="Хлебные крошки" style="font-size:0.88rem;color:var(--muted);margin-bottom:10px;">
            <a href="/" style="color:var(--muted);text-decoration:none;">Главная</a>
            <span> / </span>
            <a href="/reference" style="color:var(--muted);text-decoration:none;">Статьи</a>
            <?php if (!empty($currentCat['parent'])): ?>
                <span> / </span>
                <a href="/reference/<?= $e($currentCat['parent']['slug']) ?>" style="color:var(--muted);text-decoration:none;">
                    <?= $e($currentCat['parent']['title']) ?>
                </a>
            <?php endif; ?>
            <span> / </span>
            <span style="color:var(--text);"><?= $e($currentCat['title']) ?></span>
        </nav>
    <?php endif; ?>

    <h1><?= $e($title) ?></h1>

    <?php if (!empty($description)): ?>
        <p style="color:var(--muted);margin-top:-8px;margin-bottom:24px;"><?= $e($description) ?></p>
    <?php endif; ?>

    <?php if (!$currentCat): ?>
        <?php if (!empty($tree)): ?>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:14px;margin-bottom:32px;">
                <?php foreach ($tree as $cat): ?>
                    <?php $subCount = count($cat['children'] ?? []); ?>
                    <a href="/reference/<?= $e($cat['slug']) ?>"
                       style="display:flex;flex-direction:column;justify-content:space-between;border:1px solid var(--border);border-radius:10px;padding:16px 18px;background:#f8fafc;text-decoration:none;transition:border-color .15s;">
                        <span style="font-weight:700;font-size:1.05rem;color:var(--text);">
                            <?= $e($cat['title']) ?>
                        </span>
                        <?php if ($subCount > 0): ?>
                            <span style="font-size:0.84rem;color:var(--muted);margin-top:6px;">
                                Подразделов: <?= $subCount ?> →
                            </span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php elseif ($currentCat && !empty($currentCat['children'])): ?>
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:24px;">
            <?php foreach ($currentCat['children'] as $sub): ?>
                <a href="/reference/<?= $e($currentCat['slug']) ?>/<?= $e($sub['slug']) ?>"
                   style="padding:7px 14px;border:1px solid var(--border);border-radius:8px;background:#f8fafc;color:var(--text);text-decoration:none;font-weight:500;font-size:0.92rem;">
                    <?= $e($sub['title']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($articles)): ?>
        <h2 style="font-size:1.2rem;margin:0 0 14px;padding-bottom:8px;border-bottom:1px solid var(--border);">
            <?= $currentCat ? 'Материалы раздела' : 'Новые публикации' ?>
        </h2>
        <div style="display:flex;flex-direction:column;gap:16px;">
            <?php foreach ($articles as $art): ?>
                <div style="display:flex;gap:16px;align-items:flex-start;padding-bottom:16px;border-bottom:1px solid var(--border);">
                    <?php if (!empty($art['cover'])): ?>
                        <a href="/reference/<?= $e($art['slug']) ?>.html" style="flex-shrink:0;">
                            <img src="<?= $e($thumb($art['cover'])) ?>" alt="<?= $e($art['title']) ?>"
                                 style="width:116px;height:78px;object-fit:cover;border-radius:8px;display:block;border:1px solid var(--border);">
                        </a>
                    <?php endif; ?>
                    <div style="min-width:0;flex:1;">
                        <a href="/reference/<?= $e($art['slug']) ?>.html" style="font-size:1.1rem;font-weight:600;color:var(--accent);text-decoration:none;">
                            <?= $e($art['title']) ?>
                        </a>
                        <div style="font-size:0.84rem;color:var(--muted);margin:4px 0;">
                            <?php if (!empty($art['parent_title'])): ?>
                                <?= $e($art['parent_title']) ?> /
                            <?php endif; ?>
                            <?= $e($art['category_title']) ?> • 👁 <?= (int)$art['views'] ?>
                        </div>
                        <?php if (!empty($art['excerpt'])): ?>
                            <p style="margin:6px 0 0;color:#334155;font-size:0.95rem;"><?= $e($art['excerpt']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav aria-label="Страницы" style="display:flex;gap:6px;flex-wrap:wrap;margin-top:24px;align-items:center;">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <?php $href = $i === 1 ? $baseUrl : $baseUrl . '?page=' . $i; ?>
                    <?php if ($i === $page): ?>
                        <span style="padding:6px 12px;border-radius:6px;background:var(--accent);color:#fff;font-weight:600;font-size:0.92rem;">
                            <?= $i ?>
                        </span>
                    <?php else: ?>
                        <a href="<?= $e($href) ?>" style="padding:6px 12px;border-radius:6px;border:1px solid var(--border);background:#fff;color:var(--text);text-decoration:none;font-size:0.92rem;">
                            <?= $i ?>
                        </a>
                    <?php endif; ?>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php else: ?>
        <p style="color:var(--muted);">В этом разделе пока нет опубликованных статей.</p>
    <?php endif; ?>
</article>
