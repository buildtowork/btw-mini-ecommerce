<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Repository;

use PDO;
use Throwable;

final class OrderRepository
{
    private const UPDATABLE_COLUMNS = [
        'status',
        'invoice_number',
        'payment_url',
        'payment_expired_at',
        'paid_at',
        'updated_at',
    ];

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Insert an order with its line items atomically.
     *
     * @param array<string, mixed> $order
     * @param list<array<string, mixed>> $items
     */
    public function createWithItems(array $order, array $items): int
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO orders (
                    order_number, access_token, customer_name, customer_email, customer_phone,
                    shipping_address, shipping_city, destination_id, shipping_courier, shipping_service,
                    shipping_cost, subtotal, total, status, created_at, updated_at
                 ) VALUES (
                    :order_number, :access_token, :customer_name, :customer_email, :customer_phone,
                    :shipping_address, :shipping_city, :destination_id, :shipping_courier, :shipping_service,
                    :shipping_cost, :subtotal, :total, :status, :created_at, :updated_at
                 )'
            );
            $stmt->execute([
                'order_number' => (string) $order['order_number'],
                'access_token' => (string) $order['access_token'],
                'customer_name' => (string) $order['customer_name'],
                'customer_email' => (string) $order['customer_email'],
                'customer_phone' => (string) $order['customer_phone'],
                'shipping_address' => (string) $order['shipping_address'],
                'shipping_city' => (string) $order['shipping_city'],
                'destination_id' => $order['destination_id'] !== '' ? (string) $order['destination_id'] : null,
                'shipping_courier' => (string) $order['shipping_courier'],
                'shipping_service' => (string) $order['shipping_service'],
                'shipping_cost' => (int) $order['shipping_cost'],
                'subtotal' => (int) $order['subtotal'],
                'total' => (int) $order['total'],
                'status' => (string) $order['status'],
                'created_at' => (string) $order['created_at'],
                'updated_at' => (string) $order['updated_at'],
            ]);
            $orderId = (int) $this->pdo->lastInsertId();

            $itemStmt = $this->pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, product_sku, product_price, quantity, line_total)
                 VALUES (:order_id, :product_id, :product_name, :product_sku, :product_price, :quantity, :line_total)'
            );
            foreach ($items as $item) {
                $itemStmt->execute([
                    'order_id' => $orderId,
                    'product_id' => $item['product_id'] !== null ? (int) $item['product_id'] : null,
                    'product_name' => (string) $item['product_name'],
                    'product_sku' => (string) $item['product_sku'],
                    'product_price' => (int) $item['product_price'],
                    'quantity' => (int) $item['quantity'],
                    'line_total' => (int) $item['line_total'],
                ]);
            }
            $this->pdo->commit();

            return $orderId;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByNumber(string $number): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE order_number = :number');
        $stmt->execute(['number' => $number]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByNumberAndToken(string $number, string $token): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE order_number = :number AND access_token = :token');
        $stmt->execute(['number' => $number, 'token' => $token]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function items(int $orderId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM order_items WHERE order_id = :order_id ORDER BY id ASC');
        $stmt->execute(['order_id' => $orderId]);

        return $stmt->fetchAll();
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int, page: int, pages: int, per_page: int}
     */
    public function paginate(?string $status, string $search, int $page, int $perPage): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));

        $where = [];
        $params = [];
        if ($status !== null && $status !== '') {
            $where[] = 'status = :status';
            $params['status'] = $status;
        }
        if ($search !== '') {
            // Native prepared statements need a unique placeholder for every occurrence.
            $where[] = '(order_number LIKE :search_number OR customer_name LIKE :search_name OR customer_email LIKE :search_email OR customer_phone LIKE :search_phone)';
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $params['search_number'] = $like;
            $params['search_name'] = $like;
            $params['search_email'] = $like;
            $params['search_phone'] = $like;
        }
        $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);

        $countStmt = $this->pdo->prepare('SELECT COUNT(*) AS total FROM orders' . $whereSql);
        foreach ($params as $key => $value) {
            $countStmt->bindValue(':' . $key, $value);
        }
        $countStmt->execute();
        $total = (int) (($countStmt->fetch()['total'] ?? 0));
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);
        $offset = ($page - 1) * $perPage;

        $stmt = $this->pdo->prepare(
            'SELECT * FROM orders' . $whereSql . ' ORDER BY created_at DESC, id DESC LIMIT :limit OFFSET :offset'
        );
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
     * @return list<array<string, mixed>>
     */
    public function recent(int $limit = 6): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orders ORDER BY created_at DESC, id DESC LIMIT :limit');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * @param array<string, mixed> $fields
     */
    public function update(int $id, array $fields): void
    {
        $sets = [];
        $params = ['id' => $id];
        foreach ($fields as $column => $value) {
            if (!in_array($column, self::UPDATABLE_COLUMNS, true)) {
                continue;
            }
            $sets[] = $column . ' = :' . $column;
            $params[$column] = $value;
        }
        if ($sets === []) {
            return;
        }

        $stmt = $this->pdo->prepare('UPDATE orders SET ' . implode(', ', $sets) . ' WHERE id = :id');
        $stmt->execute($params);
    }

    public function updateStatus(int $id, string $status): void
    {
        $this->update($id, ['status' => $status, 'updated_at' => date('Y-m-d H:i:s')]);
    }

    /**
     * @return array{total: int, pending: int, paid: int, processing: int, shipped: int, completed: int, cancelled: int, failed: int, revenue: int}
     */
    public function stats(): array
    {
        $stmt = $this->pdo->query(
            "SELECT
                COUNT(*) AS total,
                COALESCE(SUM(status = 'pending'), 0) AS pending,
                COALESCE(SUM(status = 'paid'), 0) AS paid,
                COALESCE(SUM(status = 'processing'), 0) AS processing,
                COALESCE(SUM(status = 'shipped'), 0) AS shipped,
                COALESCE(SUM(status = 'completed'), 0) AS completed,
                COALESCE(SUM(status = 'cancelled'), 0) AS cancelled,
                COALESCE(SUM(status = 'failed'), 0) AS failed,
                COALESCE(SUM(CASE WHEN status IN ('paid', 'processing', 'shipped', 'completed') THEN total ELSE 0 END), 0) AS revenue
             FROM orders"
        );
        $row = $stmt === false ? [] : ($stmt->fetch() ?: []);

        return [
            'total' => (int) ($row['total'] ?? 0),
            'pending' => (int) ($row['pending'] ?? 0),
            'paid' => (int) ($row['paid'] ?? 0),
            'processing' => (int) ($row['processing'] ?? 0),
            'shipped' => (int) ($row['shipped'] ?? 0),
            'completed' => (int) ($row['completed'] ?? 0),
            'cancelled' => (int) ($row['cancelled'] ?? 0),
            'failed' => (int) ($row['failed'] ?? 0),
            'revenue' => (int) ($row['revenue'] ?? 0),
        ];
    }
}
