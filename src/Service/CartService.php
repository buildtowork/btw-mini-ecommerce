<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Service;

use Btw\Ecommerce\Repository\ProductRepository;
use DomainException;

/**
 * Session-based shopping cart. Prices, stock and totals are always
 * recalculated from the database, never trusted from the client.
 */
final class CartService
{
    private const SESSION_KEY = 'cart';

    public function __construct(private readonly ProductRepository $products)
    {
    }

    /**
     * @return array<int, int> product id => quantity
     */
    private function raw(): array
    {
        $cart = $_SESSION[self::SESSION_KEY] ?? [];
        if (!is_array($cart)) {
            return [];
        }
        $clean = [];
        foreach ($cart as $productId => $qty) {
            if (is_int($productId) && is_int($qty) && $productId > 0 && $qty > 0) {
                $clean[$productId] = $qty;
            }
        }

        return $clean;
    }

    /**
     * @param array<int, int> $cart
     */
    private function save(array $cart): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION[self::SESSION_KEY] = $cart;
        }
    }

    /**
     * @return list<array{product: array<string, mixed>, qty: int, line_total: int}>
     */
    public function items(): array
    {
        $cart = $this->raw();
        if ($cart === []) {
            return [];
        }

        $products = $this->products->findByIds(array_keys($cart));
        $items = [];
        $changed = false;
        foreach ($cart as $productId => $qty) {
            $product = $products[$productId] ?? null;
            if ($product === null || (int) $product['is_active'] !== 1) {
                unset($cart[$productId]);
                $changed = true;
                continue;
            }
            $stock = (int) $product['stock'];
            if ($stock <= 0) {
                unset($cart[$productId]);
                $changed = true;
                continue;
            }
            if ($qty > $stock) {
                $qty = $stock;
                $cart[$productId] = $qty;
                $changed = true;
            }
            $price = (int) $product['price'];
            $items[] = [
                'product' => $product,
                'qty' => $qty,
                'line_total' => $price * $qty,
            ];
        }
        if ($changed) {
            $this->save($cart);
        }

        return $items;
    }

    public function add(int $productId, int $qty): void
    {
        $qty = max(1, min(99, $qty));
        $product = $this->products->findById($productId);
        if ($product === null || (int) $product['is_active'] !== 1) {
            throw new DomainException('Produk tidak ditemukan atau sudah tidak dijual.');
        }
        $stock = (int) $product['stock'];
        if ($stock <= 0) {
            throw new DomainException('Stok produk ini sedang habis.');
        }

        $cart = $this->raw();
        $cart[$productId] = min($stock, ($cart[$productId] ?? 0) + $qty);
        $this->save($cart);
    }

    public function update(int $productId, int $qty): void
    {
        $cart = $this->raw();
        if (!array_key_exists($productId, $cart)) {
            return;
        }
        if ($qty <= 0) {
            unset($cart[$productId]);
            $this->save($cart);

            return;
        }

        $product = $this->products->findById($productId);
        if ($product === null || (int) $product['is_active'] !== 1 || (int) $product['stock'] <= 0) {
            unset($cart[$productId]);
            $this->save($cart);

            return;
        }
        $cart[$productId] = min((int) $product['stock'], min(99, $qty));
        $this->save($cart);
    }

    public function remove(int $productId): void
    {
        $cart = $this->raw();
        unset($cart[$productId]);
        $this->save($cart);
    }

    public function clear(): void
    {
        unset($_SESSION[self::SESSION_KEY]);
    }

    public function count(): int
    {
        $count = 0;
        foreach ($this->raw() as $qty) {
            $count += $qty;
        }

        return $count;
    }

    /**
     * @return array{items: list<array{product: array<string, mixed>, qty: int, line_total: int}>, count: int, subtotal: int, weight: int}
     */
    public function summary(): array
    {
        $items = $this->items();
        $subtotal = 0;
        $weight = 0;
        $count = 0;
        foreach ($items as $item) {
            $subtotal += $item['line_total'];
            $count += $item['qty'];
            $weight += (int) $item['product']['weight'] * $item['qty'];
        }

        return [
            'items' => $items,
            'count' => $count,
            'subtotal' => $subtotal,
            'weight' => $weight,
        ];
    }
}
