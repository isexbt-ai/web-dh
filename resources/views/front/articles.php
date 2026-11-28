<?php
/**
 * 文章列表页：主推文章 + 归档列表 + 分页。
 * 数据：articles/page/pages
 */
$articles = $articles ?? [];
$page = (int) ($page ?? 1);
$pages = (int) ($pages ?? 1);

$featured = $page === 1 ? ($articles[0] ?? null) : null;
$rest = $featured !== null ? array_slice($articles, 1) : $articles;
$numberOffset = $featured !== null ? 2 : 1;

/** 取第一个关键词作为文章分类标签。 */
$categoryOf = static function (array $article): string {
    $category = trim((string) ($article['category'] ?? ''));
    if ($category !== '') {
        return $category;
    }
    $keywords = trim((string) ($article['keywords'] ?? ''));
    if ($keywords === '') {
        return '随笔';
    }
    $first = trim(explode(',', $keywords)[0]);
    return $first !== '' ? $first : '随笔';
};
$dateOf = static fn (array $article): string => date('Y-m-d', strtotime((string) ($article['created_at'] ?? 'now')));
?>
<section class="articles-page" aria-labelledby="articlesTitle">
    <header class="section-head page-head reveal">
        <div>
            <p class="kicker"><span class="kicker-line"></span>NOTES / 03</p>
            <h1 id="articlesTitle">文章<span class="heading-dot">.</span></h1>
        </div>
        <p class="section-note">写下来的，才算真的发生过。</p>
    </header>

    <?php if ($articles === []): ?>
    <div class="empty-panel">还没有发布文章，静候第一篇。</div>
    <?php else: ?>
    <?php if ($featured !== null): ?>
    <a class="featured-article reveal<?= empty($featured['cover_image']) ? ' no-cover' : '' ?>"
       href="/article/<?= (int) $featured['id'] ?>-<?= e($featured['slug'] ?? 'item') ?>.html">
        <div class="featured-copy">
            <p class="small-label">FEATURED · <?= e($categoryOf($featured)) ?></p>
            <h2><?= e($featured['title']) ?></h2>
            <?php if (!empty($featured['summary'])): ?>
            <p class="featured-excerpt"><?= e($featured['summary']) ?></p>
            <?php endif; ?>
            <span class="featured-meta">
                <span><?= e($dateOf($featured)) ?></span>
                <span class="meta-dot"></span>
                <span>阅读全文</span>
            </span>
            <span class="read-link">打开这篇文章
                <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg>
            </span>
        </div>
        <?php if (!empty($featured['cover_image'])): ?>
        <div class="featured-cover">
            <?php $coverSrc = (string) ($featured['thumb'] ?? ''); ?>
            <img src="<?= e($coverSrc !== '' ? $coverSrc : image_url((string) $featured['cover_image'])) ?>" alt="<?= e($featured['title']) ?>">
        </div>
        <?php endif; ?>
    </a>
    <?php endif; ?>

    <section class="article-archive" aria-labelledby="archiveTitle">
        <div class="archive-head">
            <h2 id="archiveTitle"><?= $featured !== null ? '继续阅读' : '全部文章' ?></h2>
            <span class="archive-caption"><?= $featured !== null ? 'MORE STORIES' : 'PAGE ' . $page ?></span>
        </div>
        <?php if ($rest === []): ?>
        <div class="article-list">
            <p class="article-list-empty">更多文章正在路上。</p>
        </div>
        <?php else: ?>
        <div class="article-list">
            <?php foreach ($rest as $i => $article): ?>
            <a class="article-item" href="/article/<?= (int) $article['id'] ?>-<?= e($article['slug'] ?? 'item') ?>.html">
                <span class="article-number"><?= str_pad((string) ($i + $numberOffset), 2, '0', STR_PAD_LEFT) ?></span>
                <div class="article-main">
                    <div class="article-tags">
                        <span><?= e($categoryOf($article)) ?></span>
                        <span><?= e(date('m 月 d 日', strtotime((string) ($article['created_at'] ?? 'now')))) ?></span>
                    </div>
                    <h3><?= e($article['title']) ?></h3>
                    <?php if (!empty($article['summary'])): ?>
                    <p class="article-excerpt"><?= e($article['summary']) ?></p>
                    <?php endif; ?>
                </div>
                <span class="article-side-meta">
                    <span><?= e($dateOf($article)) ?></span>
                </span>
                <span class="article-arrow" aria-hidden="true">
                    <svg class="icon"><use href="#i-arrow-up-right"></use></svg>
                </span>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <?= $__view->partial('partials/pagination', ['page' => $page, 'pages' => $pages, 'base' => '/articles', 'label' => '文章']) ?>
</section>