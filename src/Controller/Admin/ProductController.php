<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Controller\Admin;

use Btw\Ecommerce\Repository\CategoryRepository;
use Btw\Ecommerce\Repository\ProductRepository;
use Btw\Ecommerce\Service\UploadService;
use Btw\Ecommerce\Support\HttpException;
use Btw\Ecommerce\Support\Request;
use Btw\Ecommerce\Support\Response;
use Btw\Ecommerce\Support\Session;
use Btw\Ecommerce\Support\Str;
use Btw\Ecommerce\Support\View;
use DomainException;

final class ProductController
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly CategoryRepository $categories,
        private readonly UploadService $uploads,
        private readonly View $view,
    ) {
    }

    public function index(Request $request): Response
    {
        $search = mb_substr($request->queryText('q'), 0, 80);
        $page = max(1, $request->queryInt('page', 1));
        $result = $this->products->paginate($search, null, false, $page, 15);

        return Response::html($this->view->render('admin/products/index', [
            'title' => 'Kelola Produk',
            'result' => $result,
            'search' => $search,
        ], 'layouts/admin'));
    }

    public function create(Request $request): Response
    {
        return $this->renderForm(null, [], []);
    }

    public function store(Request $request): Response
    {
        [$data, $errors] = $this->validated($request, null);
        if ($errors !== []) {
            return $this->renderForm(null, $errors, $data, 422);
        }

        $image = null;
        try {
            $file = $request->file('image');
            if ($file !== null && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $image = $this->uploads->storeProductImage($file);
            }
        } catch (DomainException $e) {
            return $this->renderForm(null, [$e->getMessage()], $data, 422);
        }

        $slugSource = $data['slug'] !== '' ? (string) $data['slug'] : (string) $data['name'];
        $this->products->create([
            'category_id' => $this->resolveCategory((string) $data['category_name']),
            'name' => (string) $data['name'],
            'slug' => $this->products->generateUniqueSlug($slugSource),
            'sku' => (string) $data['sku'],
            'description' => $data['description'] !== '' ? (string) $data['description'] : null,
            'price' => (int) $data['price'],
            'weight' => (int) $data['weight'],
            'stock' => (int) $data['stock'],
            'image' => $image,
            'is_active' => (bool) $data['is_active'],
        ]);

        Session::flash('success', 'Produk berhasil ditambahkan.');

        return Response::redirect('/admin/products');
    }

    public function edit(Request $request, string $id): Response
    {
        $product = $this->findOrFail($id);

        return $this->renderForm($product, [], $product);
    }

    public function update(Request $request, string $id): Response
    {
        $product = $this->findOrFail($id);
        [$data, $errors] = $this->validated($request, (int) $product['id']);
        if ($errors !== []) {
            return $this->renderForm($product, $errors, $data, 422);
        }

        $image = is_string($product['image']) ? $product['image'] : null;
        try {
            $file = $request->file('image');
            if ($file !== null && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $newImage = $this->uploads->storeProductImage($file);
                $this->uploads->deleteProductImage($image);
                $image = $newImage;
            } elseif ($request->bool('remove_image')) {
                $this->uploads->deleteProductImage($image);
                $image = null;
            }
        } catch (DomainException $e) {
            return $this->renderForm($product, [$e->getMessage()], $data, 422);
        }

        $slugSource = $data['slug'] !== '' ? (string) $data['slug'] : (string) $product['slug'];
        $this->products->update((int) $product['id'], [
            'category_id' => $this->resolveCategory((string) $data['category_name']),
            'name' => (string) $data['name'],
            'slug' => $this->products->generateUniqueSlug($slugSource, (int) $product['id']),
            'sku' => (string) $data['sku'],
            'description' => $data['description'] !== '' ? (string) $data['description'] : null,
            'price' => (int) $data['price'],
            'weight' => (int) $data['weight'],
            'stock' => (int) $data['stock'],
            'image' => $image,
            'is_active' => (bool) $data['is_active'],
        ]);

        Session::flash('success', 'Produk berhasil diperbarui.');

        return Response::redirect('/admin/products');
    }

    public function destroy(Request $request, string $id): Response
    {
        $product = $this->findOrFail($id);

        if ($this->products->hasOrderReferences((int) $product['id'])) {
            $this->products->setActive((int) $product['id'], false);
            Session::flash('success', 'Produk pernah dipesan, jadi hanya dinonaktifkan agar riwayat pesanan tetap utuh.');

            return Response::redirect('/admin/products');
        }

        $this->uploads->deleteProductImage(is_string($product['image']) ? $product['image'] : null);
        $this->products->delete((int) $product['id']);
        Session::flash('success', 'Produk berhasil dihapus.');

        return Response::redirect('/admin/products');
    }

    /**
     * @return array<string, mixed>
     */
    private function findOrFail(string $id): array
    {
        $product = ctype_digit($id) ? $this->products->findById((int) $id) : null;
        if ($product === null) {
            throw new HttpException(404, 'Produk tidak ditemukan.');
        }

        return $product;
    }

    private function resolveCategory(string $categoryName): ?int
    {
        $categoryName = trim($categoryName);
        if ($categoryName === '') {
            return null;
        }

        return $this->categories->firstOrCreate($categoryName);
    }

    /**
     * @param array<string, mixed>|null $product
     * @param list<string> $errors
     * @param array<string, mixed> $old
     */
    private function renderForm(?array $product, array $errors, array $old, int $status = 200): Response
    {
        $defaults = [
            'name' => '',
            'slug' => '',
            'sku' => '',
            'category_name' => '',
            'price' => '',
            'weight' => '',
            'stock' => 0,
            'description' => '',
            'is_active' => 1,
            'image' => null,
        ];

        return Response::html($this->view->render('admin/products/form', [
            'title' => $product === null ? 'Tambah Produk' : 'Ubah Produk',
            'product' => $product,
            'old' => array_merge($defaults, $old),
            'errors' => $errors,
            'categories' => $this->categories->all(),
            'maxUploadMb' => round(((int) \Btw\Ecommerce\Support\Config::get('upload.max_bytes', 2097152)) / 1048576, 1),
        ], 'layouts/admin'), $status);
    }

    /**
     * @return array{0: array<string, mixed>, 1: list<string>}
     */
    private function validated(Request $request, ?int $productId): array
    {
        $name = $request->text('name');
        $slug = Str::slug($request->text('slug'), 180);
        $sku = strtoupper($request->text('sku'));
        $categoryName = $request->text('category_name');
        $price = (int) (preg_replace('/\D+/', '', $request->text('price')) ?? '');
        $weight = (int) (preg_replace('/\D+/', '', $request->text('weight')) ?? '');
        $stock = (int) (preg_replace('/\D+/', '', $request->text('stock')) ?? '');
        $description = $request->text('description');
        $isActive = $request->bool('is_active');

        $errors = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            $errors[] = 'Nama produk harus 2-150 karakter.';
        }
        if (mb_strlen($categoryName) > 100) {
            $errors[] = 'Nama kategori maksimal 100 karakter.';
        }
        if (mb_strlen($description) > 2000) {
            $errors[] = 'Deskripsi maksimal 2000 karakter.';
        }
        if ($sku === '') {
            $sku = $this->generateSku();
        }
        if (preg_match('/^[A-Z0-9._-]{3,60}$/', $sku) !== 1) {
            $errors[] = 'SKU harus 3-60 karakter (huruf, angka, titik, strip, garis bawah).';
        } elseif ($this->products->skuExists($sku, $productId)) {
            $errors[] = 'SKU sudah dipakai produk lain.';
        }
        if ($price < 1000 || $price > 999999999) {
            $errors[] = 'Harga harus antara Rp 1.000 dan Rp 999.999.999.';
        }
        if ($weight < 1 || $weight > 30000) {
            $errors[] = 'Berat harus 1-30.000 gram per produk.';
        }
        if ($stock < 0 || $stock > 100000) {
            $errors[] = 'Stok harus 0-100.000.';
        }

        return [[
            'name' => $name,
            'slug' => $slug,
            'sku' => $sku,
            'category_name' => $categoryName,
            'price' => $price,
            'weight' => $weight,
            'stock' => $stock,
            'description' => $description,
            'is_active' => $isActive ? 1 : 0,
            'image' => null,
        ], $errors];
    }

    private function generateSku(): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $sku = 'BTW-' . strtoupper(bin2hex(random_bytes(3)));
            if (!$this->products->skuExists($sku)) {
                return $sku;
            }
        }

        return 'BTW-' . strtoupper(bin2hex(random_bytes(5)));
    }
}
