<?php
/**
 * 分类独立页：某分类全部入口卡片。
 * 数据：category/cards
 */
$category = $category ?? [];
$cards = $cards ?? [];
?>
<section class="category-page" aria-labelledby="categoryTitle">
    <header class="section-head page-head reveal">
        <div>
            <p class="kicker"><span class="kicker-line"></span>CATEGORY · COLLECTION</p>
            <h1 id="categoryTitle"><?= e($category['name']) ?><span class="heading-dot">.</span></h1>
        </div>
        <p class="section-note"><span class="count-pill"><?= str_pad((string) count($cards), 2, '0', STR_PAD_LEFT) ?></span> 个入口</p>
    </header>

    <nav class="page-crumbs reveal" aria-label="面包屑">
        <a href="/">首页</a><span>/</span><span aria-current="page"><?= e($category['name']) ?></span>
    </nav>

    <?php if ($cards !== []): ?>
    <div class="link-grid">
        <?php foreach ($cards as $i => $card): ?>
            <?= $__view->partial('partials/card-item', ['card' => $card, 'index' => $i, 'categoryId' => (int) $category['id']]) ?>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="empty-panel">该分类暂时没有入口。</div>
    <?php endif; ?>

    <div class="page-actions page-actions-start">
        <a class="secondary-button" href="/">
            <svg class="icon" aria-hidden="true"><use href="#i-arrow-left"></use></svg>
            返回首页
        </a>
    </div>
</section>