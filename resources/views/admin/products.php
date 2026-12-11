<?php
/**
 * 商品管理（数据：items/categories）
 * 商品为商城条目，购买跳转由「购买链接」决定（站外成交，不落订单）。
 */
$items = $items ?? [];
$categories = $categories ?? [];

// 图片字段在库里是 JSON 数组，编辑时还原成每行一个地址
$imagesText = static function (string $raw): string {
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? implode("\n", array_map('strval', $decoded)) : '';
};
?>
<div class="page-header">
    <div><h1>商品管理</h1><p>商城在售条目，价格留空显示「咨询」</p></div>
    <button type="button" class="btn btn-primary" id="btnAdd">新增商品</button>
</div>

<div class="table-section">
    <table class="data-table" data-entity="product">
        <thead><tr><th>ID</th><th>封面</th><th>标题</th><th>分类</th><th>价格</th><th>排序</th><th>状态</th><th>操作</th></tr></thead>
        <tbody>
            <?php if ($items === []): ?>
            <tr><td colspan="8" class="empty-state">暂无商品</td></tr>
            <?php else: foreach ($items as $it): ?>
            <tr>
                <td><?= (int) $it['id'] ?></td>
                <td><?= $it['cover'] !== '' ? '<img src="' . e(image_url((string) $it['cover'])) . '" class="thumb-mini" alt="">' : '<span class="form-hint">无</span>' ?></td>
                <td class="col-ellipsis"><?= e($it['title']) ?></td>
                <td><?= e((string) ($it['category_name'] ?? '未分类')) ?></td>
                <td><?= e(price_label((string) $it['price'])) ?></td>
                <td><?= (int) $it['sort_order'] ?></td>
                <?= $__view->partial('partials/admin/status-cell', ['row' => $it]) ?>
                <td class="table-actions">
                    <?php if ((int) $it['is_active'] === 1): ?>
                    <a class="btn btn-sm btn-secondary" href="/shop/<?= (int) $it['id'] ?>.html" target="_blank" rel="noopener">查看</a>
                    <?php endif; ?>
                    <button type="button" class="btn btn-sm btn-edit"
                        data-id="<?= (int) $it['id'] ?>"
                        data-category_id="<?= (int) $it['category_id'] ?>"
                        data-title="<?= e($it['title']) ?>"
                        data-subtitle="<?= e($it['subtitle']) ?>"
                        data-cover="<?= e($it['cover']) ?>"
                        data-images="<?= e($imagesText((string) $it['images'])) ?>"
                        data-price="<?= e($it['price']) ?>"
                        data-orig_price="<?= e($it['orig_price']) ?>"
                        data-badge="<?= e($it['badge']) ?>"
                        data-tags="<?= e($it['tags']) ?>"
                        data-summary="<?= e($it['summary']) ?>"
                        data-content="<?= e($it['content']) ?>"
                        data-delivery_note="<?= e($it['delivery_note']) ?>"
                        data-buy_url="<?= e($it['buy_url']) ?>"
                        data-sort_order="<?= (int) $it['sort_order'] ?>"
                        data-is_active="<?= (int) $it['is_active'] ?>">编辑</button>
                    <button type="button" class="btn btn-sm btn-danger btn-delete" data-action="product" data-id="<?= (int) $it['id'] ?>">删除</button>
                </td>
            </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<div class="modal-overlay" id="editModal">
    <div class="modal-content modal-wide">
        <div class="modal-header"><h3 id="modalTitle">新增商品</h3><button type="button" class="modal-close">&times;</button></div>
        <form id="editForm" data-action="product">
            <div class="modal-body">
                <input type="hidden" name="id">
                <div class="form-row">
                    <div class="form-group"><label>标题</label><input name="title" maxlength="100" required></div>
                    <div class="form-group"><label>分类</label>
                        <select name="category_id">
                            <option value="0">未分类</option>
                            <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group"><label>副标题</label><input name="subtitle" maxlength="80" placeholder="一句卖点，显示在标题下方"></div>
                <div class="form-row">
                    <div class="form-group"><label>价格</label><input name="price" inputmode="decimal" placeholder="9.9（留空显示「咨询」）"></div>
                    <div class="form-group"><label>原价</label><input name="orig_price" inputmode="decimal" placeholder="划线价，留空不显示"></div>
                    <div class="form-group"><label>角标</label><input name="badge" maxlength="10" placeholder="热销 / 新品"></div>
                    <div class="form-group"><label>排序（小的在前）</label><input name="sort_order" type="number" value="0"></div>
                </div>
                <div class="form-group"><label>封面图</label>
                    <div class="image-upload">
                        <input name="cover" id="editProductCover" placeholder="/uploads/products/xxx.jpg 或 http(s)://...">
                        <label class="btn btn-sm btn-secondary">上传<input type="file" id="editProductCoverFile" accept="image/*" hidden></label>
                    </div>
                    <div class="image-preview" id="editProductCoverPreview"></div>
                </div>
                <div class="form-group"><label>更多图片</label>
                    <textarea name="images" rows="3" placeholder="每行一个图片地址，详情页会自动生成缩略图切换"></textarea>
                    <div class="image-upload">
                        <label class="btn btn-sm btn-secondary">批量上传<input type="file" id="editProductImagesFiles" accept="image/*" multiple hidden></label>
                        <span class="form-hint">每行一个地址（/uploads/... 或 https://...）。不填则只显示封面。</span>
                    </div>
                </div>
                <div class="form-group"><label>一句话卖点</label><input name="summary" maxlength="120" placeholder="显示在详情页「包含内容」上方，也用于搜索结果描述"></div>
                <div class="form-group"><label>标签</label><input name="tags" maxlength="100" placeholder="自动发货,持续更新（逗号分隔）"></div>
                <div class="form-group"><label>购买链接</label><input name="buy_url" placeholder="闲鱼 / 发卡平台的商品链接；留空则显示「咨询购买」"></div>
                <div class="form-group"><label>发货说明</label><input name="delivery_note" maxlength="200" placeholder="付款后自动发货，网盘链接 24 小时内有效"></div>
                <div class="form-group"><label>详情内容</label>
                    <textarea name="content" rows="6" data-rich-editor data-upload-type="products"
                        data-editor-height="320" data-placeholder="写清楚包含哪些文件、怎么使用…"></textarea>
                </div>
                <div class="form-group">
                    <label class="toggle-switch">
                        <input type="checkbox" name="is_active" checked>
                        <span class="toggle-slider"></span>
                        <span class="toggle-text">上架</span>
                    </label>
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary">保存</button></div>
        </form>
    </div>
</div>
<script src="/assets/js/admin-products.js" defer></script>
