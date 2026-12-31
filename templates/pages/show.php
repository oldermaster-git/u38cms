<article>
    <h1><?= $e($page->title) ?></h1>
    <div class="page-content">
        <?= $page->content ?>
    </div>
    <?= $extraHtml ?? '' ?>
</article>

<?php if (($page->slug ?? '') !== 'home'): ?>
<?php
$cModule = 'page';
$cTarget = (int)$page->id;
$commentsPartial = dirname(__DIR__) . '/partials/comments.php';
if (is_file($commentsPartial)) {
    require $commentsPartial;
}
?>
<?php endif; ?>
