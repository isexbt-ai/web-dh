<?php
/**
 * 商品详情页：图集 + 卖点 + 价格与购买 + 详情正文 + 相关推荐。
 * 数据：product/images/related/crumbs
 */
$product = $product ?? [];
$images = $images ?? [];
$related = $related ?? [];
$crumbs = $crumbs ?? [];

$pId = (int) ($product['id'] ?? 0);
$title = (string) ($product['title'] ?? '');
$subtitle = (string) ($product['subtitle'] ?? '');
$summary = trim((string) ($product['summary'] ?? ''));
$price = trim((string) ($product['price'] ?? ''));
$orig = trim((string) ($product['orig_price'] ?? ''));
$showOrig = $orig !== '' && is_numeric($orig) && is_numeric($price) && (float) $orig > (float) $price;
$badge = trim((string) ($product['badge'] ?? ''));
$categoryName = trim((string) ($product['category_name'] ?? ''));
$buyUrl = trim((string) ($product['buy_url'] ?? ''));
if (preg_match('/^\s*javascript:/i', $buyUrl)) {
    $buyUrl = '';
}
$deliveryNote = trim((string) ($product['delivery_note'] ?? ''));
$tags = array_values(array_filter(array_map('trim', explode(',', (string) ($product['tags'] ?? '')))));

$mainImage = $images !== [] ? image_url((string) $images[0]) : '';
$updatedAt = strtotime((string) ($product['updated_at'] ?? $product['created_at'] ?? 'now')) ?: time();
?>
<div class="product-page">
    <nav class="page-crumbs reveal" aria-label="面包屑">
        <?php foreach ($crumbs as $i => $crumb): ?>
            <?php if ($i > 0): ?><span>/</span><?php endif; ?>
            <?php if ($i === count($crumbs) - 1): ?>
            <span aria-current="page"><?= e($crumb['name']) ?></span>
            <?php else: ?>
            <a href="<?= e((string) ($crumb['path'] ?? '/shop')) ?>"><?= e($crumb['name']) ?></a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>

    <div class="product-detail reveal">
        <div class="product-gallery">
            <div class="product-stage<?= $mainImage === '' ? ' is-empty' : '' ?>">
                <?php if ($mainImage !== ''): ?>
                <img id="productMainImage" src="<?= e($mainImage) ?>" alt="<?= e($title) ?>" fetchpriority="high">
                <?php else: ?>
                <span class="product-fallback" aria-hidden="true"><?= e(mb_substr($title, 0, 1)) ?></span>
                <?php endif; ?>
            </div>
            <?php if (count($images) > 1): ?>
            <div class="product-thumbs" id="productThumbs">
                <?php foreach ($images as $i => $image): ?>
                <button class="product-thumb<?= $i === 0 ? ' is-active' : '' ?>" type="button"
                        data-src="<?= e(image_url((string) $image)) ?>"
                        aria-label="查看第 <?= $i + 1 ?> 张图">
                    <img src="<?= e(image_url((string) $image)) ?>" alt="" loading="lazy">
                </button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <div class="product-info">
            <div class="product-info-head">
                <?php if ($categoryName !== ''): ?>
                <a class="product-cat-link" href="/shop?cat=<?= (int) $product['category_id'] ?>"><?= e($categoryName) ?></a>
                <?php endif; ?>
                <?php if ($badge !== ''): ?><span class="product-badge is-inline"><?= e($badge) ?></span><?php endif; ?>
            </div>
            <h1><?= e($title) ?></h1>
            <?php if ($subtitle !== ''): ?>
            <p class="product-lede"><?= e($subtitle) ?></p>
            <?php endif; ?>

            <div class="product-price-row">
                <strong class="product-price-lg"><?= e(price_label($price)) ?></strong>
                <?php if ($showOrig): ?><del><?= e(price_label($orig)) ?></del><?php endif; ?>
            </div>

            <?php if ($tags !== []): ?>
            <ul class="product-chips">
                <?php foreach ($tags as $tag): ?><li><?= e($tag) ?></li><?php endforeach; ?>
            </ul>
            <?php endif; ?>

            <div class="product-buy">
                <?php if ($buyUrl !== ''): ?>
                <a class="primary-button product-buy-btn" href="<?= e($buyUrl) ?>" target="_blank" rel="noopener nofollow">
                    <span>立即购买</span>
                    <svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right"></use></svg>
                </a>
                <?php else: ?>
                <a class="primary-button product-buy-btn" href="/guestbook">
                    <span>咨询购买</span>
                    <svg class="icon" aria-hidden="true"><use href="#i-mail"></use></svg>
                </a>
                <?php endif; ?>
                <a class="secondary-button" href="/shop">
                    <svg class="icon" aria-hidden="true"><use href="#i-arrow-left"></use></svg>
                    <span>回到商城</span>
                </a>
            </div>

            <?php if ($deliveryNote !== ''): ?>
            <div class="product-delivery">
                <span class="delivery-label">发货说明</span>
                <p><?= e($deliveryNote) ?></p>
            </div>
            <?php endif; ?>

            <dl class="product-meta">
                <div><dt>分类</dt><dd><?= e($categoryName !== '' ? $categoryName : '未分类') ?></dd></div>
                <div><dt>更新时间</dt><dd><?= e(date('Y-m-d', $updatedAt)) ?></dd></div>
                <div><dt>浏览</dt><dd><?= (int) ($product['click_count'] ?? 0) ?> 次</dd></div>
            </dl>
        </div>
    </div>

    <section class="product-content reveal" aria-labelledby="productContentTitle">
        <header class="section-head">
            <div>
                <p class="kicker"><span class="kicker-line"></span>WHAT'S INSIDE</p>
                <h2 id="productContentTitle">包含内容<span class="heading-dot">.</span></h2>
            </div>
        </header>
        <?php if ($summary !== ''): ?>
        <p class="product-summary"><?= e($summary) ?></p>
        <?php endif; ?>
        <div class="reader-body">
            <?php if (trim((string) ($product['content'] ?? '')) !== ''): ?>
                <?= rich_html((string) $product['content']) ?>
            <?php else: ?>
                <p>这个商品还没有补充详细说明。</p>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($related !== []): ?>
    <section class="product-related" aria-labelledby="productRelatedTitle">
        <header class="section-head">
            <div>
                <p class="kicker"><span class="kicker-line"></span>MORE LIKE THIS</p>
                <h2 id="productRelatedTitle">同类推荐<span class="heading-dot">.</span></h2>
            </div>
        </header>
        <div class="product-grid is-compact">
            <?php foreach ($related as $item): ?>
                <?= $__view->partial('partials/product-card', ['product' => $item]) ?>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</div>
<script src="/assets/js/shop.js" defer></script>
