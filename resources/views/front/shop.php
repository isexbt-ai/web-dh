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
$shopTitle = (string) ($shopTitle ?? '数字商店');
$shopPromises = $shopPromises ?? [];
$faqEnabled = $faqEnabled ?? false;
$faqTitle = (string) ($faqTitle ?? '购买须知');
$faqKicker = (string) ($faqKicker ?? 'BEFORE YOU BUY');
$faqItems = $faqItems ?? [];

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
            <h1 id="shopTitle"><?= e($shopTitle) ?><span class="heading-dot">.</span></h1>
            <?php if ($shopIntro !== ''): ?>
            <p class="shop-lede"><?= e($shopIntro) ?></p>
            <?php endif; ?>
        </div>
        <?php if ($shopPromises !== []): ?>
        <ul class="shop-promises">
            <?php foreach ($shopPromises as $promise): ?>
            <li><span class="promise-dot"></span><?= e($promise) ?></li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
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

    <?php if ($faqEnabled && $faqItems !== []): ?>
    <section class="shop-faq reveal" aria-labelledby="shopFaqTitle">
        <header class="section-head">
            <div>
                <?php if ($faqKicker !== ''): ?>
                <p class="kicker"><span class="kicker-line"></span><?= e($faqKicker) ?></p>
                <?php endif; ?>
                <h2 id="shopFaqTitle"><?= e($faqTitle) ?><span class="heading-dot">.</span></h2>
            </div>
        </header>
        <div class="faq-list">
            <?php foreach ($faqItems as $i => $item): ?>
            <details class="faq-item"<?= $i === 0 ? ' open' : '' ?>>
                <summary><?= e($item['q']) ?></summary>
                <?php if (($item['a'] ?? '') !== ''): ?>
                <p><?= e($item['a']) ?></p>
                <?php endif; ?>
            </details>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</section>
