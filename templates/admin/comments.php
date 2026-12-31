<?php
/**
 * Шаблон управления комментариями, модерации и массовых действий в админке
 * Файл: templates/admin/comments.php
 */

$csrf = $csrf ?? $auth->csrfToken();
$isSpamTab = ($status === 'spam');
?>
<div class="card">
        <div class="top-bar">
        <div>
            <h1>Комментарии</h1>
            <div style="font-size:0.88rem;color:var(--muted);margin-top:4px;">
                Всего: <strong><?= (int)($counts['all'] ?? 0) ?></strong>
                • На модерации: <strong><?= (int)($counts['pending'] ?? 0) ?></strong>
                • Одобрено: <strong><?= (int)($counts['approved'] ?? 0) ?></strong>
                • Спам: <strong style="color:#dc2626;"><?= (int)($counts['spam'] ?? 0) ?></strong>
            </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;"><a href="/admin/comments/settings" class="btn">🎛 Разделы и короткие URL</a><a href="/admin/settings" class="btn btn-outline">⚙️ Стоп-слова и IP</a></div>
    </div>

    <?php if (!empty($flash)): ?>
        <div style="padding:12px 16px;border-radius:8px;margin-bottom:16px;font-size:0.92rem;background:#eff6ff;color:#1e40af;border:1px solid #bfdbfe;">
            <?= $e((string)($flash['message'] ?? '')) ?>
        </div>
    <?php endif; ?>

    <!-- Фильтр по статусам и выпадающий список разделов -->
    <?php $typeParam = $type !== 'all' ? '&type=' . urlencode($type) : ''; ?>
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:18px;padding-bottom:14px;border-bottom:1px solid var(--border);">
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="/admin/comments?status=all<?= $typeParam ?>" class="btn <?= $status === 'all' ? '' : 'btn-outline' ?>">
                Все (<?= (int)($counts['all'] ?? 0) ?>)
            </a>
            <a href="/admin/comments?status=pending<?= $typeParam ?>" class="btn <?= $status === 'pending' ? '' : 'btn-outline' ?>">
                На модерации (<?= (int)($counts['pending'] ?? 0) ?>)
            </a>
            <a href="/admin/comments?status=spam<?= $typeParam ?>" class="btn <?= $isSpamTab ? 'btn-danger' : 'btn-outline' ?>">
                Спам (<?= (int)($counts['spam'] ?? 0) ?>)
            </a>
        </div>

        <select onchange="location.href='/admin/comments?status=<?= $e($status) ?>&type=' + this.value"
                style="padding:7px 12px;border:1px solid #cbd5e1;border-radius:6px;font:inherit;background:#fff;min-width:200px;">
            <option value="all" <?= $type === 'all' ? 'selected' : '' ?>>Раздел: Все материалы</option>
            <option value="blog" <?= $type === 'blog' ? 'selected' : '' ?>>Блог</option>
            <option value="reference" <?= $type === 'reference' ? 'selected' : '' ?>>Статьи (статьи)</option>
            <option value="photo" <?= $type === 'photo' ? 'selected' : '' ?>>Фотоальбомы (фото)</option>
            <option value="file" <?= $type === 'file' ? 'selected' : '' ?>>Каталог файлов</option>
            <option value="page" <?= $type === 'page' ? 'selected' : '' ?>>Статические страницы</option>
        </select>
    </div>

    <?php if (empty($items)): ?>
        <p style="color:var(--muted);">Комментариев в данном разделе пока нет.</p>
    <?php else: ?>
        <!-- Панель массового выбора и модерации -->
        <form id="bulk-comments-form" method="post" action="/admin/comments/bulk-delete"
              style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;background:#f8fafc;border:1px solid var(--border);border-radius:8px;padding:10px 14px;margin-bottom:16px;">
            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
            <input type="hidden" name="return_status" value="<?= $e($status) ?>">

            <label style="display:inline-flex;align-items:center;gap:8px;cursor:pointer;font-size:0.9rem;font-weight:600;margin:0;">
                <input type="checkbox" id="select-all-comments" style="width:16px;height:16px;cursor:pointer;">
                <span>Выделить все (<span id="selected-counter">0</span> / <?= count($items) ?>)</span>
            </label>

            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <?php if ($status !== 'approved'): ?>
                    <button type="submit" name="bulk_action" value="approve" disabled
                            class="btn btn-outline bulk-action-btn" style="opacity:0.5;">
                        Одобрить выбранные
                    </button>
                <?php endif; ?>

                <?php if (!$isSpamTab): ?>
                    <button type="submit" name="bulk_action" value="spam" disabled
                            class="btn btn-outline bulk-action-btn" style="opacity:0.5;">
                        В спам выбранные
                    </button>
                <?php endif; ?>

                <button type="submit" name="bulk_action" value="delete" disabled
                        class="btn btn-danger bulk-action-btn"
                        onclick="return confirm('Удалить отмеченные комментарии безвозвратно?');"
                        style="opacity:0.5;">
                    Удалить выбранные
                </button>

                <?php if ($isSpamTab && (int)($counts['spam'] ?? 0) >= 1): ?>
                    <button type="submit" name="bulk_action" value="delete_all_spam" class="btn btn-danger"
                            onclick="return confirm('Удалить ВСЕ комментарии из спама (<?= (int)$counts['spam'] ?> шт.) безвозвратно?');">
                        Очистить весь спам (<?= (int)$counts['spam'] ?>)
                    </button>
                <?php endif; ?>
            </div>
        </form>

        <div style="display:flex;flex-direction:column;gap:14px;">
                        <?php foreach ($items as $item):
                $id = (int)$item['id'];
                $itemStatus = (string)($item['status'] ?? 'pending');
                $isSpam = ($itemStatus === 'spam');
                $isPending = ($itemStatus === 'pending');

                $targetUrl = '';
                $etype = (string)($item['entity_type'] ?? '');
                $targetTitle = $etype . ' #' . (int)($item['entity_id'] ?? 0);
                if ($etype === 'blog' && !empty($item['post_slug'])) {
                    $catSlug = !empty($item['category_slug']) ? $item['category_slug'] : 'uncategorized';
                    $targetUrl = '/blog/' . $catSlug . '/' . $item['post_slug'] . '#comments';
                    $targetTitle = 'Блог: ' . (string)($item['post_title'] ?? $targetTitle);
                } elseif ($etype === 'reference' && !empty($item['ref_slug'])) {
                    $targetUrl = '/reference/' . $item['ref_slug'] . '.html#comments';
                    $targetTitle = 'Статьи: ' . (string)($item['ref_title'] ?? $targetTitle);
                } elseif ($etype === 'photo' && !empty($item['photo_slug'])) {
                    $targetUrl = '/photos/' . (int)$item['entity_id'] . '-' . $item['photo_slug'] . '#comments';
                    $targetTitle = 'Фото: ' . (string)($item['photo_title'] ?? $targetTitle);
                 } elseif ($etype === 'file' && !empty($item['file_slug'])) {
                     $targetUrl = '/files/item/' . (int)$item['entity_id'] . '-' . $item['file_slug'] . '#comments';
                     $targetTitle = 'Файл: ' . (string)($item['file_title'] ?? $targetTitle);

                } elseif ($etype === 'page' && !empty($item['page_slug'])) {
                    $targetUrl = '/' . $item['page_slug'] . '#comments';
                    $targetTitle = 'Страница: ' . (string)($item['page_title'] ?? $targetTitle);
                }
           ?>

                <div style="border:1px solid <?= $isSpam ? '#fca5a5' : ($isPending ? '#93c5fd' : 'var(--border)') ?>;background:<?= $isSpam ? '#fef2f2' : ($isPending ? '#eff6ff' : '#fff') ?>;border-radius:10px;padding:16px 18px;">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;margin-bottom:10px;">
                        <div style="display:flex;align-items:flex-start;gap:10px;">
                            <input type="checkbox"
                                   name="ids[]"
                                   value="<?= $id ?>"
                                   form="bulk-comments-form"
                                   class="comment-checkbox"
                                   style="width:17px;height:17px;margin-top:3px;cursor:pointer;">
                            <div>
                                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                    <strong><?= $e((string)($item['author_name'] ?? 'Гость')) ?></strong>
                                    <?php if (!empty($item['author_email'])): ?>
                                        <a href="mailto:<?= $e((string)$item['author_email']) ?>" style="color:var(--accent);font-size:0.88rem;text-decoration:none;">
                                            <?= $e((string)$item['author_email']) ?>
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($itemStatus === 'approved'): ?>
                                        <span class="badge" style="background:#16a34a;color:#fff;">Одобрен</span>
                                    <?php elseif ($itemStatus === 'spam'): ?>
                                        <span class="badge" style="background:#dc2626;color:#fff;">Спам</span>
                                    <?php else: ?>
                                        <span class="badge" style="background:#2563eb;color:#fff;">На модерации</span>
                                    <?php endif; ?>

                                    <span style="font-size:0.84rem;color:var(--muted);">
                                        •
                                        <?php if ($targetUrl !== ''): ?>
                                            <a href="<?= $e($targetUrl) ?>" target="_blank" style="color:var(--accent);text-decoration:none;">
                                                <?= $e($targetTitle) ?> ↗
                                            </a>
                                        <?php else: ?>
                                            <?= $e($targetTitle) ?>
                                        <?php endif; ?>
                                        <?php if (!empty($item['parent_id'])): ?>
                                            (ответ на #<?= (int)$item['parent_id'] ?>)
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div style="font-size:0.82rem;color:var(--muted);text-align:right;">
                            <div>#<?= $id ?> • <?= date('d.m.Y H:i', strtotime((string)$item['created_at'])) ?></div>
                            <?php if (!empty($item['ip_address'])): ?>
                                <div style="font-family:ui-monospace,monospace;">IP: <?= $e((string)$item['ip_address']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div style="background:#fff;border:1px solid var(--border);border-radius:8px;padding:12px 14px;white-space:pre-line;font-size:0.95rem;color:#1e293b;margin-bottom:12px;">
                        <?= $e((string)($item['content'] ?? '')) ?>
                    </div>

                    <div class="actions">
                        <?php if ($itemStatus !== 'approved'): ?>
                            <form method="post" action="/admin/comments/status" style="margin:0;">
                                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                <input type="hidden" name="id" value="<?= $id ?>">
                                <input type="hidden" name="status" value="approved">
                                <input type="hidden" name="return_status" value="<?= $e($status) ?>">
                                <button type="submit" class="btn btn-outline">Одобрить</button>
                            </form>
                        <?php endif; ?>

                        <?php if ($itemStatus !== 'spam'): ?>
                            <form method="post" action="/admin/comments/status" style="margin:0;">
                                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                <input type="hidden" name="id" value="<?= $id ?>">
                                <input type="hidden" name="status" value="spam">
                                <input type="hidden" name="return_status" value="<?= $e($status) ?>">
                                <button type="submit" class="btn btn-outline">В спам</button>
                            </form>
                        <?php endif; ?>

                        <?php if (!empty($item['ip_address'])): ?>
                            <form method="post" action="/admin/comments/ban-ip" onsubmit="return confirm('Заблокировать IP <?= $e((string)$item['ip_address']) ?> и отправить комментарий в спам?');" style="margin:0;">
                                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                <input type="hidden" name="id" value="<?= $id ?>">
                                <input type="hidden" name="ip" value="<?= $e((string)$item['ip_address']) ?>">
                                <input type="hidden" name="return_status" value="<?= $e($status) ?>">
                                <button type="submit" class="btn btn-outline" style="color:#dc2626;border-color:#fca5a5;">🚫 В бан IP</button>
                            </form>
                        <?php endif; ?>

                        <form method="post" action="/admin/comments/delete" onsubmit="return confirm('Удалить комментарий #<?= $id ?>?');" style="margin:0;">
                            <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                            <input type="hidden" name="id" value="<?= $id ?>">
                            <input type="hidden" name="return_status" value="<?= $e($status) ?>">
                            <button type="submit" class="btn btn-danger">Удалить</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <script>
        (function () {
            const selectAll = document.getElementById('select-all-comments');
            const checkboxes = Array.from(document.querySelectorAll('.comment-checkbox'));
            const actionBtns = Array.from(document.querySelectorAll('.bulk-action-btn'));
            const counter = document.getElementById('selected-counter');

            function updateState() {
                const checkedCount = checkboxes.filter(cb => cb.checked).length;
                counter.textContent = checkedCount;
                actionBtns.forEach(btn => {
                    btn.disabled = checkedCount === 0;
                    btn.style.opacity = checkedCount === 0 ? '0.5' : '1';
                });
                if (selectAll) {
                    selectAll.checked = checkboxes.length >= 1 && checkedCount === checkboxes.length;
                    selectAll.indeterminate = checkedCount >= 1 && checkedCount < checkboxes.length;
                }
            }

            if (selectAll) {
                selectAll.addEventListener('change', function () {
                    checkboxes.forEach(cb => {
                        cb.checked = selectAll.checked;
                    });
                    updateState();
                });
            }

            checkboxes.forEach(cb => {
                cb.addEventListener('change', updateState);
            });
        })();
        </script>

        <?php
        $baseUrl = '/admin/comments?status=' . urlencode($status) . ($type !== 'all' ? '&type=' . urlencode($type) : '');
        require __DIR__ . '/pagination.php';
        ?>
    <?php endif; ?>
</div>

