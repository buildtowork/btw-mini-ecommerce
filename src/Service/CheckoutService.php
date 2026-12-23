<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Service;

use Btw\Ecommerce\Repository\OrderRepository;
use Btw\Ecommerce\Support\Config;
use Btw\Ecommerce\Support\Logger;
use DomainException;
use PDO;
use Throwable;

/**
 * Places orders and applies payment results (webhook + status sync).
 */
final class CheckoutService
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly CartService $cart,
        private readonly OrderRepository $orders,
        private readonly RajaOngkirService $shipping,
        private readonly DokuService $doku,
    ) {
    }

    /**
     * Create a pending order, request a DOKU payment link and empty the cart.
     *
     * @param array{name: string, email: string, phone: string, address: string, city: string, destination_id: string} $customer
     *
     * @return array{order: array<string, mixed>, payment_url: string}
     */
    public function placeOrder(array $customer, string $courier, string $service): array
    {
        $summary = $this->cart->summary();
        if ($summary['items'] === []) {
            throw new DomainException('Keranjang belanja masih kosong.');
        }
        if ($summary['subtotal'] <= 0) {
            throw new DomainException('Total belanja tidak valid.');
        }
        if ($summary['weight'] <= 0) {
            throw new DomainException('Berat pesanan tidak valid.');
        }
        if ($summary['weight'] > 30000) {
            throw new DomainException('Total berat pesanan melebihi 30 kg. Silakan pisahkan menjadi beberapa pesanan.');
        }
        foreach ($summary['items'] as $item) {
            if ($item['qty'] > (int) $item['product']['stock']) {
                throw new DomainException('Stok produk "' . $item['product']['name'] . '" tidak mencukupi.');
            }
        }

        $couriers = (array) Config::get('rajaongkir.couriers', []);
        if (!in_array($courier, $couriers, true)) {
            throw new DomainException('Kurir pengiriman tidak valid.');
        }

        // The shipping cost is always recalculated on the server; client values are not trusted.
        $options = $this->shipping->cost($customer['destination_id'], $summary['weight'], $courier);
        $selected = null;
        foreach ($options as $option) {
            $sameCourier = $option['courier'] === $courier || $option['is_fallback'];
            if ($option['service'] === $service && $sameCourier) {
                $selected = $option;
                break;
            }
        }
        if ($selected === null) {
            throw new DomainException('Layanan pengiriman tidak tersedia untuk pilihan tersebut. Silakan hitung ulang ongkos kirim.');
        }

        $shippingCost = (int) $selected['cost'];
        $total = $summary['subtotal'] + $shippingCost;
        $orderNumber = $this->generateOrderNumber();
        $now = date('Y-m-d H:i:s');

        $order = [
            'order_number' => $orderNumber,
            'access_token' => bin2hex(random_bytes(16)),
            'customer_name' => $customer['name'],
            'customer_email' => $customer['email'],
            'customer_phone' => $customer['phone'],
            'shipping_address' => $customer['address'],
            'shipping_city' => $customer['city'],
            'destination_id' => $customer['destination_id'],
            'shipping_courier' => $selected['courier'] !== '' ? $selected['courier'] : $courier,
            'shipping_service' => $selected['service'],
            'shipping_cost' => $shippingCost,
            'subtotal' => $summary['subtotal'],
            'total' => $total,
            'status' => 'pending',
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $items = [];
        foreach ($summary['items'] as $item) {
            $items[] = [
                'product_id' => (int) $item['product']['id'],
                'product_name' => (string) $item['product']['name'],
                'product_sku' => (string) $item['product']['sku'],
                'product_price' => (int) $item['product']['price'],
                'quantity' => (int) $item['qty'],
                'line_total' => (int) $item['line_total'],
            ];
        }

        $orderId = $this->orders->createWithItems($order, $items);
        $order['id'] = $orderId;

        try {
            $payment = $this->doku->createCheckout($order, $items);
        } catch (Throwable $e) {
            Logger::error('DOKU checkout creation failed', [
                'order_number' => $orderNumber,
                'error' => $e->getMessage(),
            ]);
            $this->orders->update($orderId, [
                'status' => 'failed',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            throw new DomainException('Gagal membuat transaksi pembayaran. Silakan coba lagi beberapa saat lagi.');
        }

        $this->orders->update($orderId, [
            'invoice_number' => $payment['invoice_number'],
            'payment_url' => $payment['payment_url'],
            'payment_expired_at' => $payment['expired_at'],
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $this->cart->clear();

        $order['invoice_number'] = $payment['invoice_number'];

        return ['order' => $order, 'payment_url' => $payment['payment_url']];
    }

    /**
     * Apply a DOKU notification payload.
     *
     * @param array<string, mixed> $payload
     */
    public function handleNotification(array $payload): string
    {
        $order = is_array($payload['order'] ?? null) ? $payload['order'] : [];
        $transaction = is_array($payload['transaction'] ?? null) ? $payload['transaction'] : [];
        $invoiceNumber = (string) ($order['invoice_number'] ?? '');
        $status = strtoupper((string) ($transaction['status'] ?? ''));
        $amount = (int) ($order['amount'] ?? 0);
        if ($invoiceNumber === '') {
            return 'ignored: missing invoice_number';
        }

        return $this->applyPaymentStatus($invoiceNumber, $status, $amount);
    }

    /**
     * Ask DOKU for the latest status of an invoice (used on the return page).
     */
    public function syncOrderStatus(string $invoiceNumber): void
    {
        $status = $this->doku->getOrderStatus($invoiceNumber);
        if ($status === null) {
            return;
        }
        $transaction = is_array($status['transaction'] ?? null)
            ? $status['transaction']
            : (is_array($status['response']['transaction'] ?? null) ? $status['response']['transaction'] : []);
        $orderInfo = is_array($status['order'] ?? null)
            ? $status['order']
            : (is_array($status['response']['order'] ?? null) ? $status['response']['order'] : []);
        $transactionStatus = strtoupper((string) ($transaction['status'] ?? ''));
        $amount = (int) ($orderInfo['amount'] ?? 0);
        if ($transactionStatus !== '') {
            $this->applyPaymentStatus($invoiceNumber, $transactionStatus, $amount);
        }
    }

    /**
     * Update an order based on a verified DOKU transaction status. Idempotent.
     */
    public function applyPaymentStatus(string $invoiceNumber, string $status, int $amount): string
    {
        $order = $this->orders->findByNumber($invoiceNumber);
        if ($order === null) {
            return 'ignored: order not found';
        }
        $orderId = (int) $order['id'];
        $current = (string) $order['status'];

        if ($status === 'SUCCESS') {
            if ($amount !== (int) $order['total']) {
                Logger::warning('Payment amount mismatch', [
                    'invoice' => $invoiceNumber,
                    'expected' => (int) $order['total'],
                    'received' => $amount,
                ]);

                return 'rejected: amount mismatch';
            }
            if (in_array($current, ['paid', 'processing', 'shipped', 'completed'], true)) {
                return 'noop: already paid';
            }
            if (in_array($current, ['cancelled', 'failed'], true)) {
                return 'ignored: order closed';
            }
            $this->markPaid($order);

            return 'paid';
        }

        if (in_array($status, ['EXPIRED', 'FAILED', 'CANCEL', 'CANCELLED'], true) && $current === 'pending') {
            $this->orders->update($orderId, [
                'status' => $status === 'EXPIRED' ? 'cancelled' : 'failed',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            return 'closed: ' . strtolower($status);
        }

        return 'ignored: status ' . $status;
    }

    /**
     * @param array<string, mixed> $order
     */
    private function markPaid(array $order): void
    {
        $orderId = (int) $order['id'];
        $items = $this->orders->items($orderId);
        $now = date('Y-m-d H:i:s');

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                "UPDATE orders SET status = 'paid', paid_at = :paid_at, updated_at = :updated_at WHERE id = :id AND status = 'pending'"
            );
            $stmt->execute(['paid_at' => $now, 'updated_at' => $now, 'id' => $orderId]);
            if ($stmt->rowCount() === 0) {
                $this->pdo->rollBack();

                return;
            }

            $stockStmt = $this->pdo->prepare(
                'UPDATE products SET stock = stock - :qty, updated_at = :updated_at WHERE id = :id AND stock >= :minimum'
            );
            foreach ($items as $item) {
                if ($item['product_id'] === null) {
                    continue;
                }
                $qty = (int) $item['quantity'];
                $stockStmt->execute([
                    'qty' => $qty,
                    'updated_at' => $now,
                    'id' => (int) $item['product_id'],
                    'minimum' => $qty,
                ]);
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    private function generateOrderNumber(): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $number = 'INV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            if ($this->orders->findByNumber($number) === null) {
                return $number;
            }
        }

        return 'INV-' . date('Ymd-His') . '-' . strtoupper(bin2hex(random_bytes(4)));
    }
}
