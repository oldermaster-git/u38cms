<?php
/**
 * Устав и руководство администратора u38 CMS
 * Файл: templates/admin/manual.php
 */
?>
<div class="card">
    <div class="top-bar">
        <h1>Устав и руководство администратора u38 CMS</h1>
        <a href="/admin" class="btn btn-outline">← На главную админки</a>
    </div>

    <div style="display:flex;flex-direction:column;gap:20px;line-height:1.6;">
        <section style="padding:16px 18px;border:1px solid var(--border);border-radius:8px;background:#f8fafc;">
            <h2 style="margin:0 0 8px;font-size:1.12rem;color:var(--accent);">1. Разделы контента и клонирование</h2>
            <ul style="margin:0;padding-left:20px;color:#334155;">
                <li><strong>Страницы</strong> — статические разделы сайта (Главная <code>home</code>, О проекте, Контакты).</li>
                <li><strong>Блог</strong> — хронологическая лента с рубриками, тегами и RSS-лентой <code>/feed.xml</code>.</li>
                <li><strong>Статьи</strong> — двухуровневый каталог публикаций с разделами и подразделами (материалы с <code>.html</code>).</li>
                <li><strong>Фотоальбомы</strong> — галерея (<code>/albums</code>) с пакетной загрузкой фото, авторесайзом и WebP.</li>
                <li><strong>Файлы</strong> — файловый архив (<code>/files</code>) с подсчётом скачиваний (загрузка на сервер или внешняя ссылка).</li>
                <li><strong>Конструктор разделов</strong> — создание любых новых разделов (Новости, Обзоры, Кейсы) в один клик с собственными рубриками, обложками и комментариями.</li>
            </ul>
        </section>

        <section style="padding:16px 18px;border:1px solid var(--border);border-radius:8px;background:#f8fafc;">
            <h2 style="margin:0 0 8px;font-size:1.12rem;color:var(--accent);">2. Шорткоды, блоки и SEO-разметка FAQ</h2>
            <ul style="margin:0;padding-left:20px;color:#334155;">
                <li><strong>Вывод любого блока в тексте статьи:</strong> <code>[block:slug]</code> (или выбор из выпадающего списка в панели редактора).</li>
                <li><strong>Последние комментарии (для вставки в блоки):</strong>
                    <code>[latest_comments:all:5]</code> (все разделы),
                    <code>[latest_comments:blog:5]</code> (блог),
                    <code>[latest_comments:reference:5]</code> (статьи).
                </li>
                <li><strong>Блок FAQ (Вопрос — Ответ):</strong> в редакторе блока нажмите <strong>«❓ + FAQ»</strong> для каждого вопроса. На сайте появится сворачиваемый аккордеон, а в код страницы автоматически добавится SEO-разметка <code>FAQPage</code>.</li>
                <li><strong>Быстрые виджеты комментариев:</strong> включаются галочками в верхней части страницы <em>Система → Блоки и виджеты</em>.</li>
                <li><strong>Виджет блога на главной странице:</strong> при лимите <strong>1</strong> выводит полный текст последней публикации (удобно для автообновления нижней части главной страницы), при лимите <strong>2 и более</strong> — ленту карточек с миниатюрами и анонсами.</li>
            </ul>
        </section>

        <section style="padding:16px 18px;border:1px solid var(--border);border-radius:8px;background:#f8fafc;">
            <h2 style="margin:0 0 8px;font-size:1.12rem;color:var(--accent);">3. Меню, редиректы 301 и регламент обслуживания</h2>
            <ul style="margin:0;padding-left:20px;color:#334155;">
                <li><strong>Меню сайта:</strong> каждый новый раздел, альбом или рубрику необходимо добавить в меню (<em>Система → Меню</em> или через кнопку <strong>«+ В меню»</strong>). Поддерживаются 3 зоны и 2 уровня вложенности.</li>
                <li><strong>Редиректы 301/302:</strong> при переезде со старого сайта или смене URL обязательно прописывайте перенаправление со старого адреса на новый в разделе <em>Система → Редиректы</em>, чтобы не терять поисковый трафик.</li>
                <li><strong>Карта сайта и поиск:</strong> <code>/sitemap.xml</code> и встроенный поиск автоматически индексируют активные страницы, блог, статьи, фотоальбомы, каталог файлов и все клонированные разделы.</li>
                <li><strong>Резервные копии:</strong> перед крупными изменениями структуры или импортом данных создавайте снимок БД и загрузок в <em>Система → Резервные копии</em>.</li>
            </ul>
        </section>

        <section style="padding:16px 18px;border:1px solid var(--border);border-radius:8px;background:#f8fafc;">
            <h2 style="margin:0 0 8px;font-size:1.12rem;color:var(--accent);">4. Комментарии, короткие URL и контроль шаблонов (v2.5.0+)</h2>
            <ul style="margin:0;padding-left:20px;color:#334155;">
                <li><strong>Настройка разделов комментариев:</strong> в разделе <em>Комментарии → Разделы и короткие URL</em> (<code>/admin/comments/settings</code>) можно включать или отключать комментарии отдельно для блога, статей, фотоальбомов, каталога файлов и страниц.</li>
                <li><strong>Главный модуль в корне домена:</strong> там же можно выбрать «Блог» или «Статьи» главным разделом сайта — записи начнут открываться по коротким адресам <code>/категория/запись</code> и <code>/запись</code> без префикса раздела, а SEO-крошки и разметка Schema.org подстроятся автоматически.</li>
                <li><strong>Кастомные доработки без потери при апдейте:</strong> собственные маршруты и события размещайте в <code>config/custom_routes.php</code> и <code>config/custom_services.php</code>, а изменённые шаблоны — в своей теме (<em>Система → Темы оформления</em>) или в папке <code>templates/custom/</code>.</li>
                <li><strong>Аудит шаблонов после обновления:</strong> при обновлении ядра система проверяет контрольные суммы шаблонов, предупреждает о переопределённых файлах и записывает журнал изменений в <code>storage/logs/template_updates.md</code>.</li>
            </ul>
        </section>
    </div>
</div>
