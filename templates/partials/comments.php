<?php
/**
 * Универсальный виджет комментариев (с проверкой включения для модуля и корректным URL возврата)
 * Файл: templates/partials/comments.php
 */

$customFeaturesFile = dirname(__DIR__, 2) . '/config/features.php';
$commentsAllowedForModule = true;
if (is_file($customFeaturesFile)) {
    $cf = require $customFeaturesFile;
    if (is_array($cf) && isset($cf['comments_modules']) && is_array($cf['comments_modules'])) {
        $commentsAllowedForModule = !empty($cf['comments_modules'][$cModule ?? '']);
    }
}

if (!$commentsAllowedForModule || !\App\Services\ModuleManager::active('comments')) {
    return;
}

$commentsTree = $commentsTree ?? [];
$totalCount = 0;
foreach ($commentsTree as $item) {
    $totalCount += 1 + count($item['replies'] ?? []);
}
$currentCleanPath = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
?>
<section id="comments" style="margin-top:36px;padding-top:24px;border-top:1px solid var(--border);">
    <h2 style="margin:0 0 18px;font-size:1.35rem;">Комментарии (<?= $totalCount ?>)</h2>

    <?php if (!empty($commentFlash)): ?>
        <div style="padding:12px 16px;border-radius:8px;margin-bottom:18px;font-size:0.95rem;
            background:<?= $commentFlash['ok'] ? '#ecfdf5' : '#fef2f2' ?>;
            color:<?= $commentFlash['ok'] ? '#065f46' : '#991b1b' ?>;
            border:1px solid <?= $commentFlash['ok'] ? '#a7f3d0' : '#fecaca' ?>;">
            <?= $e($commentFlash['message']) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($commentsTree)): ?>
        <p style="color:#64748b;margin-bottom:24px;">Комментариев пока нет. Будьте первым!</p>
    <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:16px;margin-bottom:28px;">
            <?php foreach ($commentsTree as $comment): ?>
                <div style="border:1px solid var(--border);border-radius:8px;padding:14px 16px;background:#fff;">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;gap:8px;">
                        <strong style="font-size:0.95rem;"><?= $e($comment['author_name']) ?></strong>
                        <span style="font-size:0.8rem;color:#64748b;"><?= date('d.m.Y H:i', strtotime($comment['created_at'])) ?></span>
                    </div>
                    <div style="font-size:0.95rem;line-height:1.55;white-space:pre-line;color:#1e293b;"><?= $e($comment['content']) ?></div>
                    <div style="margin-top:8px;">
                        <button type="button"
                                onclick="replyToComment(<?= (int)$comment['id'] ?>, '<?= $e(addslashes($comment['author_name'])) ?>')"
                                style="background:none;border:none;color:#2563eb;font-size:0.83rem;padding:0;cursor:pointer;">
                            Ответить
                        </button>
                    </div>

                    <?php if (!empty($comment['replies'])): ?>
                        <div style="margin-top:12px;padding-left:16px;border-left:2px solid #e2e8f0;display:flex;flex-direction:column;gap:10px;">
                            <?php foreach ($comment['replies'] as $reply): ?>
                                <div style="background:#f8fafc;border-radius:6px;padding:10px 12px;">
                                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
                                        <strong style="font-size:0.88rem;"><?= $e($reply['author_name']) ?></strong>
                                        <span style="font-size:0.78rem;color:#64748b;"><?= date('d.m.Y H:i', strtotime($reply['created_at'])) ?></span>
                                    </div>
                                    <div style="font-size:0.9rem;line-height:1.5;white-space:pre-line;color:#334155;"><?= $e($reply['content']) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" action="/comments/add" id="comment-form"
          style="background:#f8fafc;border:1px solid var(--border);border-radius:8px;padding:18px;">
        <h3 style="margin:0 0 12px;font-size:1.1rem;">Оставить комментарий</h3>

        <div id="reply-banner" style="display:none;align-items:center;justify-content:space-between;background:#e0f2fe;color:#0369a1;padding:8px 12px;border-radius:6px;margin-bottom:12px;font-size:0.88rem;">
            <span>Ответ пользователю: <strong id="reply-author"></strong></span>
            <button type="button" onclick="cancelReply()" style="background:none;border:none;color:#0369a1;cursor:pointer;font-weight:700;">✕ Отмена</button>
        </div>

        <?php
        $isLoggedIn = isset($auth) && ($auth->check() || $auth->checkUser());
        $currentUsername = $isLoggedIn && $auth->username() !== '' ? $auth->username() : 'Пользователь';
        ?>
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
        <input type="hidden" name="target_type" value="<?= $e($cModule) ?>">
        <input type="hidden" name="target_id" value="<?= (int)$cTarget ?>">
        <input type="hidden" name="return_url" value="<?= $e($currentCleanPath) ?>">
        <input type="hidden" name="parent_id" id="comment-parent-id" value="">
        <input type="hidden" name="form_time" value="<?= time() ?>">
        <div style="position:absolute;left:-9999px;opacity:0;height:0;overflow:hidden;" aria-hidden="true">
            <input type="text" name="u38_hp_check" value="" tabindex="-1" autocomplete="new-password" data-lpignore="true">
        </div>
        <?php if ($isLoggedIn): ?>
            <div style="margin-bottom:12px;font-size:0.9rem;color:#334155;">
                Вы комментируете как <strong><?= $e($currentUsername) ?></strong>
            </div>
        <?php else: ?>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:12px;">
                <div>
                    <label style="display:block;font-size:0.85rem;margin-bottom:4px;font-weight:600;">Ваше имя *</label>
                    <input type="text" name="author_name" required maxlength="100"
                           style="width:100%;padding:8px 10px;border:1px solid #cbd5e1;border-radius:6px;box-sizing:border-box;">
                </div>
                <div>
                    <label style="display:block;font-size:0.85rem;margin-bottom:4px;font-weight:600;">Email (не публикуется)</label>
                    <input type="email" name="author_email" maxlength="150"
                           style="width:100%;padding:8px 10px;border:1px solid #cbd5e1;border-radius:6px;box-sizing:border-box;">
                </div>
            </div>
        <?php endif; ?>
        <div style="margin-bottom:12px;">
            <label style="display:block;font-size:0.85rem;margin-bottom:4px;font-weight:600;">Комментарий *</label>
            <textarea name="content" rows="4" required maxlength="3000"
                      style="width:100%;padding:8px 10px;border:1px solid #cbd5e1;border-radius:6px;box-sizing:border-box;font-family:inherit;"></textarea>
        </div>

        <button type="submit" style="background:#2563eb;color:#fff;border:none;padding:9px 18px;border-radius:6px;font-weight:600;cursor:pointer;">
            Отправить комментарий
        </button>
    </form>
</section>

<script>
function replyToComment(id, author) {
    document.getElementById('comment-parent-id').value = id;
    document.getElementById('reply-author').textContent = author;
    document.getElementById('reply-banner').style.display = 'flex';
    document.getElementById('comment-form').scrollIntoView({ behavior: 'smooth', block: 'center' });
}
function cancelReply() {
    document.getElementById('comment-parent-id').value = '';
    document.getElementById('reply-banner').style.display = 'none';
}
</script>
