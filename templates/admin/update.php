<?php
/**
 * Страница проверки и установки обновлений u38 CMS
 * Файл: templates/admin/update.php
 */
?>
<div class="admin-header" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:20px;">
    <h1 style="margin:0;">Обновление системы</h1>
    <a href="/admin/update?check=1" class="btn">Проверить сейчас</a>
</div>

<?php if (!empty($_GET['built'])): ?>
    <?php $bLog = (string)($_SESSION['u38_build_log'] ?? 'Сборка пакетов модулей выполнена.'); unset($_SESSION['u38_build_log']); ?>
    <div class="alert" style="padding:14px 16px;border-radius:8px;background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;margin-bottom:20px;">
        <strong>✓ Пакеты модулей успешно пересобраны (dist/modules.json):</strong>
        <pre style="margin:10px 0 0;padding:10px;background:#fff;border:1px solid #dcfce7;border-radius:6px;font-size:0.82rem;color:#0f172a;white-space:pre-wrap;"><?= $e($bLog) ?></pre>
    </div>
<?php endif; ?>

<?php if (!empty($flash)): ?>
    <div class="alert" style="padding:12px 16px;border-radius:8px;background:#eff6ff;border:1px solid #bfdbfe;color:#1e3a8a;margin-bottom:20px;">
        <?= $e($flash) ?>
    </div>
<?php endif; ?>

<div class="card" style="background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:24px;">
    <p style="margin-top:0;">
        Текущая установленная версия ядра: <strong>v<?= $e($currentVersion) ?></strong>
    </p>

    <?php if (!empty($release)): ?>
        <div style="margin-top:20px;padding:20px;border-radius:8px;background:#f8fafc;border:1px solid #cbd5e1;">
            <h2 style="margin-top:0;font-size:1.25rem;color:#0f172a;">
                Доступна новая версия: v<?= $e((string)$release['version']) ?>
                <?php if (!empty($release['released_at'])): ?>
                    <span style="font-size:0.85rem;font-weight:400;color:#64748b;">(от <?= $e((string)$release['released_at']) ?>)</span>
                <?php endif; ?>
            </h2>

            <?php if (!empty($release['changelog']) && is_array($release['changelog'])): ?>
                <p style="font-weight:600;margin-bottom:8px;">Что нового в этом релизе:</p>
                <ul style="margin-top:0;margin-bottom:18px;">
                    <?php foreach ($release['changelog'] as $line): ?>
                        <li><?= $e((string)$line) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <p style="font-size:0.9rem;color:#475569;margin-bottom:18px;">
                Перед обновлением рекомендуем сделать <a href="/admin/backups">резервную копию БД</a>. Ваши настройки (<code>config/config.php</code>) и загруженные файлы затронуты не будут.
            </p>

            <?php if (!empty($customOverrides)): ?>
<div style="background:#fffbeb;border:1px solid #f59e0b;border-radius:8px;padding:16px;margin-bottom:18px;color:#92400e;">
    <strong style="display:block;font-size:1.02rem;margin-bottom:8px;">⚠️ Внимание: на сайте обнаружены кастомные шаблоны (<?= count($customOverrides) ?> шт.)</strong>
    <p style="margin:0 0 10px;font-size:0.92rem;">При обновлении ядра ваши файлы в темах и <code>templates/custom/</code> не будут перезаписаны, но если изменится структура базовых шаблонов, вам может потребоваться вручную сверить и поправить их:</p>
    <ul style="margin:0 0 12px;padding-left:20px;font-size:0.88rem;font-family:ui-monospace,monospace;">
        <?php foreach ($customOverrides as $ov): ?><li><?= $e($ov['custom_path']) ?></li><?php endforeach; ?>
    </ul>
    <label style="display:flex;align-items:flex-start;gap:8px;cursor:pointer;font-weight:600;font-size:0.92rem;">
        <input type="checkbox" id="custom-tpl-confirm" style="width:18px;height:18px;margin-top:2px;">
        <span>Я понимаю риски и готов после обновления проверить и при необходимости поправить свои кастомные шаблоны</span>
    </label>
</div>
<?php endif; ?>
<form method="post" action="/admin/update/install" onsubmit="const cb=document.getElementById('custom-tpl-confirm');if(cb && !cb.checked){alert('Подтвердите готовность проверить кастомные шаблоны после обновления.');return false;}return confirm('Установить обновление?');">?');">
                <input type="hidden" name="_token" value="<?= $e($csrf) ?>">
                <button type="submit" style="background:#2563eb;color:#fff;border:0;padding:10px 20px;border-radius:6px;font-weight:600;cursor:pointer;">
                    Установить обновление v<?= $e((string)$release['version']) ?>
                </button>
            </form>
        </div>
    <?php else: ?>
        <p style="color:#15803d;font-weight:500;margin-bottom:0;">
            ✓ У вас установлена самая свежая версия u38 CMS.
        </p>
    <?php endif; ?>
</div>
<?php if (!empty($isAdmin) && in_array($_SERVER['HTTP_HOST'] ?? '', ['test.u38.ru', 'u38.ru'], true)): ?>
    <div class="card" style="margin-top:20px;background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:24px;">
        <h3 style="margin:0 0 8px;color:#0f172a;">Сборка дистрибутива (для разработчика)</h3>
        <p style="margin:0 0 16px;color:#475569;font-size:0.92rem;">
            Упаковывает чистый установочный архив <strong>v<?= $e($currentVersion) ?></strong> без рабочего <code>config.php</code>, кеша, логов, бэкапов и тестовых файлов из <code>uploads/</code>.
        </p>
        <form method="post" action="/admin/update/build-release">
            <input type="hidden" name="_token" value="<?= $e($csrf) ?>">
            <button type="submit" style="background:#f97316;color:#fff;border:0;padding:10px 18px;border-radius:7px;font-weight:600;cursor:pointer;">
                📦 Скачать чистый релиз (ZIP)
            </button>
        </form>
            <form method="post" action="/admin/update/build-aps" style="margin-top:10px;">
                <input type="hidden" name="_token" value="<?= $e($csrf) ?>">
                <button type="submit" style="background:#0f172a;color:#fff;border:0;padding:10px 18px;border-radius:7px;font-weight:600;cursor:pointer;">
                    🏢 Скачать APS-пакет для хостеров (ISPmanager)
                </button>
            </form>
            <div style="margin-top:14px;padding-top:14px;border-top:1px solid #e2e8f0;display:flex;gap:10px;flex-wrap:wrap;">
                <form method="post" action="/admin/update/run-build" style="margin:0;">
                    <input type="hidden" name="_token" value="<?= $e($csrf) ?>">
                    <input type="hidden" name="script" value="core">
                    <button type="submit" class="btn btn-outline">⚙ Запустить build.php</button>
                </form>
                <form method="post" action="/admin/update/run-build" style="margin:0;">
                    <input type="hidden" name="_token" value="<?= $e($csrf) ?>">
                    <input type="hidden" name="script" value="modules">
                    <button type="submit" class="btn btn-outline">🧩 Запустить build_modules.php</button>
                </form>
            </div>
    </div>
<?php endif; ?>
