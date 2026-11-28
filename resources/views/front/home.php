<?php
/**
 * 首页内容模板：Bento 画廊 + 推荐位 + 分类筛选的图片入口卡片。
 * 数据：siteTitle/siteSubtitle/categoryCards/ads/notices/showcases
 */
$siteTitle = $siteTitle ?? (string) config('seo.site_title');
$siteSubtitle = $siteSubtitle ?? '';
$ads = $ads ?? [];
$categoryCards = $categoryCards ?? [];
$notices = $notices ?? [];
$showcases = $showcases ?? [];
$homeGalleryCount = (int) ($homeGalleryCount ?? 3);
$homeGalleryTitle = (string) ($homeGalleryTitle ?? '此刻，想记住的风景');
$homeLinksTitle = (string) ($homeLinksTitle ?? '常用入口');

$allCards = [];
$categoryCounts = [];
foreach ($categoryCards as $cat) {
    $categoryCounts[(int) $cat['id']] = count($cat['cards']);
    foreach ($cat['cards'] as $card) {
        $card['_cat'] = (int) $cat['id'];
        $allCards[] = $card;
    }
}
$totalCards = count($allCards);
$showcaseItems = $showcases;
$primary = $showcaseItems[0] ?? null;
$sideItems = array_slice($showcaseItems, 1, 2);
?>
<h1 class="sr-only"><?= e($siteTitle) ?><?= $siteSubtitle !== '' ? ' - ' . e($siteSubtitle) : '' ?></h1>

<?php if ($homeGalleryCount > 0): ?>
<section class="gallery-section" aria-labelledby="galleryTitle">
    <header class="section-head reveal">
        <div>
            <p class="kicker"><span class="kicker-line"></span>THE GALLERY / 01</p>
            <h2 id="galleryTitle"><?= e($homeGalleryTitle) ?><span class="heading-dot">.</span></h2>
        </div>
        <p class="section-note"><a class="section-link" href="/showcase">查看全部相册 <span aria-hidden="true">→</span></a></p>
    </header>

    <?php if ($showcaseItems === []): ?>
    <div class="empty-panel reveal">还没有展示照片，可在后台「效果展示」里添加。</div>
    <?php else: ?>
    <div class="showcase-grid<?= count($showcaseItems) === 1 ? ' is-single' : '' ?>">
        <?php if ($primary !== null): ?>
        <figure class="photo-card photo-primary reveal">
            <a class="photo-link" href="/showcase" aria-label="查看相册：<?= e($primary['title']) ?>"></a>
            <img src="<?= e(image_url((string) ($primary['image_url'] ?? $primary['image'] ?? ''))) ?>"
                 alt="<?= e($primary['title']) ?>" fetchpriority="high">
            <span class="photo-tag"><span class="tag-dot"></span>01 / MOMENT</span>
            <span class="photo-meta-tag"><?= e($siteTitle) ?></span>
            <figcaption class="photo-caption">
                <span class="photo-index">01</span>
                <div class="photo-copy">
                    <h3><?= e($primary['title']) ?></h3>
                    <p>Gallery · 点击查看相册</p>
                </div>
            </figcaption>
        </figure>
        <?php endif; ?>

        <?php if ($sideItems !== []): ?>
        <div class="photo-stack" style="--side-count: <?= count($sideItems) ?>">
            <?php foreach ($sideItems as $i => $item): ?>
            <figure class="photo-card reveal">
                <a class="photo-link" href="/showcase" aria-label="查看相册：<?= e($item['title']) ?>"></a>
                <img src="<?= e(image_url((string) ($item['image_url'] ?? $item['image'] ?? ''))) ?>"
                     alt="<?= e($item['title']) ?>" loading="lazy">
                <span class="photo-tag"><span class="tag-dot"></span>0<?= $i + 2 ?> / MOMENT</span>
                <figcaption class="photo-caption">
                    <span class="photo-index">0<?= $i + 2 ?></span>
                    <div class="photo-copy">
                        <h3><?= e($item['title']) ?></h3>
                        <p>Gallery · 点击查看相册</p>
                    </div>
                </figcaption>
            </figure>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php if ($ads !== []): ?>
