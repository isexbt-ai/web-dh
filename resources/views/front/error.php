<?php
/**
 * 错误页模板（独立完整页，不依赖前台布局）。
 * 数据：status/message/title
 */
$status = (int) ($status ?? 404);
$message = $message ?? '页面不存在';
$pageTitle = $title ?? '页面未找到';
$siteTitle = (string) config('seo.site_title');
?>
<!DOCTYPE html>
<html lang="zh-CN" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - <?= e($siteTitle) ?></title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="stylesheet" href="<?= e(asset('style.css')) ?>">
    <script>
    (function () {
        try {
            var saved = localStorage.getItem('dh-theme');
            var dark = saved ? saved === 'dark' : matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.dataset.theme = dark ? 'dark' : 'light';
        } catch (error) {}
    })();
    </script>
</head>
<body>
    <div class="ambient" aria-hidden="true">
        <div class="orb orb-peach"></div>
        <div class="orb orb-sky"></div>
        <div class="orb orb-sage"></div>
        <div class="ambient-grain"></div>
    </div>

    <main class="error-shell">
        <div class="error-card">
            <p class="error-code"><?= $status ?></p>
            <h1><?= e($message) ?></h1>
            <p>抱歉，这个页面暂时不在它的位置上。</p>
            <div class="error-actions">
                <a class="primary-button" href="/">回到首页</a>
                <a class="secondary-button" href="/articles">看看文章</a>
            </div>
        </div>
        <p class="error-sign"><?= e($siteTitle) ?> · stay curious</p>
    </main>
</body>
</html>