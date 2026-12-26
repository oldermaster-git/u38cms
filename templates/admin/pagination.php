<?php
/**
 * Универсальный виджет постраничной навигации для списков в админ-панели
 * Файл: templates/admin/pagination.php
 *
 * Ожидает:
 * $page       — текущая страница (int, от 1)
 * $totalPages — всего страниц (int)
 * $baseUrl    — базовый URL с GET-параметрами (например, '/admin/comments?status=spam')
 */

$page = max(1, (int)($page ?? 1));
$totalPages = max(1, (int)($totalPages ?? 1));

if ($totalPages <= 1) {
    return;
}

$baseUrl = (string)($baseUrl ?? '?');
$separator = str_contains($baseUrl, '?') ? '&' : '?';

$buildUrl = static function (int $p) use ($baseUrl, $separator): string {
    return $baseUrl . $separator . 'page=' . $p;
};

$start = max(1, $page - 2);
$end = min($totalPages, $page + 2);
?>
<nav aria-label="Навигация по страницам" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:20px;padding-top:16px;border-top:1px solid var(--border);">
    <div style="font-size:0.88rem;color:var(--muted);">
        Страница <strong><?= $page ?></strong> из <strong><?= $totalPages ?></strong>
    </div>

    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
        <?php if ($page >= 2): ?>
            <a href="<?= $e($buildUrl($page - 1)) ?>" class="btn btn-outline">← Назад</a>
        <?php endif; ?>

        <?php if ($start >= 2): ?>
            <a href="<?= $e($buildUrl(1)) ?>" class="btn btn-outline">1</a>
            <?php if ($start >= 3): ?>
                <span style="padding:0 4px;color:var(--muted);">…</span>
            <?php endif; ?>
        <?php endif; ?>

        <?php for ($i = $start; $i <= $end; $i++): ?>
            <a href="<?= $e($buildUrl($i)) ?>" class="btn <?= $i === $page ? '' : 'btn-outline' ?>">
                <?= $i ?>
            </a>
        <?php endfor; ?>

        <?php if ($end <= $totalPages - 1): ?>
            <?php if ($end <= $totalPages - 2): ?>
                <span style="padding:0 4px;color:var(--muted);">…</span>
            <?php endif; ?>
            <a href="<?= $e($buildUrl($totalPages)) ?>" class="btn btn-outline"><?= $totalPages ?></a>
        <?php endif; ?>

        <?php if ($page <= $totalPages - 1): ?>
            <a href="<?= $e($buildUrl($page + 1)) ?>" class="btn btn-outline">Вперёд →</a>
        <?php endif; ?>
    </div>
</nav>
