<?php
/**
 * 文章详情页：杂志式阅读排版。
 * 数据：article
 */
$article = $article ?? [];
$cover = !empty($article['cover_image']) ? image_url((string) $article['cover_image']) : '';
$keywords = array_values(array_filter(array_map('trim', explode(',', (string) ($article['keywords'] ?? ''))), static fn ($k) => $k !== ''));
$category = trim((string) ($article['category'] ?? '')) !== '' ? trim((string) $article['category']) : ($keywords[0] ?? '随笔');
$plainText = trim(strip_tags((string) ($article['content'] ?? '')));
$readMinutes = max(1, (int) ceil(mb_strlen($plainText) / 400));
$createdAt = strtotime((string) ($article['created_at'] ?? 'now')) ?: time();
$updatedAt = strtotime((string) ($article['updated_at'] ?? '')) ?: 0;

$bodyHtml = (string) ($article['content'] ?? '');
if ($bodyHtml !== '') {
    // 正文图懒加载 + 拒绝伪协议图片地址，其余 HTML 保持原样
    $bodyHtml = preg_replace_callback('/<img\s+([^>]*?)>/i', static function (array $m): string {
        $attrs = $m[1];
        if (!preg_match('/src="([^"]*)"/i', $attrs, $sm)) {
            return $m[0];
        }
        $src = html_entity_decode($sm[1], ENT_QUOTES, 'UTF-8');
        if (preg_match('/^\s*(javascript|data|vbscript|about|chrome):/i', $src)) {
            return '';
        }
        if (preg_match('/\bloading\s*=/i', $attrs)) {
            return $m[0];
        }
        return '<img ' . rtrim($attrs) . ' loading="lazy">';
    }, $bodyHtml) ?? $bodyHtml;
}
?>
<div class="article-page">
    <nav class="page-crumbs reveal" aria-label="面包屑">
        <a href="/">首页</a><span>/</span>
        <a href="/articles">文章</a><span>/</span>
        <span aria-current="page"><?= e($article['title']) ?></span>
    </nav>

    <article class="reader-panel article-page-panel reveal">
        <div class="reader-content article-page-content">
            <p class="reader-kicker">NOTES · <?= e($category) ?> · <?= $readMinutes ?> 分钟阅读</p>
            <h1 class="reader-title"><?= e($article['title']) ?></h1>
            <?php if (!empty($article['summary'])): ?>
            <p class="reader-deck"><?= e($article['summary']) ?></p>
            <?php endif; ?>

            <div class="reader-meta">
                <span><?= e(date('Y 年 m 月 d 日', $createdAt)) ?></span>
                <?php if ($updatedAt > 0 && date('Y-m-d', $updatedAt) !== date('Y-m-d', $createdAt)): ?>
                <span class="meta-dot"></span>
                <span>更新于 <?= e(date('Y-m-d', $updatedAt)) ?></span>
                <?php endif; ?>
                <span class="meta-dot"></span>
                <span><?= $readMinutes ?> 分钟阅读</span>
            </div>

            <?php if ($cover !== ''): ?>
            <div class="reader-cover">
                <img src="<?= e($cover) ?>" alt="<?= e($article['title']) ?>" fetchpriority="high">
            </div>
            <?php endif; ?>

            <div class="reader-body">
                <?= $bodyHtml ?>
            </div>

            <?php if ($keywords !== []): ?>
            <div class="article-keywords">
                <span class="article-keywords-label">关键词</span>
                <div class="keyword-tags">
                    <?php foreach ($keywords as $keyword): ?>
                    <span class="keyword-tag"><?= e($keyword) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <p class="reader-sign">— <?= e((string) config('seo.site_title')) ?> · stay curious</p>

            <div class="page-actions">
                <a class="secondary-button" href="/articles">
                    <svg class="icon" aria-hidden="true"><use href="#i-arrow-left"></use></svg>
                    返回文章列表
                </a>
                <a class="secondary-button" href="/">回到首页</a>
            </div>
        </div>
    </article>
</div>
