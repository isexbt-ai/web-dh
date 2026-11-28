<?php
/**
 * 关于页：站点介绍 / 近况 / 格言 / 站点说明。
 * 数据：siteTitle/siteSubtitle/siteDescription/categories/cardCount/articleCount/messageCount
 */
$siteTitle = $siteTitle ?? (string) config('seo.site_title');
$siteSubtitle = $siteSubtitle ?? '';
$siteDescription = $siteDescription ?? '';
$categories = $categories ?? [];
$cardCount = (int) ($cardCount ?? 0);
$articleCount = (int) ($articleCount ?? 0);
$messageCount = (int) ($messageCount ?? 0);
$brandChar = mb_substr($siteTitle, 0, 1);
$guestbookEnabled = $guestbookEnabled ?? true;
$aboutBio = (string) ($aboutBio ?? $siteDescription);
$aboutStatus = (string) ($aboutStatus ?? $siteSubtitle);
$aboutLocation = (string) ($aboutLocation ?? '网络的一角');
$aboutQuoteEn = (string) ($aboutQuoteEn ?? "Stay curious.\nMove slowly.");
$aboutQuoteCn = (string) ($aboutQuoteCn ?? '保持好奇，慢慢走。');
$aboutSign = (string) ($aboutSign ?? 'Made with quiet mornings.');
$privacyNote = (string) ($privacyNote ?? '');
?>
<section class="about-page" aria-labelledby="aboutTitle">
    <header class="section-head page-head reveal">
        <div>
            <p class="kicker"><span class="kicker-line"></span>ABOUT / 05</p>
            <h1 id="aboutTitle">关于<span class="heading-dot">.</span></h1>
        </div>
        <p class="section-note">一片自留地，和一些喜欢的事。</p>
    </header>

    <section class="about-hero reveal" aria-labelledby="aboutGreeting">
        <div class="about-watermark" aria-hidden="true"><?= e($brandChar) ?></div>
        <div class="about-orbit orbit-one" aria-hidden="true"></div>
        <div class="about-orbit orbit-two" aria-hidden="true"></div>

        <div class="about-copy">
            <p class="small-label">HELLO, FRIEND</p>
            <h2 id="aboutGreeting">你好，<br>这里是<span><?= e($siteTitle) ?></span>。</h2>
            <p class="about-bio"><?= e($aboutBio) ?></p>
            <div class="about-actions">
                <?php if ($guestbookEnabled): ?>
                <a class="primary-button" href="/guestbook">
                    <span>留下留言</span>
                    <svg class="icon" aria-hidden="true"><use href="#i-message"></use></svg>
                </a>
                <?php else: ?>
                <a class="primary-button" href="/articles">
                    <span>看看文章</span>
                    <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg>
                </a>
                <?php endif; ?>
                <a class="secondary-button" href="/">
                    回到我的收藏
                    <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg>
                </a>
            </div>
        </div>

        <aside class="about-facts" aria-label="站点近况">
            <div class="fact">
                <span>NOW</span>
                <strong><?= e($aboutStatus) ?></strong>
            </div>
            <div class="fact">
                <span>LOCAL TIME</span>
                <strong id="aboutLocalTime">--:--</strong>
            </div>
            <div class="fact">
                <span>PLACE</span>
                <strong><?= e($aboutLocation) ?></strong>
            </div>
        </aside>
    </section>

    <div class="about-grid">
        <section class="quote-card reveal" aria-label="生活格言">
            <span class="quote-glyph" aria-hidden="true">“</span>
            <p class="quote-en"><?= nl2br(e($aboutQuoteEn)) ?></p>
            <p class="quote-cn"><?= e($aboutQuoteCn) ?></p>
            <?php if ($categories !== []): ?>
            <div class="about-tags">
                <?php foreach ($categories as $category): ?>
                <span class="about-tag"><?= e($category['name']) ?></span>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </section>

        <section class="site-note reveal" aria-labelledby="siteNoteTitle">
            <p class="small-label">THIS LITTLE SITE</p>
            <h2 id="siteNoteTitle">关于这个站点</h2>
            <ul class="site-facts">
                <li><span class="check-dot"><svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg></span>收藏了 <?= $cardCount ?> 个被精选的入口</li>
                <li><span class="check-dot"><svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg></span><?= $articleCount ?> 篇文章，慢慢写、慢慢读</li>
                <li><span class="check-dot"><svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg></span><?= $messageCount ?> 条留言，审核后停在这里</li>
                <li><span class="check-dot"><svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg></span>入口、文章和展示内容都可以在后台更新</li>
            </ul>
            <p class="site-sign"><?= e($aboutSign) ?></p>
            <?php if ($privacyNote !== ''): ?>
            <p class="site-privacy"><?= e($privacyNote) ?></p>
            <?php endif; ?>
        </section>
    </div>
</section>