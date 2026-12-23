<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Controller;

use Btw\Ecommerce\Repository\CategoryRepository;
use Btw\Ecommerce\Repository\ProductRepository;
use Btw\Ecommerce\Support\Request;
use Btw\Ecommerce\Support\Response;
use Btw\Ecommerce\Support\View;

final class HomeController
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly CategoryRepository $categories,
        private readonly View $view,
    ) {
    }

    public function index(Request $request): Response
    {
        return Response::html($this->view->render('pages/home', [
            'title' => '',
            'featured' => $this->products->featured(8),
            'categories' => $this->categories->all(),
        ]));
    }
}
