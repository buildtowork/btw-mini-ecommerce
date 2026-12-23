<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Controller;

use Btw\Ecommerce\Repository\CategoryRepository;
use Btw\Ecommerce\Repository\ProductRepository;
use Btw\Ecommerce\Support\HttpException;
use Btw\Ecommerce\Support\Request;
use Btw\Ecommerce\Support\Response;
use Btw\Ecommerce\Support\View;

final class ProductController
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly CategoryRepository $categories,
        private readonly View $view,
    ) {
    }

    public function index(Request $request): Response
    {
        $search = mb_substr($request->queryText('q'), 0, 80);
        $categorySlug = $request->queryText('category');
        $category = $categorySlug !== '' ? $this->categories->findBySlug($categorySlug) : null;
        $page = max(1, $request->queryInt('page', 1));

        $result = $this->products->paginate(
            $search,
            $category !== null ? (int) $category['id'] : null,
            true,
            $page,
            12
        );

        return Response::html($this->view->render('pages/products/index', [
            'title' => 'Produk',
            'result' => $result,
            'search' => $search,
            'category' => $category,
            'categories' => $this->categories->all(),
        ]));
    }

    public function show(Request $request, string $slug): Response
    {
        $product = $this->products->findBySlug($slug, true);
        if ($product === null) {
            throw new HttpException(404, 'Produk tidak ditemukan atau sudah tidak dijual.');
        }

        $related = $product['category_id'] !== null
            ? $this->products->related((int) $product['category_id'], (int) $product['id'], 4)
            : [];

        return Response::html($this->view->render('pages/products/show', [
            'title' => (string) $product['name'],
            'product' => $product,
            'related' => $related,
        ]));
    }
}
