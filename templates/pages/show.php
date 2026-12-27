<article>
    <h1><?= $e($page->title) ?></h1>
    <div class="page-content">
        <?= $page->content ?>
    </div>
    <?= $extraHtml ?? '' ?>
</article>
