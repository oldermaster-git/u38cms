<?php
/**
 * Шаблон каталога файлов (общий список и конкретная категория)
 * Файл: templates/files/catalog.php
 */
use App\Modules\Files\FileRepository;
?>
<article>
    <div style="font-size:0.88rem;color:var(--muted);margin-bottom:10px;">
        <a href="/" style="color:var(--muted);text-decoration:none;">Главная</a>
        <?php if ($currentCat): ?>
            <span> / </span>
            <a href="/files" style="color:var(--muted);text-decoration:none;">Файлы</a>
            <span> / </span>
            <span style="color:var(--text);"><?= $e($currentCat['title']) ?></span>
        <?php else: ?>
            <span> / </span>
            <span style="color:var(--text);">Файлы</span>
        <?php endif; ?>
    </div>

    <h1><?= $e($title) ?></h1>

    <?php if (!empty($description)): ?>
        <p style="color:var(--muted);margin-top:-8px;margin-bottom:22px;"><?= $e($description) ?></p>
    <?php endif; ?>

    <?php if (!empty($years) && count($years) > 1): ?>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px;align-items:center;">
            <?php foreach ($years as $yr): ?>
                <?php $href = ($yr === $years[0]) ? '/files' : '/files?year=' . $yr; ?>
                <a href="<?= $href ?>"
                   style="padding:6px 16px;border-radius:99px;text-decoration:none;font-size:0.9rem;font-weight:600;border:1px solid <?= ($currentYear === $yr) ? 'var(--accent)' : 'var(--border)' ?>;background:<?= ($currentYear === $yr) ? 'var(--accent)' : '#fff' ?>;color:<?= ($currentYear === $yr) ? '#fff' : '#334155' ?>;">
                    <?= $yr ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($categories)): ?>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:24px;">
            <a href="/files"
               style="padding:6px 14px;border-radius:8px;text-decoration:none;font-size:0.9rem;font-weight:500;border:1px solid <?= !$currentCat ? 'var(--accent)' : 'var(--border)' ?>;background:<?= !$currentCat ? 'var(--accent)' : '#f8fafc' ?>;color:<?= !$currentCat ? '#fff' : 'var(--text)' ?>;">
                Все файлы
            </a>
            <?php foreach ($categories as $cat): ?>
                <?php $isActiveCat = $currentCat && (int)$currentCat['id'] === (int)$cat['id']; ?>
                <a href="/files/<?= $e($cat['slug']) ?>"
                   style="padding:6px 14px;border-radius:8px;text-decoration:none;font-size:0.9rem;font-weight:500;border:1px solid <?= $isActiveCat ? 'var(--accent)' : 'var(--border)' ?>;background:<?= $isActiveCat ? 'var(--accent)' : '#f8fafc' ?>;color:<?= $isActiveCat ? '#fff' : 'var(--text)' ?>;">
                    <?= $e($cat['title']) ?> (<?= (int)$cat['files_count'] ?>)
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (empty($files)): ?>
        <p style="color:var(--muted);">В этом разделе пока нет опубликованных файлов.</p>
    <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:14px;">
            <?php foreach ($files as $f): ?>
                <?php $sizeText = FileRepository::formatSize((int)$f['file_size']); ?>
                <div style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;padding:16px 18px;border:1px solid var(--border);border-radius:10px;background:#f8fafc;">
                    <div style="min-width:0;flex:1;">
                        <a href="/files/<?= $e($f['category_slug'] ?? 'documents') ?>/<?= $e($f['slug']) ?>" style="font-size:1.08rem;font-weight:700;color:var(--text);text-decoration:none;">
                            <?= $e($f['title']) ?>
                            <?php if (!empty($f['version'])): ?>
                                <span style="font-size:0.8rem;font-weight:500;color:var(--accent);background:#eff6ff;padding:2px 7px;border-radius:6px;margin-left:6px;">
                                    v<?= $e($f['version']) ?>
                                </span>
                            <?php endif; ?>
                        </a>
                        <div style="font-size:0.83rem;color:var(--muted);margin-top:4px;">
                            <?= $e($f['category_title']) ?>
                            <?php if (!empty($f['file_ext'])): ?> • <?= strtoupper($e($f['file_ext'])) ?><?php endif; ?>
                            <?php if ($sizeText !== ''): ?> • <?= $e($sizeText) ?><?php endif; ?>
                            • ⬇ <?= (int)$f['downloads'] ?>
                        </div>
                        <?php if (!empty($f['excerpt'])): ?>
                            <p style="margin:6px 0 0;color:#334155;font-size:0.92rem;"><?= $e($f['excerpt']) ?></p>
                        <?php endif; ?>
                    </div>

                    <a href="/files/download/<?= (int)$f['id'] ?>"<?= !empty($f['external_url']) ? ' target="_blank" rel="noopener"' : '' ?>
                       style="padding:8px 16px;border-radius:8px;background:var(--accent);color:#fff;text-decoration:none;font-weight:600;font-size:0.9rem;white-space:nowrap;">
                        ⬇ Скачать
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</article>
