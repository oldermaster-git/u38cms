<?php
/**
 * Шаблон страницы результатов поиска по сайту
 * Файл: templates/search.php
 */

$highlight = static function (string $text, string $q) use ($e): string {
    $safeText = $e($text);
    if ($q === '' || mb_strlen($q) < 2) {
        return $safeText;
    }
    $pattern = '/' . preg_quote($e($q), '/') . '/iu';
    return (string)preg_replace($pattern, '<mark style="background:#fef08a;padding:0 2px;border-radius:3px;">$0</mark>', $safeText);
};
?>
<article>
    <h1>Поиск по сайту</h1>

    <form method="get" action="/search" style="display:flex;gap:10px;margin-bottom:24px;">
        <input type="search" name="q" value="<?= $e($query) ?>" placeholder="Введите слово или фразу (от 2 символов)..." autofocus
               style="flex:1;padding:10px 14px;border:1px solid var(--border);border-radius:8px;font-size:1rem;">
        <button type="submit"
                style="padding:10px 20px;background:var(--accent);color:#fff;border:none;border-radius:8px;font-weight:600;cursor:pointer;">
            Найти
        </button>
    </form>

    <?php if ($query !== '' && mb_strlen($query) < 2): ?>
        <p style="color:var(--muted);">Введите минимум 2 символа для поиска.</p>
    <?php elseif ($query !== ''): ?>
        <p style="color:var(--muted);margin-bottom:20px;">
            По запросу <strong>«<?= $e($query) ?>»</strong> найдено результатов: <strong><?= count($results) ?></strong>
        </p>

        <?php if (empty($results)): ?>
            <p>Ничего не найдено. Попробуйте изменить формулировку запроса.</p>
        <?php else: ?>
            <div style="display:flex;flex-direction:column;gap:18px;">
                <?php foreach ($results as $item): ?>
                    <div style="padding-bottom:18px;border-bottom:1px solid var(--border);">
                        <div style="font-size:0.8rem;color:var(--muted);margin-bottom:4px;">
                            <span style="background:#f1f5f9;padding:2px 8px;border-radius:10px;font-weight:500;">
                                <?= $e($item['type']) ?>
                            </span>
                            <?php if (!empty($item['date'])): ?>
                                <span style="margin-left:8px;"><?= $e(date('d.m.Y', strtotime($item['date']))) ?></span>
                            <?php endif; ?>
                        </div>
                        <h2 style="margin:4px 0 6px;font-size:1.2rem;">
                            <a href="<?= $e($item['url']) ?>" style="color:var(--accent);text-decoration:none;">
                                <?= $highlight($item['title'], $query) ?>
                            </a>
                        </h2>
                        <?php if ($item['snippet'] !== ''): ?>
                            <p style="margin:0;color:#334155;font-size:0.95rem;">
                                <?= $highlight($item['snippet'], $query) ?>
                            </p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</article>
