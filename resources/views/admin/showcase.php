<?php
/**
 * 效果展示管理（数据：items/galleries）
 */
$items = $items ?? [];
$galleries = $galleries ?? [];
?>
<div class="page-header">
    <div><h1>效果展示</h1><p>展示墙图片/视频</p></div>
    <button type="button" class="btn btn-primary" id="btnAdd">新增展示</button>
</div>

<div class="table-section">
    <table class="data-table" data-entity="showcase">
        <thead><tr><th>ID</th><th>标题</th><th>类型</th><th>相册</th><th>排序</th><th>状态</th><th>操作</th></tr></thead>
        <tbody>
            <?php if ($items === []): ?>
            <tr><td colspan="7" class="empty-state">暂无展示</td></tr>
            <?php else: foreach ($items as $it): ?>
            <tr>
                <td><?= (int) $it['id'] ?></td>
                <td class="col-ellipsis"><?= e($it['title']) ?></td>
                <td><?= $it['media_type'] === 'video' ? '视频' : '图片' ?></td>
                <td><?= e($it['gallery_title'] ?? "相册#{$it['gallery_id']}") ?></td>
                <td><?= (int) $it['sort_order'] ?></td>
                <td><?= (int) $it['is_active'] === 1 ? '<span class="toggle-text on">启用</span>' : '<span class="toggle-text">停用</span>' ?></td>
                <td class="table-actions">
                    <button type="button" class="btn btn-sm btn-edit"
                        data-id="<?= (int) $it['id'] ?>"
                        data-title="<?= e($it['title']) ?>"
                        data-image="<?= e($it['image']) ?>"
                        data-media_type="<?= e($it['media_type']) ?>"
                        data-video_url="<?= e($it['video_url']) ?>"
                        data-poster_url="<?= e($it['poster_url'] !== '' ? $it['poster_url'] : $it['image']) ?>"
                        data-gallery_id="<?= (int) $it['gallery_id'] ?>"
                        data-sort_order="<?= (int) $it['sort_order'] ?>"
                        data-is_active="<?= (int) $it['is_active'] ?>">编辑</button>
                    <button type="button" class="btn btn-sm btn-danger btn-delete" data-action="showcase" data-id="<?= (int) $it['id'] ?>">删除</button>
                </td>
            </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<div class="modal-overlay" id="editModal">
    <div class="modal-content">
        <div class="modal-header"><h3 id="modalTitle">新增展示</h3><button type="button" class="modal-close">&times;</button></div>
        <form id="editForm" data-action="showcase">
            <div class="modal-body">
                <input type="hidden" name="id">
                <div class="form-group"><label>标题</label><input name="title" maxlength="100" required></div>
                <div class="form-row">
                    <div class="form-group"><label>类型</label>
                        <select name="media_type" id="showcaseMediaType">
                            <option value="image">图片</option>
                            <option value="video">视频</option>
                        </select>
                    </div>
                    <div class="form-group"><label>相册</label>
                        <select name="gallery_id">
                            <?php foreach ($galleries as $g): ?>
                            <option value="<?= (int) $g['id'] ?>"><?= e($g['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group" id="showcaseImageGroup"><label>图片</label>
                    <div class="image-upload">
                        <input name="image" id="editShowcaseImage" placeholder="/uploads/showcase/xxx.jpg 或 https://...">
                        <label class="btn btn-sm btn-secondary">上传<input type="file" id="editShowcaseImageFile" accept="image/*" hidden></label>
                    </div>
                    <div class="image-preview" id="showcaseImagePreview"></div>
                </div>
                <div class="form-group" id="showcaseVideoGroup" hidden><label>视频</label>
                    <div class="image-upload">
                        <input name="video_url" id="editShowcaseVideo" placeholder="/uploads/showcase/xxx.mp4 或 https://...">
                        <label class="btn btn-sm btn-secondary">上传<input type="file" id="editShowcaseVideoFile" accept="video/mp4,video/webm,video/ogg,video/quicktime" hidden></label>
                    </div>
                    <div class="image-preview" id="showcaseVideoPreview"></div>
                    <p class="form-hint">支持 MP4 / WebM / OGV / MOV，单个视频建议不超过 200MB。</p>
                </div>
                <div class="form-group" id="showcasePosterGroup" hidden><label>视频封面（可选）</label>
                    <div class="image-upload">
                        <input name="poster_url" id="editShowcasePoster" placeholder="/uploads/showcase/xxx.jpg 或 https://...">
                        <label class="btn btn-sm btn-secondary">上传<input type="file" id="editShowcasePosterFile" accept="image/*" hidden></label>
                    </div>
                    <div class="image-preview" id="showcasePosterPreview"></div>
                    <p class="form-hint">建议上传封面；不上传时前台列表只有视频占位，观感较差。</p>
                </div>
                <div class="form-group"><label>排序</label><input name="sort_order" type="number" value="0"></div>
                <div class="form-group">
                    <label class="toggle-switch">
                        <input type="checkbox" name="is_active" checked>
                        <span class="toggle-slider"></span>
                        <span class="toggle-text">启用</span>
                    </label>
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary">保存</button></div>
        </form>
    </div>
</div>

<div class="table-section mt-24">
    <h2 class="section-title">相册管理</h2>
    <table class="data-table" data-entity="gallery">
        <thead><tr><th>ID</th><th>名称</th><th>说明</th><th>排序</th><th>状态</th><th>操作</th></tr></thead>
        <tbody>
            <?php if ($galleries === []): ?>
            <tr><td colspan="6" class="empty-state">暂无相册</td></tr>
            <?php else: foreach ($galleries as $g): ?>
            <tr>
                <td><?= (int) $g['id'] ?></td>
                <td><?= e($g['title']) ?></td>
                <td class="col-ellipsis"><?= e($g['description']) ?></td>
                <td><?= (int) $g['sort_order'] ?></td>
                <td><?= (int) $g['is_active'] === 1 ? '<span class="toggle-text on">启用</span>' : '<span class="toggle-text">停用</span>' ?></td>
                <td class="table-actions">
                    <button type="button" class="btn btn-sm btn-edit"
                        data-id="<?= (int) $g['id'] ?>"
                        data-title="<?= e($g['title']) ?>"
                        data-description="<?= e($g['description']) ?>"
                        data-sort_order="<?= (int) $g['sort_order'] ?>"
                        data-is_active="<?= (int) $g['is_active'] ?>">编辑</button>
                    <button type="button" class="btn btn-sm btn-danger btn-delete" data-action="gallery" data-id="<?= (int) $g['id'] ?>">删除</button>
                </td>
            </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
    <div class="mt-12">
        <button type="button" class="btn btn-secondary" id="btnAddGallery">新增相册</button>
    </div>
</div>

<div class="modal-overlay" id="galleryModal">
    <div class="modal-content">
        <div class="modal-header"><h3>新增相册</h3><button type="button" class="modal-close">&times;</button></div>
        <form id="galleryForm" data-action="gallery">
            <div class="modal-body">
                <input type="hidden" name="id">
                <div class="form-group"><label>名称</label><input name="title" maxlength="50" required></div>
                <div class="form-group"><label>说明</label><textarea name="description" rows="2" maxlength="300"></textarea></div>
                <div class="form-group"><label>排序</label><input name="sort_order" type="number" value="0"></div>
                <div class="form-group">
                    <label class="toggle-switch">
                        <input type="checkbox" name="is_active" checked>
                        <span class="toggle-slider"></span>
                        <span class="toggle-text">启用</span>
                    </label>
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary">保存</button></div>
        </form>
    </div>
</div>
