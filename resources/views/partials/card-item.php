<?php
/**
 * 入口卡片 partial（事件委托计数，无 inline onclick）。
 * 数据：card / index / categoryId
 */
$card = $card ?? [];
$index = (int) ($index ?? 0);
$categoryId = (int) ($categoryId ?? ($card['category_id'] ?? 0));

$cardType = (string) ($card['card_type'] ?? 'link');
$imageSrc = (string) ($card['thumb'] ?? '');
if ($imageSrc === '') {
    $imageSrc = image_url((string) ($card['image'] ?? ''));
}
$link = trim((string) ($card['link'] ?? ''));
if (preg_match('/^\s*javascript:/i', $link)) {
    $link = '';
}

$detailText = trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) ($card['detail'] ?? ''))));
$description = $detailText !== ''
    ? mb_substr($detailText, 0, 46)
    : (string) ($card['category_name'] ?? '精选入口');
$initial = mb_substr((string) ($card['title'] ?? '?'), 0, 1);
$badgeText = trim((string) ($card['badge_text'] ?? ''));

$isDetail = $cardType === 'detail';
$href = $isDetail ? '/card/' . (int) $card['id'] . '.html' : ($link !== '' ? $link : '#');
$external = !$isDetail && $link !== '';

// 无图时的柔和底色循环，保持整体色调克制
$fallbacks = [
    'linear-gradient(145deg, #6d7365 0%, #343a31 100%)',
    'linear-gradient(145deg, #8c7161 0%, #46382f 100%)',
    'linear-gradient(145deg, #61707d 0%, #343e47 100%)',
    'linear-gradient(145deg, #7c6677 0%, #3f3440 100%)',
    'linear-gradient(145deg, #74734f 0%, #3c3b2b 100%)',
    'linear-gradient(145deg, #52706d 0%, #2d3f3d 100%)',
];
$fallbackBg = $fallbacks[$index % count($fallbacks)];
?>
<a class="link-card reveal-item<?= $imageSrc === '' ? ' no-image' : '' ?>"
   href="<?= e($href) ?>"
   <?= $external ? 'target="_blank" rel="noopener nofollow"' : '' ?>
   data-card-id="<?= (int) $card['id'] ?>"
   data-card-type="<?= e($cardType) ?>"
   data-card-link="<?= e($link) ?>"
   data-cat="<?= $categoryId ?>"
   style="--fallback-bg: <?= e($fallbackBg) ?>; --item-index: <?= $index ?>">
    <?php if ($imageSrc !== ''): ?>
    <img class="link-card-image" src="<?= e($imageSrc) ?>" alt="<?= e($card['title']) ?>" loading="lazy">
    <?php endif; ?>
    <span class="link-card-veil" aria-hidden="true"></span>
    <span class="link-card-top">
        <span class="link-badge" aria-hidden="true">
            <span class="link-badge-fallback"><?= e($initial) ?></span>
        </span>
        <span class="link-arrow" aria-hidden="true">
            <svg class="icon"><use href="#i-arrow-up-right"></use></svg>
        </span>
    </span>
    <span class="link-card-caption">
        <?php if ($badgeText !== ''): ?>
        <span class="link-card-badge"><?= e($badgeText) ?></span>
        <?php endif; ?>
        <span class="link-name"><?= e($card['title']) ?></span>
        <span class="link-description"><?= e($description) ?></span>
    </span>
</a>