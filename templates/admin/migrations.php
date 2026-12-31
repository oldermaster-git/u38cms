<?php
declare(strict_types=1);

/**
 * u38 CMS — Шаблон страницы управления миграциями БД
 *
 * @file templates/admin/migrations.php
 */

unset($_SESSION['flash_migrations']);
?>
<div class="admin-card">
    <h2>Обновление структуры базы данных</h2>

    <?php if (!empty($flash)): ?>
        <div class="alert"><?= $e($flash) ?></div>
    <?php endif; ?>

    <div style="display:flex; gap:10px; margin-bottom:20px;">
        <form method="POST" action="/admin/migrations/up">
            <input type="hidden" name="_token" value="<?= $e($csrf) ?>">
            <button type="submit" <?= empty($pending) ? 'disabled' : '' ?>>
                Обновить структуру БД (<?= count($pending) ?>)
            </button>
        </form>

        <form method="POST" action="/admin/migrations/down" onsubmit="return confirm('Отменить последнее обновление структуры БД?');">
            <input type="hidden" name="_token" value="<?= $e($csrf) ?>">
            <button type="submit" <?= empty($applied) ? 'disabled' : '' ?>>
                Отменить последнее обновление
            </button>
        </form>
    </div>

    <h3>Ожидают применения</h3>
    <ul>
        <?php foreach ($pending as $name): ?>
            <li style="margin-bottom: 6px;">
                <code><?= $e($name) ?></code>
                <form method="POST" action="/admin/migrations/delete" style="display:inline; margin-left:8px;"
                      onsubmit="return confirm('Удалить файл <?= $e($name) ?>.php с сервера?');">
                    <input type="hidden" name="_token" value="<?= $e($csrf) ?>">
                    <input type="hidden" name="migration" value="<?= $e($name) ?>">
                    <button type="submit" style="color: #b91c1c; cursor: pointer;">Удалить навсегда</button>
                </form>
            </li>
        <?php endforeach; ?>
        <?php if (empty($pending)) echo '<li>Структура базы данных актуальна</li>'; ?>
    </ul>

    <h3>Применённые обновления</h3>
    <ul>
        <?php foreach ($applied as $name): ?>
            <li><code><?= $e($name) ?></code></li>
        <?php endforeach; ?>
    </ul>

    <form method="POST" action="/admin/migrations/create" style="display:flex; gap:10px; margin-top:20px;">
        <input type="hidden" name="_token" value="<?= $e($csrf) ?>">
        <input type="text" name="name" placeholder="add_views_to_pages" pattern="[a-zA-Z0-9_ ]+" required>
        <button type="submit">Создать файл обновления</button>
    </form>

    <details style="margin-top: 24px; padding: 12px 16px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px;">
        <summary style="cursor: pointer; font-weight: 600;">Инструкция: как создавать и применять обновления БД</summary>
        <div style="margin-top: 12px; font-size: 14px; line-height: 1.5;">
            <p><strong>1. Создание файла:</strong> введите имя латиницей (например, <code>add_views_to_pages</code>) и нажмите «Создать файл обновления». В папке <code>database/migrations/</code> появится заготовка вида <code>ГГГГ_ММ_ДД_ЧЧММСС_имя.php</code>.</p>
            <p><strong>2. Написание SQL:</strong> откройте созданный файл и впишите SQL-запросы через <code>$db->execute(...)</code>. Имена таблиц всегда берите в фигурные скобки (например, <code>{pages}</code>) — движок сам подставит префикс <code>u38_</code>.</p>
            <pre style="background: #1e293b; color: #f8fafc; padding: 10px; border-radius: 4px; overflow-x: auto;"><code>&lt;?php
declare(strict_types=1);

use App\Core\Database;

return new class {
    public function up(Database $db): void
    {
        $db->execute("ALTER TABLE {pages} ADD COLUMN views INT UNSIGNED DEFAULT 0");
    }

    public function down(Database $db): void
    {
        $db->execute("ALTER TABLE {pages} DROP COLUMN views");
    }
};</code></pre>
            <p><strong>3. Применение и откат:</strong> нажмите «Обновить структуру БД» — выполнится метод <code>up()</code>. Кнопка «Отменить последнее обновление» запустит метод <code>down()</code> для последнего пакета, но оставит сам файл на диске для правки.</p>
        </div>
    </details>
</div>

<div class="card" style="margin-top:24px;">
    <h2 style="margin-top:0;">🔍 Аудит структуры БД (сверка с эталоном install/schema.sql)</h2>
    <?php $extraT = $schemaAudit['extra_tables'] ?? array(); $extraC = $schemaAudit['extra_columns'] ?? array(); ?>
    <?php if (empty($extraT) && empty($extraC)): ?>
        <p style="color:#15803d;font-weight:600;margin-bottom:0;">✓ База данных чиста: лишних таблиц и столбцов не обнаружено.</p>
    <?php else: ?>
        <p style="color:#475569;font-size:0.92rem;">Обнаружены таблицы или столбцы, отсутствующие в эталонной схеме дистрибутива. Если вы создавали собственные таблицы или поля для сторонних модулей, просто не отмечайте их. Отметьте только ненужные устаревшие элементы (перед удалением автоматически сохранится SQL-дамп в <code>storage/backups/</code>):</p>
        <form method="POST" action="/admin/migrations/cleanup" onsubmit="return confirm('Удалить отмеченные таблицы и столбцы из базы данных? (Сохранится SQL-бэкап)');">
            <input type="hidden" name="_token" value="<?= $e($csrf) ?>">
            <?php if (!empty($extraT)): ?>
                <h3 style="font-size:1rem;margin:12px 0 8px;">Лишние таблицы:</h3>
                <?php foreach ($extraT as $t): ?>
                    <label style="display:block;padding:6px 10px;border:1px solid #e2e8f0;border-radius:6px;margin-bottom:6px;cursor:pointer;">
                        <input type="checkbox" name="drop_tables[]" value="<?= $e($t['short']) ?>">
                        <code><?= $e($t['name']) ?></code> (записей: <?= (int)$t['rows'] ?>)
                    </label>
                <?php endforeach; ?>
            <?php endif; ?>
            <?php if (!empty($extraC)): ?>
                <h3 style="font-size:1rem;margin:16px 0 8px;">Лишние столбцы в штатных таблицах:</h3>
                <?php foreach ($extraC as $c): ?>
                    <label style="display:block;padding:6px 10px;border:1px solid #e2e8f0;border-radius:6px;margin-bottom:6px;cursor:pointer;">
                        <input type="checkbox" name="drop_columns[]" value="<?= $e($c['short_table'] . '.' . $c['column']) ?>">
                        <code><?= $e($c['table'] . '.' . $c['column']) ?></code> (<?= $e($c['type']) ?>)
                    </label>
                <?php endforeach; ?>
            <?php endif; ?>
            <button type="submit" class="btn btn-danger" style="margin-top:12px;">🗑 Удалить отмеченное (с автобэкапом)</button>
        </form>
    <?php endif; ?>
</div>
