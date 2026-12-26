<?php
/**
 * Шаблон публичной страницы обратной связи
 * Файл: templates/feedback.php
 */
?>
<article>
    <h1>Обратная связь</h1>
    <p style="color:var(--muted);margin-bottom:24px;">
        Есть вопрос или предложение по развитию проекта? Напишите нам через форму ниже.
    </p>

    <?php if (!empty($sent)): ?>
        <div style="background:#dcfce7;color:#166534;padding:14px 18px;border-radius:8px;margin-bottom:20px;font-weight:500;">
            Спасибо! Ваше сообщение успешно отправлено.
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div style="background:#fee2e2;color:#991b1b;padding:14px 18px;border-radius:8px;margin-bottom:20px;">
            <?= $e($error) ?>
        </div>
    <?php endif; ?>

    <form method="post" action="/feedback" style="max-width:580px;">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
        <input type="hidden" name="form_ts" value="<?= (int)$formStarted ?>">

        <div style="position:absolute;left:-9999px;opacity:0;height:0;overflow:hidden;" aria-hidden="true">
            <input type="text" name="u38_hp_feedback" value="" tabindex="-1" autocomplete="new-password" data-lpignore="true">
        </div>

        <div style="margin-bottom:16px;">
            <label style="display:block;font-weight:600;margin-bottom:6px;font-size:0.95rem;">Ваше имя *</label>
            <input type="text" name="name" required value="<?= $e($old['name']) ?>"
                   style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:8px;font:inherit;">
        </div>

        <div style="margin-bottom:16px;">
            <label style="display:block;font-weight:600;margin-bottom:6px;font-size:0.95rem;">Email для ответа *</label>
            <input type="email" name="email" required value="<?= $e($old['email']) ?>"
                   style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:8px;font:inherit;">
        </div>

        <div style="margin-bottom:16px;">
            <label style="display:block;font-weight:600;margin-bottom:6px;font-size:0.95rem;">Тема сообщения</label>
            <input type="text" name="subject" value="<?= $e($old['subject']) ?>"
                   style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:8px;font:inherit;">
        </div>

        <div style="margin-bottom:20px;">
            <label style="display:block;font-weight:600;margin-bottom:6px;font-size:0.95rem;">Сообщение *</label>
            <textarea name="message" rows="6" required
                      style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:8px;font:inherit;line-height:1.5;"><?= $e($old['message']) ?></textarea>
        </div>

        <button type="submit"
                style="padding:10px 22px;background:var(--accent);color:#fff;border:none;border-radius:8px;font-weight:600;font-size:0.95rem;cursor:pointer;">
            Отправить сообщение
        </button>
    </form>
</article>
