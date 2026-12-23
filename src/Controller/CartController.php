<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Controller;

use Btw\Ecommerce\Service\CartService;
use Btw\Ecommerce\Support\Request;
use Btw\Ecommerce\Support\Response;
use Btw\Ecommerce\Support\Session;
use Btw\Ecommerce\Support\View;
use DomainException;

final class CartController
{
    public function __construct(
        private readonly CartService $cart,
        private readonly View $view,
    ) {
    }

    public function index(Request $request): Response
    {
        return Response::html($this->view->render('pages/cart/index', [
            'title' => 'Keranjang Belanja',
            'summary' => $this->cart->summary(),
        ]));
    }

    public function add(Request $request): Response
    {
        $productId = $request->int('product_id');
        $qty = max(1, min(99, $request->int('qty', 1)));

        return $this->mutate($request, function () use ($productId, $qty): string {
            $this->cart->add($productId, $qty);

            return 'Produk ditambahkan ke keranjang.';
        });
    }

    public function update(Request $request): Response
    {
        $productId = $request->int('product_id');
        $qty = max(0, min(99, $request->int('qty', 0)));

        return $this->mutate($request, function () use ($productId, $qty): string {
            $this->cart->update($productId, $qty);

            return 'Keranjang diperbarui.';
        });
    }

    public function remove(Request $request): Response
    {
        $productId = $request->int('product_id');

        return $this->mutate($request, function () use ($productId): string {
            $this->cart->remove($productId);

            return 'Produk dihapus dari keranjang.';
        });
    }

    private function mutate(Request $request, callable $action): Response
    {
        try {
            $message = $action();
            if ($request->expectsJson()) {
                $summary = $this->cart->summary();

                return Response::json([
                    'ok' => true,
                    'message' => $message,
                    'cart' => [
                        'count' => $summary['count'],
                        'subtotal' => $summary['subtotal'],
                        'subtotal_formatted' => rupiah($summary['subtotal']),
                        'weight' => $summary['weight'],
                    ],
                ]);
            }
            Session::flash('success', $message);
        } catch (DomainException $e) {
            if ($request->expectsJson()) {
                return Response::json(['ok' => false, 'message' => $e->getMessage()], 422);
            }
            Session::flash('error', $e->getMessage());
        }

        return Response::redirect('/cart');
    }
}
