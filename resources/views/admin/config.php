<?php
/**
 * 站点配置（数据：values 数组，key => 当前值；canEdit 是否为 superadmin）
 */
$values = $values ?? [];
$canEdit = $canEdit ?? true;
?>
<div class="page-header">
    <div><h1>站点配置</h1><p>站点名称、首页/关于页文案、留言板与背景</p></div>
</div>

<div class="table-section" style="max-width: 760px;">
    <?php if (!$canEdit): ?>
    <p class="permission-note">
        当前账号是 <strong>admin</strong> 角色，站点配置需要 <strong>superadmin</strong> 才能保存。<br>
        在服务器项目根目录执行一次：<code>php tools/promote_admin.php 你的用户名</code>，重新登录后即可编辑。
    </p>
    <?php endif; ?>
    <form id="configForm" data-action="config" class="form-stack">
        <div class="section-title">基础信息</div>
        <div class="form-group"><label>站点名称</label><input name="site_title" value="<?= e($values['site_title'] ?? '') ?>" maxlength="50"></div>
        <div class="form-group"><label>副标题</label><input name="site_subtitle" value="<?= e($values['site_subtitle'] ?? '') ?>" maxlength="100"></div>
        <div class="form-group"><label>站点描述</label><textarea name="site_description" rows="2" maxlength="300"><?= e($values['site_description'] ?? '') ?></textarea></div>
        <div class="form-group"><label>关键词</label><input name="site_keywords" value="<?= e($values['site_keywords'] ?? '') ?>" maxlength="200"><p class="form-hint">输出到页面 meta keywords，逗号分隔。</p></div>
        <div class="form-group"><label>品牌小字</label><input name="site_tagline" value="<?= e($values['site_tagline'] ?? '') ?>" maxlength="40"><p class="form-hint">桌面端站名下方的一行英文，例如 PERSONAL ATLAS。</p></div>
        <div class="form-group"><label>页脚格言</label><input name="site_motto" value="<?= e($values['site_motto'] ?? '') ?>" maxlength="80"></div>

        <div class="section-title">页面背景</div>
        <p class="form-hint">整页背景图（铺满全屏）。建议使用 1920px 以内的图片，遮罩浓度越大文字越清晰。</p>
        <div class="form-group">
            <label for="siteBgImage">背景图片</label>
            <div class="image-upload-row">
                <input name="site_bg_image" id="siteBgImage" placeholder="/uploads/background/xxx.jpg 或 http(s)://...">
                <label class="btn btn-sm btn-secondary" for="siteBgImageFile">上传</label>
                <input type="file" id="siteBgImageFile" accept="image/*" hidden>
                <button type="button" class="btn btn-sm btn-secondary" id="siteBgImageClear">清除</button>
            </div>
            <div class="image-preview" id="siteBgImagePreview"></div>
        </div>
        <div class="form-group"><label for="siteBgOverlay">背景遮罩浓度（0-100）</label>
            <input type="number" id="siteBgOverlay" name="site_bg_overlay" min="0" max="100" value="<?= e($values['site_bg_overlay'] ?? '35') ?>">
        </div>

        <div class="section-title">首页文案</div>
        <div class="form-group"><label>画廊标题</label><input name="home_gallery_title" value="<?= e($values['home_gallery_title'] ?? '') ?>" maxlength="60"></div>
        <div class="form-group"><label>首页画廊数量</label><input type="number" name="home_gallery_count" min="0" max="3" value="<?= e($values['home_gallery_count'] ?? '3') ?>"><p class="form-hint">取「效果展示」中带本地图的前 N 条（最多 3）；0 表示隐藏整个画廊。</p></div>
        <div class="form-group"><label>入口区标题</label><input name="home_links_title" value="<?= e($values['home_links_title'] ?? '') ?>" maxlength="40"></div>

        <div class="section-title">关于页</div>
        <div class="form-group"><label>个人简介</label><textarea name="about_bio" rows="3" maxlength="300"><?= e($values['about_bio'] ?? '') ?></textarea><p class="form-hint">留空则使用站点描述。</p></div>
        <div class="form-group"><label>近况</label><input name="about_status" value="<?= e($values['about_status'] ?? '') ?>" maxlength="100"><p class="form-hint">留空则使用副标题。</p></div>
        <div class="form-group"><label>所在地</label><input name="about_location" value="<?= e($values['about_location'] ?? '') ?>" maxlength="50"></div>
        <div class="form-group"><label>格言（英文）</label><textarea name="about_quote_en" rows="2" maxlength="80"><?= e($values['about_quote_en'] ?? '') ?></textarea><p class="form-hint">支持换行，会按两行展示。</p></div>
        <div class="form-group"><label>格言（中文）</label><input name="about_quote_cn" value="<?= e($values['about_quote_cn'] ?? '') ?>" maxlength="80"></div>
        <div class="form-group"><label>关于页署名</label><input name="about_sign" value="<?= e($values['about_sign'] ?? '') ?>" maxlength="100"></div>
        <div class="form-group"><label>隐私说明</label><textarea name="site_privacy_note" rows="2" maxlength="300"><?= e($values['site_privacy_note'] ?? '') ?></textarea><p class="form-hint">显示在关于页底部，说明访问日志与留言 IP 的用途。</p></div>

        <div class="section-title">留言板</div>
        <div class="form-group">
            <label class="toggle-switch">
                <input type="checkbox" name="guestbook_enabled" <?= ($values['guestbook_enabled'] ?? '1') === '1' ? 'checked' : '' ?>>
                <span class="toggle-slider"></span>
                <span class="toggle-text">开启留言板</span>
            </label>
        </div>
        <div class="form-group"><label>留言板标题</label><input name="guestbook_title" value="<?= e($values['guestbook_title'] ?? '') ?>" maxlength="50"></div>
        <div class="form-group"><label>留言板副标题</label><input name="guestbook_subtitle" value="<?= e($values['guestbook_subtitle'] ?? '') ?>" maxlength="100"></div>
        <div class="form-group"><label>留言提示语</label><textarea name="guestbook_notice" rows="2" maxlength="300"><?= e($values['guestbook_notice'] ?? '') ?></textarea></div>

        <button type="submit" class="btn btn-primary"<?= $canEdit ? '' : ' disabled' ?>>保存配置</button>
    </form>
</div>