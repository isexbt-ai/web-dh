<?php
/**
 * 留言板页：留言表单 + 已审核留言墙 + 分页。
 * 数据：messages/page/pages/guestbook(数组)
 */
$messages = $messages ?? [];
$page = (int) ($page ?? 1);
$pages = (int) ($pages ?? 1);
$gb = $guestbook ?? [];
$total = (int) ($total ?? ($page - 1) * 10 + count($messages));

$avatarBgs = [
    'linear-gradient(145deg, #b9c7a6, #748665)',
    'linear-gradient(145deg, #c9a58f, #8a6552)',
    'linear-gradient(145deg, #a8b6c6, #63788c)',
    'linear-gradient(145deg, #c4a6bf, #84657e)',
    'linear-gradient(145deg, #c8c19d, #83805b)',
];
?>
<section class="guestbook-page" aria-labelledby="guestbookTitle">
    <header class="section-head page-head reveal">
        <div>
            <p class="kicker"><span class="kicker-line"></span>GUESTBOOK / 04</p>
            <h1 id="guestbookTitle"><?= e($gb['title'] ?? '留言') ?><span class="heading-dot">.</span></h1>
        </div>
        <p class="section-note"><?= e($gb['subtitle'] ?? '你的话，会停在这页纸上。') ?></p>
    </header>

    <div class="guestbook-layout">
        <section class="compose-card reveal" aria-labelledby="composeTitle">
            <div class="compose-ornament" aria-hidden="true">“</div>
            <div class="compose-heading">
                <p class="small-label">LEAVE A NOTE</p>
                <h2 id="composeTitle">留下一句话，<br>像夹进书页的一片叶子。</h2>
                <p><?= e($gb['notice'] ?? '不需要署名，也不需要理由。') ?></p>
            </div>

            <form class="guest-form" id="guestbookForm" novalidate>
                <div class="form-field">
                    <label for="guestName">你的名字</label>
                    <input id="guestName" name="nickname" type="text" maxlength="20"
                        placeholder="怎么称呼你？（选填）" autocomplete="nickname">
                </div>
                <div class="form-field">
                    <div class="label-row">
                        <label for="guestMessage">想说的话</label>
                        <span class="character-count" id="messageCounter">0 / 500</span>
                    </div>
                    <textarea id="guestMessage" name="content" rows="5" maxlength="500"
                        placeholder="写下此刻的一点心情…" aria-describedby="guestError" required></textarea>
                    <p class="form-error" id="guestError" aria-live="polite" hidden>写点什么再留下吧。</p>
                </div>
                <button class="primary-button guest-submit" id="guestSubmit" type="submit">
                    <span>留下这句话</span>
                    <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg>
                </button>
                <p class="privacy-note">
                    <svg class="icon" aria-hidden="true"><use href="#i-lock"></use></svg>
                    留言会提交到本站，审核通过后展示；提交会记录 IP，仅用于防刷与审核
                </p>
            </form>
        </section>

        <section class="message-wall" aria-labelledby="messagesTitle">
            <header class="wall-head">
                <div>
                    <p class="small-label">RECENT NOTES</p>
                    <h2 id="messagesTitle">最近留言</h2>
                </div>
                <span class="count-pill"><?= str_pad((string) $total, 2, '0', STR_PAD_LEFT) ?></span>
            </header>

            <div class="message-list">
                <?php if ($messages === []): ?>
                <div class="message-wall-empty">还没有留言。写下第一句，让它停在这里。</div>
                <?php else: ?>
                    <?php foreach ($messages as $i => $message): ?>
                    <?php
                    $nickname = trim((string) ($message['nickname'] ?? ''));
                    $displayName = $nickname !== '' ? $nickname : '匿名旅人';
                    $initial = mb_substr($displayName, 0, 1);
                    $created = strtotime((string) ($message['created_at'] ?? 'now')) ?: time();
                    ?>
                    <article class="message-card"
                             style="--avatar-bg: <?= e($avatarBgs[$i % count($avatarBgs)]) ?>; animation-delay: <?= $i * 45 ?>ms">
                        <div class="message-head">
                            <span class="message-avatar" aria-hidden="true"><?= e($initial) ?></span>
                            <div class="message-author">
                                <strong><?= e($displayName) ?></strong>
                                <span class="message-time"><?= e(date('m 月 d 日 · H:i', $created)) ?></span>
                            </div>
                        </div>
                        <p class="message-text"><?= nl2br(e($message['content'])) ?></p>
                        <?php if (trim((string) ($message['reply'] ?? '')) !== ''): ?>
                        <div class="message-reply">
                            <span class="message-reply-label">站长的回复</span>
                            <p><?= nl2br(e($message['reply'])) ?></p>
                        </div>
                        <?php endif; ?>
                    </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?= $__view->partial('partials/pagination', ['page' => $page, 'pages' => $pages, 'base' => '/guestbook', 'label' => '留言']) ?>
        </section>
    </div>
</section>