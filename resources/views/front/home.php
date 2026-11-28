<?php
/**
 * 首页内容模板：顶部推荐位 + 分类入口卡片 + 双列相册画廊。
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
$topArticles = $topArticles ?? [];

/** 文章分类标签：优先 category，其次首个关键词。 */
$articleCategoryOf = static function (array $article): string {
    $category = trim((string) ($article['category'] ?? ''));
    if ($category !== '') {
        return $category;
    }
    $keywords = trim((string) ($article['keywords'] ?? ''));
    $first = $keywords !== '' ? trim(explode(',', $keywords)[0]) : '';
    return $first !== '' ? $first : '随笔';
};
$articleDateOf = static function (array $article): string {
    return date('m 月 d 日', strtotime((string) ($article['created_at'] ?? 'now')));
};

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
?>
<h1 class="sr-only"><?= e($siteTitle) ?><?= $siteSubtitle !== '' ? ' - ' . e($siteSubtitle) : '' ?></h1>

<?php if ($ads !== []): ?>
<section class="ads-section" aria-label="展示区域">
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
            <p class="kicker"><span class="kicker-line"></span>EVERYDAY / 01</p>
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
</section>

<?php if ($homeGalleryCount > 0): ?>
<section class="gallery-section" aria-labelledby="galleryTitle">
    <header class="section-head reveal">
        <div>
            <p class="kicker"><span class="kicker-line"></span>THE GALLERY / 02</p>
            <h2 id="galleryTitle"><?= e($homeGalleryTitle) ?><span class="heading-dot">.</span></h2>
        </div>
        <p class="section-note"><a class="section-link" href="/showcase">查看全部相册 <span aria-hidden="true">→</span></a></p>
    </header>

    <?php if ($showcaseItems === []): ?>
    <div class="empty-panel reveal">还没有展示照片，可在后台「效果展示」里添加。</div>
    <?php else: ?>
    <div class="showcase-grid<?= count($showcaseItems) === 1 ? ' is-single' : '' ?>">
        <?php foreach ($showcaseItems as $i => $item): ?>
        <?php $indexLabel = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT); ?>
        <figure class="photo-card reveal">
            <a class="photo-link" href="/showcase" aria-label="查看相册：<?= e($item['title']) ?>"></a>
            <img src="<?= e(image_url((string) ($item['image_url'] ?? $item['image'] ?? ''))) ?>"
                 alt="<?= e($item['title']) ?>" loading="lazy">
            <span class="photo-tag"><span class="tag-dot"></span><?= $indexLabel ?> / MOMENT</span>
            <figcaption class="photo-caption">
                <span class="photo-index"><?= $indexLabel ?></span>
                <div class="photo-copy">
                    <h3><?= e($item['title']) ?></h3>
                    <p>Gallery · 点击查看相册</p>
                </div>
            </figcaption>
        </figure>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php if ($topArticles !== []): ?>
<section class="home-articles" aria-labelledby="homeArticlesTitle">
    <header class="section-head reveal">
        <div>
            <p class="kicker"><span class="kicker-line"></span>NOTES / 03</p>
            <h2 id="homeArticlesTitle">最多人读的文章<span class="heading-dot">.</span></h2>
        </div>
        <p class="section-note">
            <a class="section-link" href="/articles">查看全部文章 <span aria-hidden="true">→</span></a>
        </p>
    </header>
    <div class="article-list">
        <?php foreach ($topArticles as $i => $article): ?>
        <?php
        $reads = (int) ($article['click_count'] ?? 0);
        $summary = trim((string) ($article['summary'] ?? ''));
        $thumb = (string) ($article['thumb'] ?? '');
        ?>
        <a class="article-item home-article-item<?= $thumb === '' ? ' no-thumb' : '' ?> reveal"
           href="/article/<?= (int) $article['id'] ?>-<?= e($article['slug'] ?? 'item') ?>.html">
            <span class="article-number"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
            <?php if ($thumb !== ''): ?>
            <span class="home-article-thumb">
                <img src="<?= e($thumb) ?>" alt="<?= e($article['title']) ?>" loading="lazy" decoding="async">
            </span>
            <?php endif; ?>
            <div class="article-main">
                <div class="article-tags">
                    <span><?= e($articleCategoryOf($article)) ?></span>
                    <span><?= e($articleDateOf($article)) ?></span>
                </div>
                <h3><?= e($article['title']) ?></h3>
                <?php if ($summary !== ''): ?>
                <p class="article-excerpt"><?= e(mb_substr($summary, 0, 80)) ?></p>
                <?php endif; ?>
            </div>
            <span class="article-side-meta">
                <span><?= $reads > 0 ? $reads . ' 次阅读' : '最近发布' ?></span>
            </span>
            <span class="article-arrow" aria-hidden="true">
                <svg class="icon"><use href="#i-arrow-up-right"></use></svg>
            </span>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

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