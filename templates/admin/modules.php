<div class="top-bar">
    <h1>Модули и обновления</h1>
    <div class="actions">
        <a href="/admin/modules?refresh=1" class="btn btn-outline">↻ Проверить обновления (u38.ru)</a>
    </div>
</div>

<div class="card" style="margin-bottom:24px;display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;">
    <div>
        <div style="font-size:0.82rem;text-transform:uppercase;color:var(--muted);font-weight:600;">Ядро системы</div>
        <div style="font-size:1.1rem;font-weight:700;margin-top:2px;">u38 CMS v<?= $e($currentVersion ?? '') ?></div>
        <?php if (!empty($coreRelease)): ?>
            <div style="color:#1e3a8a;font-size:0.9rem;margin-top:4px;">Доступна новая версия <strong>v<?= $e((string)$coreRelease['version']) ?></strong>!</div>
        <?php elseif (!empty($checkError)): ?>
            <div style="color:#b45309;font-size:0.88rem;margin-top:4px;">⚠ Не удалось проверить наличие обновлений ядра</div>
        <?php else: ?>
            <div style="color:#15803d;font-size:0.88rem;margin-top:4px;">✓ Установлена актуальная версия ядра</div>
        <?php endif; ?>
    </div>
    <?php if (!empty($coreRelease)): ?>
        <div id="release-advice-tip" style="background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:12px 14px;margin-bottom:14px;font-size:0.9rem;color:#923404;">
    <strong>💡 Скоит ли обновляться сейчас:</strong>
    <?= $e((string)($release['summary'] ?? 'Плановое обновление ядра. Если вы не меняли шаблоны, обновление займёт пару секунд; если у вас своя тема — проверьте список затронутых файлов после апдейта.')) ?>
</div>
<form method="post" action="/admin/update/install" style="margin:0;">
            <input type="hidden" name="_token" value="<?= $e($csrfToken) ?>">
            <button type="submit" class="btn">⬇ Обновить ядро до v<?= $e((string)$coreRelease['version']) ?></button>
        </form>
    <?php endif; ?>
</div>

<?php if (!empty($flash)): ?>
    <div style="background:#fff7ed;border:1px solid #fed7aa;color:#9a3412;padding:12px 16px;border-radius:8px;margin-bottom:20px;font-weight:500;">
        <?= $e($flash) ?>
    </div>
<?php endif; ?>

<?php
$remoteByKey = [];
$outdatedModules = [];
foreach ($remote as $rItem) {
    $rk = strtolower((string)($rItem['key'] ?? ''));
    if ($rk !== '') {
        $remoteByKey[$rk] = $rItem;
    }
}
foreach ($installed as $lMod) {
    $lk = strtolower((string)($lMod['key'] ?? ''));
    $lVer = (string)($lMod['version'] ?? '0');
    $rVer = (string)($remoteByKey[$lk]['version'] ?? '');
    if ($rVer !== '' && version_compare($rVer, $lVer, '>')) {
        $outdatedModules[] = ($lMod['title'] ?? $lk) . " (v{$lVer} → v{$rVer})";
    }
}
?>

