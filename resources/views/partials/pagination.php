<?php
/**
 * 分页 partial：玻璃胶囊样式。
 * 数据：page/pages/base（列表页链接前缀）
 */
$page = (int) ($page ?? 1);
$pages = (int) ($pages ?? 1);
$base = (string) ($base ?? '/');
$label = (string) ($label ?? '内容');
if ($pages <= 1) {
    return;
}
?>
<nav class="pagination" aria-label="<?= e($label) ?>分页">
    <?php if ($page > 1): ?>
    <a class="pagination-btn" href="<?= e($base) ?>?page=<?= $page - 1 ?>" rel="prev">
        <svg class="icon" aria-hidden="true"><use href="#i-arrow-left"></use></svg>
        <span>上一页</span>
    </a>
    <?php else: ?>
    <span class="pagination-btn is-disabled" aria-disabled="true">
        <svg class="icon" aria-hidden="true"><use href="#i-arrow-left"></use></svg>
        <span>上一页</span>
    </span>
    <?php endif; ?>

    <span class="pagination-info"><strong><?= $page ?></strong> / <?= $pages ?></span>

    <?php if ($page < $pages): ?>
    <a class="pagination-btn" href="<?= e($base) ?>?page=<?= $page + 1 ?>" rel="next">
        <span>下一页</span>
        <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg>
    </a>
    <?php else: ?>
    <span class="pagination-btn is-disabled" aria-disabled="true">
        <span>下一页</span>
        <svg class="icon" aria-hidden="true"><use href="#i-arrow-right"></use></svg>
    </span>
    <?php endif; ?>
</nav>