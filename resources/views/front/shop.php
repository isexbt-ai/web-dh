<?php
/**
 * 商城列表页：定位 + 保障条 + 分类/排序 + 商品网格 + 常见问题。
 * 数据：products/categories/categoryCounts/currentCat/currentSort/totalCount/shopIntro
 */
$products = $products ?? [];
$categories = $categories ?? [];
$categoryCounts = $categoryCounts ?? [];
$currentCat = (int) ($currentCat ?? 0);
$currentSort = (string) ($currentSort ?? 'new');
$totalCount = (int) ($totalCount ?? 0);
$shopIntro = (string) ($shopIntro ?? '');

/** 拼接筛选链接：保留当前另一维条件。 */
$shopUrl = static function (int $cat, string $sort): string {
    $query = [];
    if ($cat > 0) {
        $query['cat'] = $cat;
    }
    if ($sort !== 'new') {
        $query['sort'] = $sort;
    }
    return '/shop' . ($query === [] ? '' : '?' . http_build_query($query));
};

$sortLabels = ['new' => '最新上架', 'price' => '价格从低到高', 'hot' => '人气优先'];
?>
<section class="shop-page" aria-labelledby="shopTitle">
    <header class="shop-hero reveal">
        <div class="shop-hero-copy">
            <p class="kicker"><span class="kicker-line"></span>STORE / 01</p>
            <h1 id="shopTitle">数字商店<span class="heading-dot">.</span></h1>
            <?php if ($shopIntro !== ''): ?>
            <p class="shop-lede"><?= e($shopIntro) ?></p>
            <?php endif; ?>
        </div>
        <ul class="shop-promises">
            <li><span class="promise-dot"></span>自动发货</li>
            <li><span class="promise-dot"></span>持续更新</li>
            <li><span class="promise-dot"></span>失效补链</li>
        </ul>
    </header>

    <div id="shopResults">
    <div class="shop-toolbar reveal">
        <nav class="shop-cats" aria-label="商品分类">
            <a class="shop-cat<?= $currentCat === 0 ? ' is-active' : '' ?>" href="<?= e($shopUrl(0, $currentSort)) ?>"
               <?= $currentCat === 0 ? 'aria-current="page"' : '' ?>>全部<span class="cat-count"><?= $totalCount ?></span></a>
            <?php foreach ($categories as $cat): ?>
            <?php $cid = (int) $cat['id']; ?>
            <a class="shop-cat<?= $currentCat === $cid ? ' is-active' : '' ?>" href="<?= e($shopUrl($cid, $currentSort)) ?>"
               <?= $currentCat === $cid ? 'aria-current="page"' : '' ?>><?= e($cat['name']) ?><span class="cat-count"><?= (int) ($categoryCounts[$cid] ?? 0) ?></span></a>
            <?php endforeach; ?>
        </nav>

        <div class="shop-sorts" role="group" aria-label="排序方式">
            <?php foreach ($sortLabels as $key => $label): ?>
            <a class="shop-sort<?= $currentSort === $key ? ' is-active' : '' ?>" href="<?= e($shopUrl($currentCat, $key)) ?>"
               <?= $currentSort === $key ? 'aria-current="true"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($products === []): ?>
    <div class="empty-panel">这个分类下还没有上架商品，可在后台「商品管理」里添加。</div>
    <?php else: ?>
    <div class="product-grid">
        <?php foreach ($products as $product): ?>
            <?= $__view->partial('partials/product-card', ['product' => $product]) ?>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    </div>

    <section class="shop-faq reveal" aria-labelledby="shopFaqTitle">
        <header class="section-head">
            <div>
                <p class="kicker"><span class="kicker-line"></span>BEFORE YOU BUY</p>
                <h2 id="shopFaqTitle">购买须知<span class="heading-dot">.</span></h2>
            </div>
        </header>
        <div class="faq-list">
            <details class="faq-item" open>
                <summary>下单后怎么拿到文件？</summary>
                <p>付款后按商品页说明自助获取（网盘链接或提取码）。多数商品为自动发货，个别需要人工确认，通常十分钟内完成。</p>
            </details>
            <details class="faq-item">
                <summary>链接失效了怎么办？</summary>
                <p>凭订单信息联系客服补链，补链不额外收费。购买后建议先把文件转存到自己的网盘。</p>
            </details>
            <details class="faq-item">
                <summary>资料会不会更新？</summary>
                <p>标有「持续更新」的商品，更新内容会追加到同一链接，无需重复购买。</p>
            </details>
            <details class="faq-item">
                <summary>可以退换吗？</summary>
                <p>数字内容一经发出不支持无理由退款；若文件损坏或与描述不符，可换新或退款。</p>
            </details>
        </div>
    </section>
</section>