<div class="card" style="margin-bottom:24px;">
    <h2 style="margin-top:0;font-size:1.15rem;">Установленные модули</h2>
    <p style="color:var(--muted);font-size:0.9rem;margin-top:4px;">
        Отключённые модули не загружают маршруты и не отображаются на сайте и в меню админ-панели. При удалении можно выбрать, сохранить или очистить таблицы в БД.
    </p>

    <table>
        <thead>
            <tr>
                <th>Модуль</th>
                <th>Описание</th>
                <th>Версия</th>
                <th>Статус</th>
                <th style="text-align:right;">Действие</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($installed as $mod): ?>
                <tr>
                    <td style="white-space:nowrap;">
                        <strong><?= $e($mod['title']) ?></strong>
                        <?php if (!empty($mod['custom'])): ?>
                            <span class="badge" style="margin-left:4px;">Внешний</span>
                        <?php endif; ?>
                        <?php if (!empty($mod['enabled']) && !empty($mod['admin_url'])): ?>
                            <div style="margin-top:4px;">
                                <a href="<?= $e($mod['admin_url']) ?>" style="font-size:0.82rem;color:var(--accent);text-decoration:none;">Открыть раздел →</a>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td style="color:#334155;font-size:0.9rem;"><?= $e($mod['description']) ?></td>
                    <td>
                        <?php
                        $mKey = strtolower((string)($mod['key'] ?? ''));
                        $mVer = (string)($mod['version'] ?? '');
                        $remVer = (string)($remoteByKey[$mKey]['version'] ?? '');
                        $isOutdated = ($remVer !== '' && version_compare($remVer, $mVer, '>'));
                        ?>
                        <?php if ($isOutdated): ?>
                            <span class="badge" style="background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;white-space:nowrap;" title="Доступна новая версия v<?= $e($remVer) ?>">
                                v<?= $e($mVer) ?> → v<?= $e($remVer) ?>
                            </span>
                        <?php else: ?>
                            <span class="badge">v<?= $e($mVer) ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($mod['enabled'])): ?>
                            <span class="badge badge-ok">Включён</span>
                        <?php else: ?>
                            <span class="badge">Отключён</span>
                        <?php endif; ?>
                    </td>
                    <td style="text-align:right;white-space:nowrap;">
                        <?php if (!empty($mod['core'])): ?>
                            <span style="color:var(--muted);font-size:0.85rem;">Ядро системы</span>
                        <?php else: ?>
                            <div style="display:inline-flex;align-items:center;gap:6px;">
                                <form method="post" action="/admin/modules/toggle" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                    <input type="hidden" name="key" value="<?= $e($mod['key']) ?>">
                                    <?php if (!empty($mod['enabled'])): ?>
                                        <input type="hidden" name="enable" value="0">
                                        <button type="submit" class="btn btn-outline" style="padding:5px 10px;font-size:0.85rem;">Отключить</button>
                                    <?php else: ?>
                                        <input type="hidden" name="enable" value="1">
                                        <button type="submit" class="btn" style="padding:5px 10px;font-size:0.85rem;">Включить</button>
                                    <?php endif; ?>
                                </form>

                                <form method="post" action="/admin/modules/delete" style="display:inline;"
                                      onsubmit="if(!confirm('Удалить файлы модуля «<?= $e($mod['title']) ?>» с сервера?')) return false; this.drop_tables.value = confirm('Также удалить таблицы этого модуля из базы данных? (Отмена — удалить только файлы, данные сохранить)') ? '1' : '0'; return true;">
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                    <input type="hidden" name="key" value="<?= $e($mod['key']) ?>">
                                    <input type="hidden" name="drop_tables" value="0">
                                    <button type="submit" class="btn btn-danger" style="padding:5px 10px;font-size:0.85rem;" title="Удалить модуль с сервера">Удалить</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php
$availableRemote = array_filter($remote, static function (array $rMod) use ($installed): bool {
    $rKey = strtolower((string)($rMod['key'] ?? ''));
    return $rKey !== '' && !isset($installed[$rKey]);
});
?>
<div class="card">
    <h2 style="margin-top:0;font-size:1.15rem;">Доступные для установки модули (u38.ru)</h2>
    <?php if (empty($availableRemote)): ?>
        <p style="color:var(--muted);font-size:0.9rem;margin-bottom:0;">
            Все доступные модули из официального репозитория <code>u38.ru</code> уже установлены на этом сайте.
        </p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Модуль</th>
                    <th>Описание</th>
                    <th>Версия</th>
                    <th style="text-align:right;">Установка</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($availableRemote as $rMod): ?>
                    <?php $rKey = strtolower((string)($rMod['key'] ?? '')); ?>
                    <tr>
                        <td><strong><?= $e((string)($rMod['title'] ?? $rKey)) ?></strong></td>
                        <td style="color:#334155;font-size:0.9rem;"><?= $e((string)($rMod['description'] ?? '')) ?></td>
                        <td><span class="badge">v<?= $e((string)($rMod['version'] ?? '1.0.0')) ?></span></td>
                        <td style="text-align:right;white-space:nowrap;">
                            <form method="post" action="/admin/modules/install" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                <input type="hidden" name="key" value="<?= $e($rKey) ?>">
                                <button type="submit" class="btn" style="padding:6px 12px;font-size:0.85rem;">⬇ Скачать и установить</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
