<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Controller;

use Btw\Ecommerce\Service\CartService;
use Btw\Ecommerce\Service\CheckoutService;
use Btw\Ecommerce\Service\DokuService;
use Btw\Ecommerce\Service\RajaOngkirService;
use Btw\Ecommerce\Support\Config;
use Btw\Ecommerce\Support\Request;
use Btw\Ecommerce\Support\Response;
use Btw\Ecommerce\Support\Session;
use Btw\Ecommerce\Support\View;
use DomainException;

final class CheckoutController
{
    public function __construct(
        private readonly CartService $cart,
        private readonly CheckoutService $checkout,
        private readonly RajaOngkirService $shipping,
        private readonly DokuService $doku,
        private readonly View $view,
    ) {
    }

    public function index(Request $request): Response
    {
        $summary = $this->cart->summary();
        if ($summary['items'] === []) {
            Session::flash('error', 'Keranjang belanja masih kosong.');

            return Response::redirect('/cart');
        }

        return $this->renderForm($summary, [], []);
    }

    public function store(Request $request): Response
    {
        $summary = $this->cart->summary();
        if ($summary['items'] === []) {
            Session::flash('error', 'Keranjang belanja masih kosong.');

            return Response::redirect('/cart');
        }

        $input = [
            'name' => $request->text('name'),
            'email' => strtolower($request->text('email')),
            'phone' => $request->text('phone'),
            'address' => $request->text('address'),
            'city' => $request->text('city'),
            'destination_id' => $request->text('destination_id'),
            'courier' => strtolower($request->text('courier')),
            'service' => $request->text('service'),
        ];

        $errors = $this->validate($input);
        if ($errors !== []) {
            return $this->renderForm($summary, $errors, $input, 422);
        }

        try {
            $result = $this->checkout->placeOrder([
                'name' => $input['name'],
                'email' => $input['email'],
                'phone' => $input['phone'],
                'address' => $input['address'],
                'city' => $input['city'],
                'destination_id' => $input['destination_id'],
            ], $input['courier'], $input['service']);

            return Response::redirect($result['payment_url'], 303);
        } catch (DomainException $e) {
            return $this->renderForm($summary, [$e->getMessage()], $input, 422);
        }
    }

    /**
     * @param array{items: list<array<string, mixed>>, count: int, subtotal: int, weight: int} $summary
     * @param list<string> $errors
     * @param array<string, mixed> $old
     */
    private function renderForm(array $summary, array $errors, array $old, int $status = 200): Response
    {
        $old += [
            'name' => '',
            'email' => '',
            'phone' => '',
            'address' => '',
            'city' => '',
            'destination_id' => '',
            'courier' => '',
            'service' => '',
        ];

        return Response::html($this->view->render('pages/checkout/index', [
            'title' => 'Checkout',
            'summary' => $summary,
            'errors' => $errors,
            'old' => $old,
            'couriers' => (array) Config::get('rajaongkir.couriers', []),
            'shippingConfigured' => $this->shipping->configured(),
            'fallbackEnabled' => $this->shipping->fallbackEnabled(),
            'fallbackCost' => (int) Config::get('rajaongkir.fallback_cost', 20000),
            'paymentConfigured' => $this->doku->configured(),
        ]), $status);
    }

    /**
     * @param array<string, string> $input
     *
     * @return list<string>
     */
    private function validate(array $input): array
    {
        $errors = [];

        if (mb_strlen($input['name']) < 2 || mb_strlen($input['name']) > 100) {
            $errors[] = 'Nama penerima harus 2-100 karakter.';
        }
        if (filter_var($input['email'], FILTER_VALIDATE_EMAIL) === false || mb_strlen($input['email']) > 150) {
            $errors[] = 'Alamat email tidak valid.';
        }
        if (preg_match('/^[0-9+\-\s()]{8,20}$/', $input['phone']) !== 1) {
            $errors[] = 'Nomor telepon tidak valid (8-20 digit).';
        }
        if (mb_strlen($input['address']) < 10 || mb_strlen($input['address']) > 500) {
            $errors[] = 'Alamat pengiriman harus 10-500 karakter.';
        }
        if (mb_strlen($input['city']) < 2 || mb_strlen($input['city']) > 100) {
            $errors[] = 'Kota tujuan harus diisi (2-100 karakter).';
        }
        if ($input['destination_id'] !== '' && preg_match('/^[A-Za-z0-9_-]{1,32}$/', $input['destination_id']) !== 1) {
            $errors[] = 'Kota tujuan tidak valid. Pilih kota dari daftar pencarian.';
        }
        if ($this->shipping->configured() && $input['destination_id'] === '' && !$this->shipping->fallbackEnabled()) {
            $errors[] = 'Pilih kota tujuan dari daftar pencarian agar ongkos kirim dapat dihitung.';
        }
        /** @var list<string> $couriers */
        $couriers = (array) Config::get('rajaongkir.couriers', []);
        if (!in_array($input['courier'], $couriers, true)) {
            $errors[] = 'Pilih kurir pengiriman yang tersedia.';
        }
        if ($input['service'] === '' || mb_strlen($input['service']) > 80) {
            $errors[] = 'Pilih layanan pengiriman. Jika ongkos kirim belum muncul, klik "Hitung Ongkos Kirim".';
        }

        return $errors;
    }
}
