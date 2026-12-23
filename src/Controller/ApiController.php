<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Controller;

use Btw\Ecommerce\Service\CartService;
use Btw\Ecommerce\Service\RajaOngkirService;
use Btw\Ecommerce\Support\Config;
use Btw\Ecommerce\Support\Logger;
use Btw\Ecommerce\Support\Request;
use Btw\Ecommerce\Support\Response;
use DomainException;
use Throwable;

final class ApiController
{
    public function __construct(
        private readonly CartService $cart,
        private readonly RajaOngkirService $shipping,
    ) {
    }

    public function cart(Request $request): Response
    {
        $summary = $this->cart->summary();

        return Response::json([
            'ok' => true,
            'count' => $summary['count'],
            'subtotal' => $summary['subtotal'],
            'subtotal_formatted' => rupiah($summary['subtotal']),
            'weight' => $summary['weight'],
            'items' => array_map(static fn (array $item): array => [
                'product_id' => (int) $item['product']['id'],
                'name' => (string) $item['product']['name'],
                'image' => $item['product']['image'] !== null ? (string) $item['product']['image'] : null,
                'price' => (int) $item['product']['price'],
                'qty' => $item['qty'],
                'line_total' => $item['line_total'],
                'stock' => (int) $item['product']['stock'],
            ], $summary['items']),
        ]);
    }

    public function destinations(Request $request): Response
    {
        $query = $request->queryText('q');
        if (mb_strlen($query) < 3) {
            return Response::json(['ok' => true, 'items' => [], 'configured' => $this->shipping->configured()]);
        }
        try {
            return Response::json([
                'ok' => true,
                'items' => $this->shipping->searchDestinations($query),
                'configured' => $this->shipping->configured(),
            ]);
        } catch (Throwable $e) {
            Logger::warning('Destination search failed', ['error' => $e->getMessage()]);

            return Response::json([
                'ok' => true,
                'items' => [],
                'configured' => $this->shipping->configured(),
                'message' => 'Pencarian kota sedang tidak tersedia. Silakan ketik nama kota secara manual.',
            ]);
        }
    }

    public function shippingCost(Request $request): Response
    {
        $destinationId = $request->text('destination_id');
        $courier = strtolower($request->text('courier'));
        /** @var list<string> $couriers */
        $couriers = (array) Config::get('rajaongkir.couriers', []);
        if (!in_array($courier, $couriers, true)) {
            return Response::json(['ok' => false, 'message' => 'Kurir pengiriman tidak valid.'], 422);
        }

        $summary = $this->cart->summary();
        if ($summary['items'] === []) {
            return Response::json(['ok' => false, 'message' => 'Keranjang belanja masih kosong.'], 422);
        }
        if ($summary['weight'] <= 0) {
            return Response::json(['ok' => false, 'message' => 'Berat pesanan tidak valid.'], 422);
        }
        if ($summary['weight'] > 30000) {
            return Response::json(['ok' => false, 'message' => 'Total berat pesanan melebihi 30 kg. Silakan pisahkan menjadi beberapa pesanan.'], 422);
        }

        try {
            $options = $this->shipping->cost($destinationId, $summary['weight'], $courier);

            return Response::json([
                'ok' => true,
                'weight' => $summary['weight'],
                'options' => array_map(
                    static fn (array $option): array => $option + ['cost_formatted' => rupiah((int) $option['cost'])],
                    $options
                ),
            ]);
        } catch (DomainException $e) {
            return Response::json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
