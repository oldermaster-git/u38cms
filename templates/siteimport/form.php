<?php
/**
 * @var string $csrf
 * @var array<string, mixed> $form
 * @var ?array $scan
 * @var ?\App\Modules\SiteImport\ImportResult $result
 * @var ?string $error
 */
$e = static fn(mixed $v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>

<div class="admin-card">
    <h1>Миграция и импорт сайтов</h1>
    <p>Перенос контента и медиафайлов из других движков и статических сайтов на сервере.</p>

    <?php if ($error !== null): ?>
        <div class="alert alert-danger"><?= $e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="/admin/site-import/scan">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">

        <div class="form-group">
            <label>Источник (CMS / формат)</label>
            <select name="driver">
                <option value="danneo" <?= $form['driver'] === 'danneo' ? 'selected' : '' ?>>Danneo CMS 1.5.x (БД + медиа из папки на сервере)</option>
                <option value="static_html" <?= $form['driver'] === 'static_html' ? 'selected' : '' ?>>Одностраничник / Статический HTML (.html, .htm)</option>
                <option value="instantcms" <?= $form['driver'] === 'instantcms' ? 'selected' : '' ?>>InstantCMS 2.18.x (БД + папка upload/)</option>
            </select>
        </div>

        <div class="form-group">
            <label>Путь к директории сайта-источника на сервере</label>
            <input type="text" name="source_dir" value="<?= $e($form['source_dir']) ?>" placeholder="/var/www/user22328/data/www/shvejmash.ru" required>
            <small>Соседние сайты хостера лежат в <code><?= $e(dirname(ROOT_DIR)) ?>/</code></small>
        </div>

        <div class="form-group">
            <label>CSS-селектор основного контента (для HTML)</label>
            <input type="text" name="content_selector" value="<?= $e($form['content_selector']) ?>">
        </div>

        <div class="form-group">
            <label>Префикс для URL (slug) новых страниц (для HTML)</label>
            <input type="text" name="slug_prefix" value="<?= $e($form['slug_prefix']) ?>" placeholder="например: promo">
        </div>

        <div class="form-group">
            <label><input type="checkbox" name="strip_nav_footer" value="1" <?= $form['strip_nav_footer'] ? 'checked' : '' ?>> Вырезать &lt;header&gt;, &lt;nav&gt;, &lt;footer&gt;, &lt;script&gt;, &lt;style&gt; (для HTML)</label><br>
            <label><input type="checkbox" name="create_redirects" value="1" <?= $form['create_redirects'] ? 'checked' : '' ?>> Создавать 301-редиректы со старых ссылок</label><br>
            <label><input type="checkbox" name="add_to_menu" value="1" <?= $form['add_to_menu'] ? 'checked' : '' ?>> Показывать импортированные страницы в меню (для HTML)</label>
        </div>

        <div style="display: flex; gap: 10px; margin-top: 15px;">
            <button type="submit" formaction="/admin/site-import/scan" class="btn">1. Проверить (Dry-Run)</button>
            <button type="submit" formaction="/admin/site-import/run" class="btn btn-primary" onclick="return confirm('Запустить перенос страниц и файлов?')">2. Запустить импорт</button>
        </div>
    </form>
</div>

<?php if ($scan !== null): ?>
    <div class="admin-card" style="margin-top: 20px;">
        <h3>Результат предварительной проверки</h3>
        <p><strong><?= $e($scan['summary']) ?></strong></p>

        <?php if (!empty($scan['items'])): ?>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Исходный адрес</th>
                        <th>Заголовок</th>
                        <th>Будущий URL в u38 CMS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($scan['items'] as $item): ?>
                        <tr>
                            <td><code><?= $e($item['source']) ?></code></td>
                            <td><?= $e($item['title']) ?></td>
                            <td><code><?= $e($item['target_slug']) ?></code></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($result !== null): ?>
    <div class="admin-card" style="margin-top: 20px;">
        <h3>Импорт завершён</h3>
        <ul>
            <li>Импортировано/обновлено страниц: <strong><?= $result->pagesImported ?></strong></li>
            <li>Импортировано/обновлено статей/новостей: <strong><?= $result->postsImported ?></strong></li>
            <li>Скопировано изображений в <code>/uploads/imported/</code>: <strong><?= $result->assetsCopied ?></strong></li>
            <li>Создано 301-редиректов: <strong><?= $result->redirectsCreated ?></strong></li>
        </ul>

        <?php if (!empty($result->errors)): ?>
            <h4>Ошибки:</h4>
            <ul><?php foreach ($result->errors as $err): ?><li><?= $e($err) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>

        <?php if (!empty($result->logs)): ?>
            <h4>Лог операций:</h4>
            <ul><?php foreach ($result->logs as $log): ?><li><?= $e($log) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>
    </div>
<?php endif; ?>
