<?php
/**
 * 站点配置（数据：values 数组，key => 当前值；canEdit 是否为 superadmin）
 */
$values = $values ?? [];
$canEdit = $canEdit ?? true;
$sectionOrder = $sectionOrder ?? ['shop', 'articles', 'showcase'];
$sectionLabels = $sectionLabels ?? ['shop' => '商城', 'articles' => '文章', 'showcase' => '相册'];
$sectionDesc = [
    'shop' => '取前 3 件在售商品，带封面、价格与「全部商品」入口',
    'articles' => '取点击最多的 3 篇文章，带缩略图',
    'showcase' => '取效果展示里的照片，数量由上方「首页画廊数量」控制',
];
?>
<div class="page-header">
    <div><h1>站点配置</h1><p>站点名称、首页文案、留言板与背景</p></div>
</div>

<div class="table-section panel-narrow panel-form">
    <?php if (!$canEdit): ?>
    <p class="permission-note">
        当前账号是 <strong>admin</strong> 角色，站点配置需要 <strong>superadmin</strong> 才能保存。<br>
        在服务器项目根目录执行一次：<code>php tools/promote_admin.php 你的用户名</code>，重新登录后即可编辑。
    </p>
    <?php endif; ?>
    <form id="configForm" data-action="config" class="form-stack">
        <div class="config-tabs" role="tablist">
            <button type="button" class="config-tab is-active" data-config-tab="basic">基础信息</button>
            <button type="button" class="config-tab" data-config-tab="background">页面背景</button>
            <button type="button" class="config-tab" data-config-tab="home">首页板块</button>
            <button type="button" class="config-tab" data-config-tab="shop">商城</button>
            <button type="button" class="config-tab" data-config-tab="guestbook">留言板</button>
        </div>

        <div class="config-pane is-active" data-config-pane="basic">
            <div class="form-group">
                <label>站点名称</label>
                <input name="site_title" value="<?= e($values['site_title'] ?? '') ?>" maxlength="50">
            </div>
            <div class="form-group">
                <label>副标题</label>
                <input name="site_subtitle" value="<?= e($values['site_subtitle'] ?? '') ?>" maxlength="100">
            </div>
            <div class="form-group">
                <label>站点描述</label>
                <textarea name="site_description" rows="2"
                    maxlength="300"><?= e($values['site_description'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label>关键词</label>
                <input name="site_keywords" value="<?= e($values['site_keywords'] ?? '') ?>" maxlength="200">
                <p class="form-hint">输出到页面 meta keywords，逗号分隔。</p>
            </div>
            <div class="form-group">
                <label>品牌小字</label>
                <input name="site_tagline" value="<?= e($values['site_tagline'] ?? '') ?>" maxlength="40">
                <p class="form-hint">桌面端站名下方的一行英文，例如 PERSONAL ATLAS。</p>
            </div>
            <div class="form-group">
                <label>页脚格言</label>
                <input name="site_motto" value="<?= e($values['site_motto'] ?? '') ?>" maxlength="80">
            </div>
        </div>

        <div class="config-pane" data-config-pane="background" hidden>
            <p class="form-hint">整页背景图（铺满全屏）。建议使用 1920px 以内的图片，遮罩浓度越大文字越清晰。</p>
            <div class="form-group">
                <label for="siteBgImage">背景图片</label>
                <div class="image-upload-row">
                    <input name="site_bg_image" id="siteBgImage"
                        placeholder="/uploads/background/xxx.jpg 或 http(s)://...">
                    <label class="btn btn-sm btn-secondary" for="siteBgImageFile">上传</label>
                    <input type="file" id="siteBgImageFile" accept="image/*" hidden>
                    <button type="button" class="btn btn-sm btn-secondary" id="siteBgImageClear">清除</button>
                </div>
                <div class="image-preview" id="siteBgImagePreview"></div>
            </div>
            <div class="form-group">
                <label for="siteBgOverlay">背景遮罩浓度（0-100）</label>
                <input type="number" id="siteBgOverlay" name="site_bg_overlay"
                    min="0" max="100" value="<?= e($values['site_bg_overlay'] ?? '35') ?>">
            </div>
        </div>

        <div class="config-pane" data-config-pane="home" hidden>
            <p class="form-hint">
                首页前四段固定不变：搜索 → 展示区域 → 常用入口，下面这三个板块排在「常用入口」之后，
                可以关掉，也可以用 ↑ ↓ 调换先后。序号会自动重排。
            </p>
            <ul class="section-order" id="homeSectionOrder">
                <?php foreach ($sectionOrder as $i => $key): ?>
                <li class="section-order-item" data-section="<?= e($key) ?>">
                    <span class="section-order-no"><?= str_pad((string) ($i + 2), 2, '0', STR_PAD_LEFT) ?></span>
                    <span class="section-order-copy">
                        <strong><?= e($sectionLabels[$key] ?? $key) ?></strong>
                        <small><?= e($sectionDesc[$key] ?? '') ?></small>
                    </span>
                    <span class="section-order-tools">
                        <button type="button" class="btn btn-sm btn-secondary" data-move="up"
                            aria-label="上移<?= e($sectionLabels[$key] ?? $key) ?>">↑</button>
                        <button type="button" class="btn btn-sm btn-secondary" data-move="down"
                            aria-label="下移<?= e($sectionLabels[$key] ?? $key) ?>">↓</button>
                        <label class="toggle-switch">
                            <input type="checkbox" name="home_<?= e($key) ?>_enabled"
                                <?= ($values['home_' . $key . '_enabled'] ?? '1') === '1' ? 'checked' : '' ?>>
                            <span class="toggle-slider"></span>
                        </label>
                    </span>
                </li>
                <?php endforeach; ?>
            </ul>
            <input type="hidden" name="home_sections_order" id="homeSectionsOrder"
                value="<?= e(implode(',', $sectionOrder)) ?>">

            <div class="form-group">
                <label>商城板块标题</label>
                <input name="home_shop_title" value="<?= e($values['home_shop_title'] ?? '') ?>" maxlength="40">
            </div>
            <div class="form-group">
                <label>画廊标题</label>
                <input name="home_gallery_title" value="<?= e($values['home_gallery_title'] ?? '') ?>" maxlength="60">
            </div>
            <div class="form-group">
                <label>首页画廊数量</label>
                <input type="number" name="home_gallery_count" min="0" max="3"
                    value="<?= e($values['home_gallery_count'] ?? '3') ?>">
                <p class="form-hint">取「效果展示」中带本地图的前 N 条（最多 3）；0 表示隐藏整个画廊。</p>
            </div>
            <div class="form-group">
                <label>入口区标题</label>
                <input name="home_links_title" value="<?= e($values['home_links_title'] ?? '') ?>" maxlength="40">
            </div>
        </div>

        <div class="config-pane" data-config-pane="shop" hidden>
            <p class="form-hint">这里控制商城页顶部文案和底部「购买须知」，改成实体商品也能用。</p>
            <div class="form-group">
                <label>商城页标题</label>
                <input name="shop_title" value="<?= e($values['shop_title'] ?? '') ?>" maxlength="40">
                <p class="form-hint">显示在商城页大标题与网页标题里。</p>
            </div>
            <div class="form-group">
                <label>商城页简介</label>
                <textarea name="shop_intro" rows="2" maxlength="200"><?= e($values['shop_intro'] ?? '') ?></textarea>
                <p class="form-hint">标题下面那行说明，也会写进网页描述。</p>
            </div>
            <div class="form-group">
                <label>标题右侧保障标签</label>
                <input name="shop_promises" value="<?= e($values['shop_promises'] ?? '') ?>" maxlength="120">
                <p class="form-hint">逗号分隔，例如「现货速发,支持验货,七天退换」；留空则不显示这一排。</p>
            </div>
            <div class="form-group">
                <label class="toggle-switch">
                    <input type="checkbox" name="shop_faq_enabled"
                        <?= ($values['shop_faq_enabled'] ?? '1') === '1' ? 'checked' : '' ?>>
                    <span class="toggle-slider"></span>
                    <span class="toggle-text">显示「购买须知」板块</span>
                </label>
            </div>
            <div class="form-group">
                <label>购买须知标题</label>
                <input name="shop_faq_title" value="<?= e($values['shop_faq_title'] ?? '') ?>" maxlength="30">
            </div>
            <div class="form-group">
                <label>购买须知上方小字</label>
                <input name="shop_faq_kicker" value="<?= e($values['shop_faq_kicker'] ?? '') ?>" maxlength="40">
                <p class="form-hint">标题上方的那行英文小字，留空则不显示。</p>
            </div>
            <div class="form-group">
                <label>购买须知条目</label>
                <textarea name="shop_faq_items" rows="10" class="code-textarea"><?= e($values['shop_faq_items'] ?? '') ?></textarea>
                <p class="form-hint">
                    一行一条，格式是「问题 | 答案」。只写问题不写竖线也可以；删掉某一行就是删掉这条，整块清空等于不显示。
                </p>
            </div>
        </div>

        <div class="config-pane" data-config-pane="guestbook" hidden>
            <div class="form-group">
                <label class="toggle-switch">
                    <input type="checkbox" name="guestbook_enabled"
                        <?= ($values['guestbook_enabled'] ?? '1') === '1' ? 'checked' : '' ?>>
                    <span class="toggle-slider"></span>
                    <span class="toggle-text">开启留言板</span>
                </label>
            </div>
            <div class="form-group">
                <label>留言板标题</label>
                <input name="guestbook_title" value="<?= e($values['guestbook_title'] ?? '') ?>" maxlength="50">
            </div>
            <div class="form-group">
                <label>留言板副标题</label>
                <input name="guestbook_subtitle" value="<?= e($values['guestbook_subtitle'] ?? '') ?>" maxlength="100">
            </div>
            <div class="form-group">
                <label>留言提示语</label>
                <textarea name="guestbook_notice" rows="2"
                    maxlength="300"><?= e($values['guestbook_notice'] ?? '') ?></textarea>
            </div>
        </div>

        <div class="form-sticky-bar">
            <button type="submit" class="btn btn-primary"<?= $canEdit ? '' : ' disabled' ?>>保存配置</button>
        </div>
    </form>
</div>