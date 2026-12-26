<?php
/**
 * Блок свежих статей справочника с миниатюрами для главной страницы
 * Файл: templates/reference/home_widget.php
 */
?>
<section style="margin-top: 28px; padding-top: 22px; border-top: 1px solid var(--border);">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
        <h2 style="margin:0; font-size:1.3rem;">Новое в справочнике</h2>
        <a href="/reference" style="font-size:0.92rem; color:var(--accent); text-decoration:none; font-weight:500;">
            Весь каталог →
        </a>
    </div>

    <div style="display:flex; flex-direction:column; gap:14px;">
        <?php foreach ($articles as $art): ?>
            <div style="display:flex; gap:14px; align-items:flex-start; padding-bottom:14px; border-bottom:1px solid var(--border);">
                <?php if (!empty($art['cover'])): ?>
                    <a href="/reference/<?= $e($art['slug']) ?>.html" style="flex-shrink:0;">
                        <img src="<?= $e($thumb($art['cover'])) ?>" alt="<?= $e($art['title']) ?>"
                             style="width:104px; height:70px; object-fit:cover; border-radius:8px; display:block; border:1px solid var(--border);">
                    </a>
                <?php endif; ?>
                <div style="min-width:0; flex:1;">
                    <a href="/reference/<?= $e($art['slug']) ?>.html" style="font-size:1.05rem; font-weight:600; color:var(--accent); text-decoration:none;">
                        <?= $e($art['title']) ?>
                    </a>
                    <div style="font-size:0.82rem; color:var(--muted); margin:3px 0;">
                        <?php if (!empty($art['parent_title'])): ?>
                            <?= $e($art['parent_title']) ?> /
                        <?php endif; ?>
                        <?= $e($art['category_title']) ?>
                    </div>
                    <?php if (!empty($art['excerpt'])): ?>
                        <p style="margin:4px 0 0; color:#334155; font-size:0.92rem; line-height:1.5;">
                            <?= $e($art['excerpt']) ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
