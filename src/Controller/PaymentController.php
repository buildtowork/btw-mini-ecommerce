<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Controller;

use Btw\Ecommerce\Repository\OrderRepository;
use Btw\Ecommerce\Repository\PaymentEventRepository;
use Btw\Ecommerce\Service\CheckoutService;
use Btw\Ecommerce\Service\DokuService;
use Btw\Ecommerce\Support\Logger;
use Btw\Ecommerce\Support\Request;
use Btw\Ecommerce\Support\Response;
use Btw\Ecommerce\Support\Session;
use Throwable;

final class PaymentController
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly PaymentEventRepository $events,
        private readonly CheckoutService $checkout,
        private readonly DokuService $doku,
    ) {
    }

    /**
     * Browser return page after the customer finishes on DOKU.
     * The order state is re-checked against the DOKU status API.
     */
    public function return(Request $request): Response
    {
        $invoice = $request->queryText('invoice_number');
        if ($invoice === '') {
            $invoice = $request->queryText('order');
        }
        $order = $invoice !== '' ? $this->orders->findByNumber($invoice) : null;
        if ($order === null) {
            Session::flash('error', 'Pesanan untuk pembayaran tersebut tidak ditemukan.');

            return Response::redirect('/');
        }

        if ((string) $order['status'] === 'pending') {
            try {
                $this->checkout->syncOrderStatus((string) $order['order_number']);
            } catch (Throwable $e) {
                Logger::warning('Payment return sync failed', [
                    'order' => $order['order_number'],
                    'error' => $e->getMessage(),
                ]);
            }
            $order = $this->orders->findByNumber((string) $order['order_number']) ?? $order;
        }

        return Response::redirect(
            '/order/' . rawurlencode((string) $order['order_number']) . '?token=' . rawurlencode((string) $order['access_token'])
        );
    }

    /**
     * Server-to-server DOKU notification webhook.
     * CSRF is not applicable here; authenticity is proven by the HMAC signature.
     */
    public function notification(Request $request): Response
    {
        $raw = $request->rawBody;
        $payload = $request->json();
        $valid = $payload !== null && $this->doku->verifyNotification(
            $raw,
            $request->header('Client-Id'),
            $request->header('Request-Id'),
            $request->header('Request-Timestamp'),
            $request->header('Signature'),
            $request->path
        );

        $invoice = null;
        if (is_array($payload) && is_array($payload['order'] ?? null)) {
            $candidate = (string) ($payload['order']['invoice_number'] ?? '');
            $invoice = $candidate !== '' ? $candidate : null;
        }

        try {
            $this->events->log('doku', $invoice, mb_substr($raw, 0, 60000), $valid);
        } catch (Throwable $e) {
            Logger::warning('Cannot store payment event', ['error' => $e->getMessage()]);
        }

        if (!$valid) {
            Logger::warning('Rejected DOKU notification (invalid signature or payload)', ['path' => $request->path]);

            return Response::json(['ok' => false, 'message' => 'Invalid signature'], 401);
        }

        try {
            $result = $this->checkout->handleNotification((array) $payload);

            return Response::json(['ok' => true, 'message' => 'Processed', 'result' => $result]);
        } catch (Throwable $e) {
            Logger::error('DOKU notification processing failed', [
                'invoice' => $invoice,
                'error' => $e->getMessage(),
            ]);

            return Response::json(['ok' => false, 'message' => 'Processing failed'], 500);
        }
    }
}