<section class="ads-section" aria-label="推荐位">
    <div class="ad-carousel" id="adCarousel">
        <?php foreach ($ads as $i => $ad): ?>
        <?php
        $adImage = image_url((string) ($ad['image'] ?? ''));
        $adLink = trim((string) ($ad['link'] ?? ''));
        if (preg_match('/^\s*javascript:/i', $adLink)) {
            $adLink = '';
        }
        ?>
        <div class="ad-slide<?= $i === 0 ? ' is-active' : '' ?>">
            <?php if ($adImage !== ''): ?>
            <img src="<?= e($adImage) ?>" alt="<?= e($ad['title']) ?>" <?= $i === 0 ? '' : 'loading="lazy"' ?>>
            <?php else: ?>
            <span class="ad-placeholder"><?= e($ad['title']) ?></span>
            <?php endif; ?>
            <span class="ad-veil" aria-hidden="true"></span>
            <span class="ad-caption">
                <span class="ad-kicker">RECOMMENDED</span>
                <strong><?= e($ad['title']) ?></strong>
            </span>
            <?php if ($adLink !== ''): ?>
            <a class="ad-link" href="<?= e($adLink) ?>" target="_blank" rel="noopener" aria-label="<?= e($ad['title']) ?>"></a>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php if (count($ads) > 1): ?>
        <div class="ad-dots" aria-hidden="true">
            <?php foreach ($ads as $i => $ad): ?>
            <span class="ad-dot<?= $i === 0 ? ' is-active' : '' ?>" data-index="<?= $i ?>"></span>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<section class="links-section" aria-labelledby="linksTitle">
    <header class="section-head reveal">
        <div>
            <p class="kicker"><span class="kicker-line"></span>EVERYDAY / 02</p>
            <h2 id="linksTitle"><?= e($homeLinksTitle) ?></h2>
        </div>
        <p class="section-note"><span class="count-pill" id="linkCount"><?= str_pad((string) $totalCards, 2, '0', STR_PAD_LEFT) ?></span> 个被精选的去处</p>
    </header>

    <?php if ($categoryCards !== []): ?>
    <nav class="home-cats" id="homeCats" aria-label="分类筛选">
        <button class="is-active" type="button" data-cat="all" aria-pressed="true">全部<span class="cat-count"><?= $totalCards ?></span></button>
        <?php foreach ($categoryCards as $cat): ?>
        <button type="button" data-cat="<?= (int) $cat['id'] ?>" aria-pressed="false">
            <?= e($cat['name']) ?><span class="cat-count"><?= (int) $categoryCounts[(int) $cat['id']] ?></span>
        </button>
        <?php endforeach; ?>
    </nav>
    <?php endif; ?>

    <div class="link-grid" id="linkGrid" data-count="<?= $totalCards ?>">
        <?php foreach ($allCards as $i => $card): ?>
            <?= $__view->partial('partials/card-item', ['card' => $card, 'index' => $i, 'categoryId' => $card['_cat']]) ?>
        <?php endforeach; ?>
    </div>
    <?php if ($allCards === []): ?>
    <div class="empty-panel">还没有加入任何入口，可在后台「导航卡片」里添加。</div>
    <?php endif; ?>
    <div class="empty-panel filter-empty" id="filterEmpty" hidden>这个分类下还没有入口。</div>
    <p class="links-footnote">每一张卡片与照片，都在后台随时可以替换。</p>
</section>

<?php if (!empty($notices)): ?>
<div class="notice-modal" id="noticeModal">
    <div class="notice-modal-overlay"></div>
    <div class="notice-modal-content" role="dialog" aria-modal="true" aria-label="公告">
        <div class="notice-modal-header">
            <h3>公告</h3>
            <button class="notice-modal-close" id="noticeClose" type="button" aria-label="关闭">&times;</button>
        </div>
        <div class="notice-modal-body">
            <?php foreach ($notices as $notice): ?>
            <div class="notice-modal-item">
                <strong><?= e($notice['title']) ?></strong>
                <p><?= e($notice['content']) ?></p>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="notice-modal-footer">
            <label class="notice-dont-show">
                <input type="checkbox" id="noticeDontShow"> 今日不再显示
            </label>
            <button class="notice-modal-confirm" id="noticeConfirm" type="button">我知道了</button>
        </div>
    </div>
</div>
<?php endif; ?>