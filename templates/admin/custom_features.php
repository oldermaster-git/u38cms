<?php
$csrf = $csrf ?? $auth->csrfToken();
$cMods = $settings['comments_modules'] ?? [];
$rootMod = (string)($settings['root_module'] ?? 'none');

$modulesList = [
    'blog'      => ['title' => 'Блог (публикации и новости)', 'desc' => 'Показывать форму и дерево комментариев в конце записей блога'],
    'reference' => ['title' => 'Статьи (база знаний)', 'desc' => 'Показывать комментарии в статьях справочника'],
    'photo'     => ['title' => 'Фотоальбомы (отдельные фото)', 'desc' => 'Показывать комментарии при просмотре фотографий'],
    'file'      => ['title' => 'Каталог файлов', 'desc' => 'Показывать комментарии на страницах скачивания файлов'],
    'page'      => ['title' => 'Статические страницы', 'desc' => 'Показывать комментарии на обычных страницах сайта (кроме главной)'],
];
?>
<div class="card">
    <div class="top-bar">
        <div>
            <h1>Настройки комментариев и структуры URL</h1>
            <div style="font-size:0.88rem;color:var(--muted);margin-top:4px;">
                Управление разделами комментирования и выбором главного модуля с короткими адресами
            </div>
        </div>
        <a href="/admin/comments" class="btn btn-outline">← Назад к комментариям</a>
    </div>

    <?php if (!empty($flash)): ?>
        <div style="padding:12px 16px;border-radius:8px;margin-bottom:16px;font-size:0.92rem;background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;">
            <?= $e((string)($flash['message'] ?? '')) ?>
        </div>
    <?php endif; ?>

    <form method="post" action="/admin/comments/settings">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">

        <h2 style="font-size:1.15rem;margin:0 0 12px;">1. В каких модулях разрешены комментарии</h2>
        <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:28px;">
            <?php foreach ($modulesList as $key => $info): ?>
                <label style="display:flex;align-items:flex-start;gap:12px;padding:12px 14px;border:1px solid var(--border);border-radius:8px;cursor:pointer;background:#fff;">
                    <input type="checkbox" name="comments[<?= $e($key) ?>]" value="1"
                           <?= !empty($cMods[$key]) ? 'checked' : '' ?>
                           style="width:18px;height:18px;margin-top:2px;cursor:pointer;">
                    <div>
                        <div style="font-weight:600;font-size:0.96rem;"><?= $e($info['title']) ?></div>
                        <div style="font-size:0.85rem;color:var(--muted);margin-top:2px;"><?= $e($info['desc']) ?></div>
                    </div>
                </label>
            <?php endforeach; ?>
        </div>

        <h2 style="font-size:1.15rem;margin:0 0 8px;">2. Главный модуль с короткими URL (без префикса в адресе)</h2>
        <p style="font-size:0.88rem;color:var(--muted);margin:0 0 14px;">
            Если выбрать модуль главным, его записи будут открываться напрямую от корня сайта:
            <code>домен/категория/запись</code> или <code>домен/запись</code> (если категория не задана).
            Системные разделы и существующие статические страницы сохранят свой приоритет.
        </p>

        <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:24px;">
            <label style="display:flex;align-items:center;gap:10px;padding:12px 14px;border:1px solid var(--border);border-radius:8px;cursor:pointer;">
                <input type="radio" name="root_module" value="none" <?= $rootMod === 'none' ? 'checked' : '' ?>>
                <div>
                    <strong>Стандартные адреса (не выбрано)</strong>
                    <div style="font-size:0.84rem;color:var(--muted);">Все модули работают по своим обычным адресам (/blog/..., /reference/...)</div>
                </div>
            </label>

            <label style="display:flex;align-items:center;gap:10px;padding:12px 14px;border:1px solid var(--border);border-radius:8px;cursor:pointer;">
                <input type="radio" name="root_module" value="blog" <?= $rootMod === 'blog' ? 'checked' : '' ?>>
                <div>
                    <strong>Блог в корне сайта</strong>
                    <div style="font-size:0.84rem;color:var(--muted);">Посты открываются как <code>/категория/пост</code> или <code>/пост</code> (старые ссылки /blog/... также продолжат работать)</div>
                </div>
            </label>

            <label style="display:flex;align-items:center;gap:10px;padding:12px 14px;border:1px solid var(--border);border-radius:8px;cursor:pointer;">
                <input type="radio" name="root_module" value="reference" <?= $rootMod === 'reference' ? 'checked' : '' ?>>
                <div>
                    <strong>Статьи (База знаний) в корне сайта</strong>
                    <div style="font-size:0.84rem;color:var(--muted);">Статьи открываются как <code>/категория/статья</code> или <code>/статья</code></div>
                </div>
            </label>
        </div>

        <button type="submit" class="btn">Сохранить настройки</button>
    </form>
</div>
