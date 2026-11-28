<?php
/**
 * 前台主布局：悬浮玻璃顶栏 + 全站搜索 + 内容容器 + 页脚。
 * 数据：title/description/canonical/og(jsonld/content/siteTitle/siteSubtitle/
 *       bgImage/bgOverlay
 */
$siteTitle = $siteTitle ?? (string) config('seo.site_title');
$siteSubtitle = $siteSubtitle ?? '';
$pageTitle = $title ?? $siteTitle;
$pageDesc = $description ?? (string) config('seo.site_description');
$canonical = $canonical ?? '';
$og = $og ?? [];
$jsonld = $jsonld ?? [];
$bgImage = $bgImage ?? '';
$bgOverlay = $bgOverlay ?? '35';
$guestbookEnabled = $guestbookEnabled ?? true;
$siteTagline = $siteTagline ?? 'PERSONAL ATLAS';
$siteMotto = $siteMotto ?? 'Stay curious. Move slowly.';
$siteKeywords = $siteKeywords ?? '';
$preloadImage = $preloadImage ?? '';
$preloadBg = $bgImage !== '' ? image_url((string) $bgImage) : '';
$themeColor = '#f1eee8';

$currentPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
$navItems = [
    ['key' => 'home', 'href' => '/', 'label' => '展示', 'icon' => 'grid'],
    ['key' => 'showcase', 'href' => '/showcase', 'label' => '相册', 'icon' => 'image'],
    ['key' => 'articles', 'href' => '/articles', 'label' => '文章', 'icon' => 'file'],
    ['key' => 'guestbook', 'href' => '/guestbook', 'label' => '留言', 'icon' => 'message'],
    ['key' => 'about', 'href' => '/about', 'label' => '关于', 'icon' => 'user'],
];
if (!$guestbookEnabled) {
    $navItems = array_values(array_filter($navItems, static fn (array $item): bool => $item['key'] !== 'guestbook'));
}
if ($currentPath === '/') {
    $currentNav = 'home';
} elseif (str_starts_with($currentPath, '/showcase')) {
    $currentNav = 'showcase';
} elseif (str_starts_with($currentPath, '/article')) {
    $currentNav = 'articles';
} elseif (str_starts_with($currentPath, '/guestbook')) {
    $currentNav = 'guestbook';
} elseif (str_starts_with($currentPath, '/about')) {
    $currentNav = 'about';
} else {
    $currentNav = 'home';
}
$brandChar = mb_substr($siteTitle, 0, 1);

