<?php
/**
 * Шаблон просмотра отдельной статьи блога
 * Файл: templates/blog/show.php
 */
?>
<article>
    <?php if (!empty($post->cover) && !str_contains((string)$post->content, (string)$post->cover)): ?>
        <figure style="margin: 0 0 20px;">
            <img src="<?= $e($post->cover) ?>" alt="<?= $e($post->title) ?>" style="width: 100%; max-height: 480px; object-fit: cover; border-radius: 10px; display: block; margin: 0 auto;">
        </figure>
    <?php endif; ?>
    <div style="font-size: 0.88rem; color: #64748b; margin-bottom: 12px; display: flex; gap: 10px; flex-wrap: wrap;">
        <a href="/blog" style="color: #64748b; text-decoration: none;">Блог</a> /
        <a href="/blog/<?= $e($post->categorySlug) ?>" style="color: var(--accent); text-decoration: none; font-weight: 600;"><?= $e($post->categoryTitle) ?></a>
        <span>• <?= date('d.m.Y H:i', strtotime($post->publishedAt)) ?></span>
        <span>• 👁 <?= $post->views + 1 ?></span>
    </div>
    <h1><?= $e($post->title) ?></h1>
    <div class="page-content">
        <?= $post->content ?>
    </div>
    <?= $extraHtml ?? '' ?>
</article>
<?php
$cModule = 'blog';
$cTarget = $post->id;
$cBack = '/blog/' . $post->slug;
include dirname(__DIR__) . '/partials/comments.php';
?>