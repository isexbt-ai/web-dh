<?php
/**
 * 卡片详情页：大图 + 介绍 + 访问入口。
 * 数据：card
 */
$card = $card ?? [];
$imageSrc = image_url((string) ($card['image'] ?? ''));
$link = trim((string) ($card['link'] ?? ''));
if (preg_match('/^\s*javascript:/i', $link)) {
    $link = '';
}
$initial = mb_substr((string) $card['title'], 0, 1);
$createdAt = strtotime((string) ($card['created_at'] ?? 'now')) ?: time();
?>
<div class="article-page card-page">
    <nav class="page-crumbs reveal" aria-label="面包屑">
        <a href="/">首页</a><span>/</span>
        <?php if (!empty($card['category_name']) && !empty($card['category_id'])): ?>
        <a href="/category/<?= (int) $card['category_id'] ?>.html"><?= e($card['category_name']) ?></a><span>/</span>
        <?php endif; ?>
        <span aria-current="page"><?= e($card['title']) ?></span>
    </nav>

    <article class="card-detail reveal">
        <div class="card-detail-cover<?= $imageSrc === '' ? ' is-empty' : '' ?>">
            <?php if ($imageSrc !== ''): ?>
            <img src="<?= e($imageSrc) ?>" alt="<?= e($card['title']) ?>" fetchpriority="high">
            <?php else: ?>
            <span class="card-detail-monogram" aria-hidden="true"><?= e($initial) ?></span>
            <?php endif; ?>
            <span class="card-detail-veil" aria-hidden="true"></span>
            <div class="card-detail-heading">
                <p class="kicker"><span class="kicker-line"></span>ENTRY<?= !empty($card['category_name']) ? ' · ' . e($card['category_name']) : '' ?></p>
                <h1><?= e($card['title']) ?></h1>
                <div class="reader-meta">
                    <span><?= (int) ($card['click_count'] ?? 0) ?> 次浏览</span>
                    <span class="meta-dot"></span>
                    <span><?= e(date('Y-m-d', $createdAt)) ?></span>
                </div>
            </div>
        </div>

        <div class="card-detail-body">
            <div class="reader-body">
                <?php if (!empty($card['detail'])): ?>
                    <?= $__view->partial('partials/rich-text', ['raw' => $card['detail']]) ?>
                <?php else: ?>
                    <p>这个入口还没有写下介绍。</p>
                <?php endif; ?>
            </div>

            <div class="page-actions">
                <a class="secondary-button" href="/">
                    <svg class="icon" aria-hidden="true"><use href="#i-arrow-left"></use></svg>
                    返回首页
                </a>
                <?php if ($link !== '' && $link !== '#'): ?>
                <a class="primary-button" href="<?= e($link) ?>" target="_blank" rel="noopener nofollow">
                    <span>访问链接</span>
                    <svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right"></use></svg>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </article>
</div>