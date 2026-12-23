<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Service;

use Btw\Ecommerce\Http\HttpClient;
use Btw\Ecommerce\Http\HttpResponse;
use Btw\Ecommerce\Support\Config;
use Btw\Ecommerce\Support\Logger;
use DomainException;
use RuntimeException;
use Throwable;

/**
 * DOKU Checkout (Jokul) integration.
 *
 * Request signing follows the DOKU Jokul specification:
 *   Digest    = Base64(SHA256(raw body))
 *   Component = "Client-Id:{id}\nRequest-Id:{id}\nRequest-Timestamp:{ts}\nRequest-Target:{target}\nDigest:{digest}"
 *   Signature = "HMAC-SHA256 " + Base64(HMAC-SHA256(component, secret key))
 */
final class DokuService
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    public function configured(): bool
    {
        return trim((string) Config::get('doku.client_id', '')) !== ''
            && trim((string) Config::get('doku.secret_key', '')) !== '';
    }

    /**
     * Create a DOKU Checkout payment link for an order.
     *
     * @param array<string, mixed> $order
     * @param list<array<string, mixed>> $items
     *
     * @return array{invoice_number: string, payment_url: string, expired_at: ?string}
     */
    public function createCheckout(array $order, array $items): array
    {
        if (!$this->configured()) {
            throw new DomainException('Pembayaran online belum dikonfigurasi.');
        }

        $invoiceNumber = (string) $order['order_number'];
        $lineItems = [];
        foreach ($items as $item) {
            $lineItems[] = [
                'name' => mb_substr((string) $item['product_name'], 0, 100),
                'price' => (int) $item['product_price'],
                'quantity' => (int) $item['quantity'],
                'sku' => mb_substr((string) ($item['product_sku'] ?? ''), 0, 50),
            ];
        }
        if ((int) $order['shipping_cost'] > 0) {
            $lineItems[] = [
                'name' => 'Ongkos Kirim',
                'price' => (int) $order['shipping_cost'],
                'quantity' => 1,
                'sku' => 'SHIPPING',
            ];
        }

        $payload = [
            'order' => [
                'amount' => (int) $order['total'],
                'invoice_number' => $invoiceNumber,
                'currency' => 'IDR',
            ],
            'payment' => [
                'payment_due_date' => max(10, (int) Config::get('doku.payment_due_date', 60)),
            ],
            'customer' => [
                'name' => mb_substr((string) $order['customer_name'], 0, 100),
                'email' => (string) $order['customer_email'],
                'phone' => (string) $order['customer_phone'],
                'address' => mb_substr((string) $order['shipping_address'], 0, 255),
            ],
            'line_items' => $lineItems,
        ];

        $response = $this->signedRequest('POST', '/checkout/v1/payment', $payload);
        $json = $response->json();

        $paymentUrl = $json['response']['payment']['url']
            ?? $json['payment']['url']
            ?? $json['response']['payment_url']
            ?? null;

        if ($response->status !== 200 || !is_string($paymentUrl) || $paymentUrl === '') {
            $message = '';
            if (is_array($json)) {
                $message = (string) ($json['error']['message'] ?? $json['message'] ?? '');
                if (is_array($json['message'] ?? null)) {
                    $message = implode('; ', array_map('strval', $json['message']));
                }
            }
            throw new RuntimeException(
                'DOKU create payment failed (HTTP ' . $response->status . '): '
                . ($message !== '' ? $message : mb_substr($response->body, 0, 300))
            );
        }

        $returnedInvoice = $json['response']['order']['invoice_number']
            ?? $json['order']['invoice_number']
            ?? $invoiceNumber;
        $expired = $json['response']['payment']['expired_date']
            ?? $json['payment']['expired_date']
            ?? null;

        return [
            'invoice_number' => (string) $returnedInvoice,
            'payment_url' => $paymentUrl,
            'expired_at' => is_string($expired) ? $this->toMysqlDate($expired) : null,
        ];
    }

    /**
     * Ask DOKU for the current status of an invoice.
     *
     * @return array<string, mixed>|null
     */
    public function getOrderStatus(string $invoiceNumber): ?array
    {
        if (!$this->configured()) {
            return null;
        }
        try {
            $response = $this->signedRequest('POST', '/order/v1/status', [
                'order' => ['invoice_number' => $invoiceNumber],
            ]);
            if ($response->status !== 200) {
                Logger::warning('DOKU status check failed', ['status' => $response->status]);

                return null;
            }

            return $response->json();
        } catch (Throwable $e) {
            Logger::warning('DOKU status check error', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Verify the HMAC signature of an incoming DOKU notification.
     */
    public function verifyNotification(
        string $rawBody,
        string $clientId,
        string $requestId,
        string $timestamp,
        string $signature,
        string $requestTarget
    ): bool {
        if (!$this->configured()) {
            return false;
        }
        $expectedClientId = trim((string) Config::get('doku.client_id', ''));
        if ($expectedClientId === '' || !hash_equals($expectedClientId, $clientId)) {
            return false;
        }
        if ($requestId === '' || $timestamp === '' || $signature === '' || $requestTarget === '') {
            return false;
        }

        $expected = $this->signature($clientId, $requestId, $timestamp, $requestTarget, $rawBody);
        $provided = $signature;
        if (str_starts_with($provided, 'HMAC-SHA256 ')) {
            $provided = substr($provided, strlen('HMAC-SHA256 '));
        }

        return hash_equals($expected, trim($provided));
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function signedRequest(string $method, string $target, array $payload): HttpResponse
    {
        $body = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $clientId = trim((string) Config::get('doku.client_id', ''));
        $requestId = $this->uuidV4();
        $timestamp = gmdate('Y-m-d\TH:i:s\Z');
        $signature = $this->signature($clientId, $requestId, $timestamp, $target, $body);

        return $this->http->send(
            $method,
            (string) Config::get('doku.base_url', 'https://api.doku.com') . $target,
            [
                'Content-Type: application/json',
                'Client-Id: ' . $clientId,
                'Request-Id: ' . $requestId,
                'Request-Timestamp: ' . $timestamp,
                'Signature: HMAC-SHA256 ' . $signature,
            ],
            $body,
            25
        );
    }

    private function signature(string $clientId, string $requestId, string $timestamp, string $target, string $body): string
    {
        $digest = base64_encode(hash('sha256', $body, true));
        $component = "Client-Id:{$clientId}\nRequest-Id:{$requestId}\nRequest-Timestamp:{$timestamp}\nRequest-Target:{$target}\nDigest:{$digest}";
        $secret = trim((string) Config::get('doku.secret_key', ''));

        return base64_encode(hash_hmac('sha256', $component, $secret, true));
    }

    private function uuidV4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    private function toMysqlDate(string $date): ?string
    {
        $timestamp = strtotime($date);

        return $timestamp === false ? null : date('Y-m-d H:i:s', $timestamp);
    }
}
