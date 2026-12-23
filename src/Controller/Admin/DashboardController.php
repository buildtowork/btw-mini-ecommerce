<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Controller\Admin;

use Btw\Ecommerce\Repository\OrderRepository;
use Btw\Ecommerce\Repository\ProductRepository;
use Btw\Ecommerce\Service\AuthService;
use Btw\Ecommerce\Support\Request;
use Btw\Ecommerce\Support\Response;
use Btw\Ecommerce\Support\View;

final class DashboardController
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly ProductRepository $products,
        private readonly AuthService $auth,
        private readonly View $view,
    ) {
    }

    public function index(Request $request): Response
    {
        return Response::html($this->view->render('admin/dashboard', [
            'title' => 'Dasbor',
            'stats' => $this->orders->stats(),
            'productCount' => $this->products->count(),
            'recentOrders' => $this->orders->recent(6),
            'lowStock' => $this->products->lowStock(5),
            'hasAdmin' => $this->auth->check(),
        ], 'layouts/admin'));
    }
}