$bgCss = bg_image_css((string) $bgImage);
$bodyClasses = [];
$bodyStyle = '';
if ($bgCss !== '') {
    $bodyClasses[] = 'has-site-bg';
    $bodyStyle = '--site-bg-image:' . $bgCss . ';--site-bg-overlay:' . (max(0, min(100, (int) $bgOverlay)) / 100);
}
?>
<!DOCTYPE html>
<html lang="zh-CN" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDesc) ?>">
    <?php if ($siteKeywords !== ''): ?>
    <meta name="keywords" content="<?= e($siteKeywords) ?>">
    <?php endif; ?>
    <meta name="theme-color" id="metaThemeColor" content="<?= e($themeColor) ?>">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <?php if ($canonical !== ''): ?>
    <link rel="canonical" href="<?= e($canonical) ?>">
    <?php endif; ?>
    <?php if ($preloadImage !== ''): ?>
    <link rel="preload" as="image" href="<?= e($preloadImage) ?>">
    <?php endif; ?>
    <?php if ($preloadBg !== ''): ?>
    <link rel="preload" as="image" href="<?= e($preloadBg) ?>">
    <?php endif; ?>
    <link rel="preload" href="/assets/fonts/instrument-serif.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e(asset('style.css')) ?>">
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" href="/favicon.ico">
    <?php foreach ($og as $key => $value): ?>
    <meta property="<?= e($key) ?>" content="<?= e($value) ?>">
    <?php endforeach; ?>
    <?php foreach ($jsonld as $block): ?>
    <script type="application/ld+json"><?= json_encode($block, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
    <?php endforeach; ?>
    <script>
    (function () {
        document.documentElement.classList.add('js');
        try {
            var saved = localStorage.getItem('dh-theme');
            var dark = saved ? saved === 'dark' : matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.dataset.theme = dark ? 'dark' : 'light';
        } catch (error) {
            document.documentElement.dataset.theme = 'light';
        }
        // 主脚本若加载/初始化失败，兜底显示依赖 .js 的内容
        window.__revealFallback = setTimeout(function () {
            document.documentElement.classList.add('reveal-fallback');
        }, 2500);
    })();
    </script>
</head>
<body<?= $bodyClasses !== [] ? ' class="' . e(implode(' ', $bodyClasses)) . '"' : '' ?><?= $bodyStyle !== '' ? ' style="' . e($bodyStyle) . '"' : '' ?>>
    <a class="skip-link" href="#main">跳到主要内容</a>

    <div class="ambient" aria-hidden="true">
        <div class="orb orb-peach"></div>
        <div class="orb orb-sky"></div>
        <div class="orb orb-sage"></div>
        <div class="ambient-grain"></div>
    </div>
    <?php if ($bgCss !== ''): ?>
    <div class="site-bg" aria-hidden="true"></div>
    <?php endif; ?>

    <div class="page-shell">
        <header class="topbar" id="topbar">
            <a class="brand" href="/" aria-label="<?= e($siteTitle) ?> 首页">
                <span class="brand-mark" aria-hidden="true"><?= e($brandChar) ?></span>
                <span class="brand-type">
                    <strong><?= e($siteTitle) ?></strong>
                    <small><?= e($siteTagline) ?></small>
                </span>
            </a>

            <nav class="nav" aria-label="主导航" style="--nav-count: <?= count($navItems) ?>">
                <?php foreach ($navItems as $item): ?>
                <a class="nav-item<?= $currentNav === $item['key'] ? ' is-active' : '' ?>" href="<?= e($item['href']) ?>"<?= $currentNav === $item['key'] ? ' aria-current="page"' : '' ?>>
                    <svg class="icon" aria-hidden="true"><use href="#i-<?= e($item['icon']) ?>"></use></svg>
                    <span><?= e($item['label']) ?></span>
                </a>
                <?php endforeach; ?>
            </nav>

            <div class="top-actions">
                <div class="local-time" title="当前本地时间">
                    <span class="live-dot" aria-hidden="true"></span>
                    <span id="clock">--:--</span>
                </div>
                <button class="icon-button theme-toggle" id="themeToggle" type="button" aria-label="切换深浅色" title="切换外观">
                    <svg class="icon sun-icon" aria-hidden="true"><use href="#i-sun"></use></svg>
                    <svg class="icon moon-icon" aria-hidden="true"><use href="#i-moon"></use></svg>
                </button>
            </div>
        </header>

        <main id="main">
            <section class="search-area" aria-label="全站搜索">
                <div class="search-shell" id="searchShell">
                    <form class="search-field" id="searchForm" role="search">
                        <svg class="icon search-icon" aria-hidden="true"><use href="#i-search"></use></svg>
                        <input id="searchInput" type="search" placeholder="搜索收藏与文章，按 Enter 探索网络"
                            aria-label="搜索收藏与文章" role="combobox" aria-autocomplete="list"
                            aria-expanded="false" aria-controls="searchResults" autocomplete="off" spellcheck="false">
                        <span class="search-shortcut"><kbd id="searchKbd">Ctrl K</kbd></span>
                        <button class="search-clear" id="searchClear" type="button" aria-label="清空搜索" hidden>
                            <svg class="icon" aria-hidden="true"><use href="#i-x"></use></svg>
                        </button>
                    </form>

                    <div class="search-panel" id="searchPanel" hidden>
                        <div class="search-results" id="searchResults" role="listbox" aria-label="搜索结果"></div>
                        <footer class="search-panel-footer">
                            <span class="search-hints"><kbd>↑</kbd><kbd>↓</kbd> 选择 <span class="hint-sep">·</span> <kbd>↵</kbd> 打开 <span class="hint-sep">·</span> <kbd>Esc</kbd> 关闭</span>
                            <button class="web-search" id="webSearch" type="button">
                                <span>在 <span id="searchEngineName">Bing</span> 搜索</span>
                                <svg class="icon" aria-hidden="true"><use href="#i-arrow-up-right"></use></svg>
                            </button>
                        </footer>
                    </div>
                </div>
            </section>

            <div class="views"><?= $content ?? '' ?></div>
        </main>

        <footer class="site-footer">
            <span>© <span id="footerYear"><?= date('Y') ?></span> <?= e($siteTitle) ?></span>
            <span class="footer-motto"><?= e($siteMotto) ?></span>
            <span><a href="/about">ALL LINKS, ONE PAGE</a></span>
        </footer>
    </div>

    <div class="toast" id="toast" role="status" aria-live="polite">
        <span class="toast-icon"><svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg></span>
        <span id="toastText">已完成</span>
    </div>

    <button class="back-to-top" id="backToTop" type="button" title="返回顶部" aria-label="返回顶部">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 15l-6-6-6 6"/></svg>
    </button>

    <noscript>
        <div class="noscript-note">这个页面需要启用 JavaScript 才能使用搜索与交互。</div>
    </noscript>

    <svg class="svg-sprite" aria-hidden="true" focusable="false">
        <symbol id="i-grid" viewBox="0 0 24 24">
            <rect x="3.5" y="3.5" width="7" height="7" rx="2"></rect>
            <rect x="13.5" y="3.5" width="7" height="7" rx="2"></rect>
            <rect x="3.5" y="13.5" width="7" height="7" rx="2"></rect>
            <rect x="13.5" y="13.5" width="7" height="7" rx="2"></rect>
        </symbol>
        <symbol id="i-image" viewBox="0 0 24 24">
            <rect x="3.2" y="4.2" width="17.6" height="15.6" rx="2.6"></rect>
            <circle cx="8.6" cy="9.4" r="1.5"></circle>
            <path d="m4.5 17 4.7-4.7a1.6 1.6 0 0 1 2.3 0l3.2 3.2 1.9-1.9a1.6 1.6 0 0 1 2.3 0l2.1 2.1"></path>
        </symbol>
        <symbol id="i-message" viewBox="0 0 24 24">
            <path d="M21 11.5a8.4 8.4 0 0 1-8.4 8.4 8.6 8.6 0 0 1-3.8-.9L3 21l1.9-5.6a8.4 8.4 0 0 1-.9-3.8A8.4 8.4 0 0 1 12.4 3h.5A8.4 8.4 0 0 1 21 11v.5z"></path>
        </symbol>
        <symbol id="i-file" viewBox="0 0 24 24">
            <path d="M14 2.8H6.8A1.8 1.8 0 0 0 5 4.6v14.8a1.8 1.8 0 0 0 1.8 1.8h10.4a1.8 1.8 0 0 0 1.8-1.8V8.6z"></path>
            <path d="M14 3v5.6h5.6M8.4 13h7.2M8.4 17h5"></path>
        </symbol>
        <symbol id="i-user" viewBox="0 0 24 24">
            <circle cx="12" cy="8" r="4"></circle>
            <path d="M4.5 21a7.5 7.5 0 0 1 15 0"></path>
        </symbol>
        <symbol id="i-search" viewBox="0 0 24 24">
            <circle cx="10.8" cy="10.8" r="6.8"></circle>
            <path d="m16 16 4.4 4.4"></path>
        </symbol>
        <symbol id="i-sun" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="4.1"></circle>
            <path d="M12 2.5v2M12 19.5v2M4.5 4.5 6 6M18 18l1.5 1.5M2.5 12h2M19.5 12h2M4.5 19.5 6 18M18 6l1.5-1.5"></path>
        </symbol>
        <symbol id="i-moon" viewBox="0 0 24 24">
            <path d="M20.5 14.2A8.7 8.7 0 0 1 9.8 3.5 8.7 8.7 0 1 0 20.5 14.2z"></path>
        </symbol>
        <symbol id="i-arrow-up-right" viewBox="0 0 24 24">
            <path d="M7 17 17 7M7 7h10v10"></path>
        </symbol>
        <symbol id="i-arrow-right" viewBox="0 0 24 24">
            <path d="M4.5 12h15M13.5 6l6 6-6 6"></path>
        </symbol>
        <symbol id="i-arrow-left" viewBox="0 0 24 24">
            <path d="M19.5 12h-15M10.5 6l-6 6 6 6"></path>
        </symbol>
        <symbol id="i-x" viewBox="0 0 24 24">
            <path d="M6 6l12 12M18 6 6 18"></path>
        </symbol>
        <symbol id="i-check" viewBox="0 0 24 24">
            <path d="m5 12.5 4.4 4.4L19 7.3"></path>
        </symbol>
        <symbol id="i-mail" viewBox="0 0 24 24">
            <rect x="2.8" y="4.8" width="18.4" height="14.4" rx="2.4"></rect>
            <path d="m3.5 6.3 8.5 6.8 8.5-6.8"></path>
        </symbol>
        <symbol id="i-lock" viewBox="0 0 24 24">
            <rect x="4.5" y="10" width="15" height="10.5" rx="2.5"></rect>
            <path d="M8 10V7.5a4 4 0 0 1 8 0V10"></path>
        </symbol>
        <symbol id="i-clock" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="8.5"></circle>
            <path d="M12 7.5V12l3.2 1.8"></path>
        </symbol>
        <symbol id="i-play" viewBox="0 0 24 24">
            <path d="M8 5v14l11-7z"></path>
        </symbol>
    </svg>

    <script src="<?= e(asset('main.js')) ?>" defer></script>
    <script>
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/sw.js').catch(function () {});
    }
    </script>
</body>
</html>