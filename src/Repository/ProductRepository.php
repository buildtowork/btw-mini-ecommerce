<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Repository;

use Btw\Ecommerce\Support\Str;
use PDO;

final class ProductRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function featured(int $limit = 8): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM products p
             LEFT JOIN categories c ON c.id = p.category_id
             WHERE p.is_active = 1
             ORDER BY p.created_at DESC, p.id DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function related(int $categoryId, int $excludeId, int $limit = 4): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM products p
             LEFT JOIN categories c ON c.id = p.category_id
             WHERE p.is_active = 1 AND p.category_id = :category_id AND p.id <> :exclude_id
             ORDER BY p.created_at DESC, p.id DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        $stmt->bindValue(':exclude_id', $excludeId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int, page: int, pages: int, per_page: int}
     */
    public function paginate(string $search, ?int $categoryId, bool $activeOnly, int $page, int $perPage): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));

        $where = [];
        $params = [];
        if ($activeOnly) {
            $where[] = 'p.is_active = 1';
        }
        if ($categoryId !== null) {
            $where[] = 'p.category_id = :category_id';
            $params['category_id'] = $categoryId;
        }
        if ($search !== '') {
            // Native prepared statements need a unique placeholder for every occurrence.
            $where[] = '(p.name LIKE :search_name OR p.sku LIKE :search_sku OR p.description LIKE :search_description)';
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $params['search_name'] = $like;
            $params['search_sku'] = $like;
            $params['search_description'] = $like;
        }
        $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);

        $countStmt = $this->pdo->prepare('SELECT COUNT(*) AS total FROM products p' . $whereSql);
        foreach ($params as $key => $value) {
            $countStmt->bindValue(':' . $key, $value);
        }
        $countStmt->execute();
        $total = (int) (($countStmt->fetch()['total'] ?? 0));
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);
        $offset = ($page - 1) * $perPage;

        $sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id' . $whereSql . '
                ORDER BY p.created_at DESC, p.id DESC
                LIMIT :limit OFFSET :offset';
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'per_page' => $perPage,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findBySlug(string $slug, bool $activeOnly = true): ?array
    {
        $sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id
                WHERE p.slug = :slug' . ($activeOnly ? ' AND p.is_active = 1' : '');
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM products p
             LEFT JOIN categories c ON c.id = p.category_id
             WHERE p.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @param list<int> $ids
     *
     * @return array<int, array<string, mixed>> keyed by product id
     */
    public function findByIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $stmt = $this->pdo->prepare('SELECT * FROM products WHERE id IN (' . $placeholders . ')');
        $stmt->execute($ids);

        $result = [];
        foreach ($stmt->fetchAll() as $row) {
            $result[(int) $row['id']] = $row;
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare(
            'INSERT INTO products (category_id, name, slug, sku, description, price, weight, stock, image, is_active, created_at, updated_at)
             VALUES (:category_id, :name, :slug, :sku, :description, :price, :weight, :stock, :image, :is_active, :created_at, :updated_at)'
        );
        $stmt->execute([
            'category_id' => $data['category_id'] ?? null,
            'name' => (string) $data['name'],
            'slug' => (string) $data['slug'],
            'sku' => (string) $data['sku'],
            'description' => $data['description'] ?? null,
            'price' => (int) $data['price'],
            'weight' => (int) $data['weight'],
            'stock' => (int) $data['stock'],
            'image' => $data['image'] ?? null,
            'is_active' => !empty($data['is_active']) ? 1 : 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE products SET
                category_id = :category_id,
                name = :name,
                slug = :slug,
                sku = :sku,
                description = :description,
                price = :price,
                weight = :weight,
                stock = :stock,
                image = :image,
                is_active = :is_active,
                updated_at = :updated_at
             WHERE id = :id'
        );
        $stmt->execute([
            'category_id' => $data['category_id'] ?? null,
            'name' => (string) $data['name'],
            'slug' => (string) $data['slug'],
            'sku' => (string) $data['sku'],
            'description' => $data['description'] ?? null,
            'price' => (int) $data['price'],
            'weight' => (int) $data['weight'],
            'stock' => (int) $data['stock'],
            'image' => $data['image'] ?? null,
            'is_active' => !empty($data['is_active']) ? 1 : 0,
            'updated_at' => date('Y-m-d H:i:s'),
            'id' => $id,
        ]);
    }

    public function setActive(int $id, bool $active): void
    {
        $stmt = $this->pdo->prepare('UPDATE products SET is_active = :is_active, updated_at = :updated_at WHERE id = :id');
        $stmt->execute(['is_active' => $active ? 1 : 0, 'updated_at' => date('Y-m-d H:i:s'), 'id' => $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function hasOrderReferences(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM order_items WHERE product_id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);

        return $stmt->fetch() !== false;
    }

    public function slugExists(string $slug, ?int $ignoreId = null): bool
    {
        $sql = 'SELECT 1 FROM products WHERE slug = :slug' . ($ignoreId !== null ? ' AND id <> :ignore_id' : '') . ' LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $params = ['slug' => $slug];
        if ($ignoreId !== null) {
            $params['ignore_id'] = $ignoreId;
        }
        $stmt->execute($params);

        return $stmt->fetch() !== false;
    }

    public function skuExists(string $sku, ?int $ignoreId = null): bool
    {
        $sql = 'SELECT 1 FROM products WHERE sku = :sku' . ($ignoreId !== null ? ' AND id <> :ignore_id' : '') . ' LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $params = ['sku' => $sku];
        if ($ignoreId !== null) {
            $params['ignore_id'] = $ignoreId;
        }
        $stmt->execute($params);

        return $stmt->fetch() !== false;
    }

    public function generateUniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source, 150);
        if ($base === '') {
            $base = 'produk';
        }
        $slug = $base;
        $suffix = 2;
        while ($this->slugExists($slug, $ignoreId)) {
            $slug = $base . '-' . $suffix;
            $suffix++;
        }

        return $slug;
    }

    public function count(): int
    {
        $stmt = $this->pdo->query('SELECT COUNT(*) AS total FROM products');
        if ($stmt === false) {
            return 0;
        }
        $row = $stmt->fetch();

        return (int) ($row['total'] ?? 0);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function lowStock(int $threshold = 5, int $limit = 6): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, name, sku, stock, is_active FROM products WHERE stock <= :threshold ORDER BY stock ASC, name ASC LIMIT :limit'
        );
        $stmt->bindValue(':threshold', $threshold, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
