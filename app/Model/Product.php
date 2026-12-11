<?php

declare(strict_types=1);

namespace App\Model;

/**
 * 商品 Model（商城）。
 */
final class Product extends BaseModel
{
    /** 可写字段白名单（与 EntityRegistry 保持一致）。 */
    private const WRITABLE = [
        'category_id', 'title', 'subtitle', 'cover', 'images', 'price', 'orig_price',
        'badge', 'tags', 'summary', 'content', 'delivery_note', 'buy_url',
        'sort_order', 'is_active',
    ];

    /** 前台列表：按排序方式取启用商品。 */
    public function getAllActive(string $sort = 'new'): array
    {
        $order = match ($sort) {
            'price' => "CAST(NULLIF(p.price, '') AS REAL) ASC, p.sort_order ASC, p.id DESC",
            'hot' => 'p.click_count DESC, p.sort_order ASC, p.id DESC',
            default => 'p.sort_order ASC, p.id DESC',
        };
        return $this->fetchAll(
            'SELECT p.*, c.name AS category_name FROM products p
             LEFT JOIN product_categories c ON p.category_id = c.id
             WHERE p.is_active = 1
             ORDER BY ' . $order
        );
    }

    /** 后台列表：全部商品（可含停用）。 */
    public function getAll(bool $onlyActive = false): array
    {
        $sql = 'SELECT p.*, c.name AS category_name FROM products p
                LEFT JOIN product_categories c ON p.category_id = c.id';
        if ($onlyActive) {
            $sql .= ' WHERE p.is_active = 1';
        }
        $sql .= ' ORDER BY p.sort_order ASC, p.id DESC';
        return $this->fetchAll($sql);
    }

    public function find(int $id, bool $onlyActive = false): ?array
    {
        $sql = 'SELECT p.*, c.name AS category_name FROM products p
                LEFT JOIN product_categories c ON p.category_id = c.id
                WHERE p.id = ?';
        if ($onlyActive) {
            $sql .= ' AND p.is_active = 1';
        }
        return $this->fetchOne($sql, [$id]);
    }

    /** 同分类推荐（排除自身）。 */
    public function related(int $categoryId, int $excludeId, int $limit = 4): array
    {
        return $this->fetchAll(
            'SELECT p.*, c.name AS category_name FROM products p
             LEFT JOIN product_categories c ON p.category_id = c.id
             WHERE p.is_active = 1 AND p.category_id = ? AND p.id <> ?
             ORDER BY p.sort_order ASC, p.id DESC LIMIT ?',
            [$categoryId, $excludeId, $limit]
        );
    }

    public function incrementClick(int $id): bool
    {
        return $this->execute('UPDATE products SET click_count = click_count + 1 WHERE id = ?', [$id]);
    }

    public function countActive(): int
    {
        return (int) $this->fetchColumn('SELECT COUNT(*) FROM products WHERE is_active = 1');
    }

    /** 详情页图片列表：封面 + 附加图片（自动去重、过滤空值）。 */
    public function imageList(array $row): array
    {
        $list = [];
        $cover = trim((string) ($row['cover'] ?? ''));
        if ($cover !== '') {
            $list[] = $cover;
        }
        $extra = json_decode((string) ($row['images'] ?? ''), true);
        if (is_array($extra)) {
            foreach ($extra as $item) {
                $item = trim((string) $item);
                if ($item !== '' && !in_array($item, $list, true)) {
                    $list[] = $item;
                }
            }
        }
        return $list;
    }

    public function create(array $data): int
    {
        return $this->insert('products', $data, self::WRITABLE);
    }

    public function update(int $id, array $data): bool
    {
        $data['updated_at'] = date('Y-m-d H:i:s');
        return $this->updateById('products', $id, $data, [...self::WRITABLE, 'updated_at']);
    }

    public function delete(int $id): bool
    {
        return $this->execute('DELETE FROM products WHERE id = ?', [$id]);
    }

    /** 删除前取图片字段，供后台清理本地文件。 */
    public function imagesOf(int $id): ?array
    {
        return $this->fetchOne('SELECT cover, images FROM products WHERE id = ?', [$id]);
    }

    /** sitemap 用：启用商品的 id/更新时间。 */
    public function sitemapItems(): array
    {
        return $this->fetchAll(
            'SELECT id, updated_at, created_at FROM products WHERE is_active = 1 ORDER BY id ASC'
        );
    }
}
