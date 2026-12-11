<?php
/**
 * 商品卡（商城列表 / 相关推荐共用）。
 * 数据：product
 */
$product = $product ?? [];
$pId = (int) ($product['id'] ?? 0);
$cover = image_url((string) ($product['cover'] ?? ''));
$title = (string) ($product['title'] ?? '');
$badge = trim((string) ($product['badge'] ?? ''));
$categoryName = trim((string) ($product['category_name'] ?? ''));
$price = trim((string) ($product['price'] ?? ''));
$orig = trim((string) ($product['orig_price'] ?? ''));
$showOrig = $orig !== '' && is_numeric($orig) && is_numeric($price) && (float) $orig > (float) $price;

$subtitle = trim((string) ($product['subtitle'] ?? ''));
if ($subtitle === '') {
    $subtitle = trim((string) ($product['summary'] ?? ''));
}
$subtitle = mb_substr($subtitle, 0, 42);

$tags = array_slice(array_values(array_filter(array_map('trim', explode(',', (string) ($product['tags'] ?? ''))))), 0, 2);
?>
<a class="product-card reveal" href="/shop/<?= $pId ?>.html">
    <span class="product-cover">
        <?php if ($cover !== ''): ?>
        <img src="<?= e($cover) ?>" alt="<?= e($title) ?>" loading="lazy" decoding="async">
        <?php else: ?>
        <span class="product-fallback" aria-hidden="true"><?= e(mb_substr($title, 0, 1)) ?></span>
        <?php endif; ?>
        <?php if ($badge !== ''): ?>
        <span class="product-badge"><?= e($badge) ?></span>
        <?php endif; ?>
    </span>
    <span class="product-body">
        <?php if ($categoryName !== '' || $tags !== []): ?>
        <span class="product-tags">
            <?php if ($categoryName !== ''): ?><span class="product-tag is-cat"><?= e($categoryName) ?></span><?php endif; ?>
            <?php foreach ($tags as $tag): ?><span class="product-tag"><?= e($tag) ?></span><?php endforeach; ?>
        </span>
        <?php endif; ?>
        <strong class="product-title"><?= e($title) ?></strong>
        <?php if ($subtitle !== ''): ?>
        <span class="product-sub"><?= e($subtitle) ?></span>
        <?php endif; ?>
        <span class="product-foot">
            <span class="product-price">
                <?= e(price_label($price)) ?>
                <?php if ($showOrig): ?><del><?= e(price_label($orig)) ?></del><?php endif; ?>
            </span>
            <span class="product-go" aria-hidden="true">
                <svg class="icon"><use href="#i-arrow-right"></use></svg>
            </span>
        </span>
    </span>
</a>
