<?php

/**
 * @var array{items: list<array{product: array<string, mixed>, qty: int, line_total: int}>, count: int, subtotal: int, weight: int} $summary
 * @var string $csrfToken
 */
?>
<?php if ($summary['items'] === []): ?>
    <section class="empty-state">
        <h1>Keranjang masih kosong</h1>
        <p>Yuk pilih produk favorit Anda terlebih dahulu.</p>
        <a class="btn btn-primary" href="/products">Lihat Produk</a>
    </section>
<?php else: ?>
    <h1>Keranjang Belanja</h1>
    <div class="cart-layout">
        <div class="cart-items">
            <?php foreach ($summary['items'] as $item): ?>
                <?php
                $product = $item['product'];
                $thumb = is_string($product['image'] ?? null) && $product['image'] !== '' ? $product['image'] : '/assets/img/placeholder.svg';
                $productUrl = '/products/' . rawurlencode((string) $product['slug']);
                ?>
                <div class="cart-item">
                    <img class="cart-thumb" src="<?= e($thumb) ?>" alt="" width="72" height="72">
                    <div class="cart-info">
                        <a class="cart-name" href="<?= e($productUrl) ?>"><?= e($product['name']) ?></a>
                        <p class="muted small"><?= e(rupiah((int) $product['price'])) ?> &middot; <?= (int) $product['weight'] ?> gram &middot; Stok <?= (int) $product['stock'] ?></p>
                    </div>
                    <form method="post" action="/cart/update" class="cart-qty" data-cart-form data-cart-reload>
                        <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                        <label class="sr-only" for="qty-<?= (int) $product['id'] ?>">Jumlah</label>
                        <input class="input input-qty" id="qty-<?= (int) $product['id'] ?>" type="number" name="qty" value="<?= (int) $item['qty'] ?>" min="1" max="<?= (int) $product['stock'] ?>" inputmode="numeric">
                        <button class="btn btn-small" type="submit">Ubah</button>
                    </form>
                    <div class="cart-line-total"><?= e(rupiah((int) $item['line_total'])) ?></div>
                    <form method="post" action="/cart/remove" class="cart-remove" data-cart-form data-cart-reload>
                        <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                        <button class="btn btn-small btn-ghost btn-danger-text" type="submit">Hapus</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
        <aside class="summary-card">
            <h2>Ringkasan</h2>
            <dl class="summary-list">
                <div><dt>Jumlah item</dt><dd><?= (int) $summary['count'] ?></dd></div>
                <div><dt>Total berat</dt><dd><?= (int) $summary['weight'] ?> gram</dd></div>
                <div class="summary-total"><dt>Subtotal</dt><dd data-cart-subtotal><?= e(rupiah((int) $summary['subtotal'])) ?></dd></div>
            </dl>
            <p class="muted small">Ongkos kirim dihitung saat checkout.</p>
            <a class="btn btn-primary btn-block" href="/checkout">Lanjut ke Checkout</a>
            <a class="btn btn-ghost btn-block" href="/products">Lanjut Belanja</a>
        </aside>
    </div>
<?php endif; ?>
