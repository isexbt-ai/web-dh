<?php

declare(strict_types=1);

namespace App\Model;

/**
 * 商品分类 Model。
 */
final class ProductCategory extends BaseModel
{
    public function getAll(bool $onlyActive = false): array
    {
        $sql = 'SELECT * FROM product_categories';
        if ($onlyActive) {
            $sql .= ' WHERE is_active = 1';
        }
        $sql .= ' ORDER BY sort_order ASC, id ASC';
        return $this->fetchAll($sql);
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM product_categories WHERE id = ?', [$id]);
    }

    public function countAll(): int
    {
        return (int) $this->fetchColumn('SELECT COUNT(*) FROM product_categories');
    }

    public function create(string $name, int $sortOrder = 0, int $isActive = 1): int
    {
        return $this->insert('product_categories', [
            'name' => $name,
            'sort_order' => $sortOrder,
            'is_active' => $isActive,
        ], ['name', 'sort_order', 'is_active']);
    }

    public function update(int $id, array $data): bool
    {
        return $this->updateById('product_categories', $id, $data, ['name', 'sort_order', 'is_active']);
    }

    public function delete(int $id): bool
    {
        return $this->execute('DELETE FROM product_categories WHERE id = ?', [$id]);
    }
}
