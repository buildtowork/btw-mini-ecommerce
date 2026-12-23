<?php

/**
 * @var array<string, mixed> $product
 * @var list<array<string, mixed>> $related
 * @var string $csrfToken
 */
$image = is_string($product['image'] ?? null) && $product['image'] !== '' ? $product['image'] : '/assets/img/placeholder.svg';
$stock = (int) $product['stock'];
$description = trim((string) ($product['description'] ?? ''));
?>
<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="/">Beranda</a><span aria-hidden="true">/</span>
    <a href="/products">Produk</a>
    <?php if (!empty($product['category_name'])): ?>
        <span aria-hidden="true">/</span>
        <a href="/products?category=<?= e(rawurlencode((string) $product['category_slug'])) ?>"><?= e($product['category_name']) ?></a>
    <?php endif; ?>
</nav>

<div class="detail-layout">
    <div class="detail-media card">
        <img src="<?= e($image) ?>" alt="<?= e($product['name']) ?>" width="600" height="450">
    </div>
    <div class="detail-info">
        <h1><?= e($product['name']) ?></h1>
        <p class="detail-price"><?= e(rupiah((int) $product['price'])) ?></p>
        <p class="muted">SKU: <?= e($product['sku']) ?> &middot; Berat: <?= $stock >= 0 ? (int) $product['weight'] : 0 ?> gram</p>
        <p>
            <?php if ($stock > 0): ?>
                <span class="badge badge-success">Stok tersedia: <?= $stock ?></span>
            <?php else: ?>
                <span class="badge badge-danger">Stok habis</span>
            <?php endif; ?>
        </p>
        <?php if ($description !== ''): ?>
            <div class="detail-desc"><?= nl2br(e($description)) ?></div>
        <?php endif; ?>

        <?php if ($stock > 0): ?>
            <form method="post" action="/cart/add" class="detail-buy" data-cart-form>
                <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                <label class="sr-only" for="qty">Jumlah</label>
                <input class="input input-qty" id="qty" type="number" name="qty" value="1" min="1" max="<?= $stock ?>" inputmode="numeric">
                <button class="btn btn-primary btn-lg" type="submit">Tambah ke Keranjang</button>
            </form>
        <?php else: ?>
            <button class="btn btn-disabled btn-lg" type="button" disabled>Stok Habis</button>
        <?php endif; ?>
        <p><a class="link" href="/cart">Lihat keranjang &rarr;</a></p>
    </div>
</div>

<?php if ($related !== []): ?>
<section class="section">
    <div class="section-head">
        <h2>Produk Terkait</h2>
    </div>
    <div class="product-grid">
        <?php foreach ($related as $relatedProduct): ?>
            <?php $cardProduct = $relatedProduct; require BASE_PATH . '/views/partials/product_card.php'; ?>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
