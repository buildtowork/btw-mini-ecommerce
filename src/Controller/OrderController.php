<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Controller;

use Btw\Ecommerce\Repository\OrderRepository;
use Btw\Ecommerce\Support\HttpException;
use Btw\Ecommerce\Support\Request;
use Btw\Ecommerce\Support\Response;
use Btw\Ecommerce\Support\View;

final class OrderController
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly View $view,
    ) {
    }

    public function show(Request $request, string $number): Response
    {
        $token = $request->queryText('token');
        $order = $token !== '' ? $this->orders->findByNumberAndToken($number, $token) : null;
        if ($order === null) {
            throw new HttpException(404, 'Pesanan tidak ditemukan.');
        }

        return Response::html($this->view->render('pages/order/show', [
            'title' => 'Status Pesanan ' . $order['order_number'],
            'order' => $order,
            'items' => $this->orders->items((int) $order['id']),
        ]));
    }
}
