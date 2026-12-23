<?php

/**
 * @var list<array<string, mixed>> $featured
 * @var list<array<string, mixed>> $categories
 */
?>
<section class="hero">
    <div class="hero-text">
        <p class="eyebrow">Toko online lokal</p>
        <h1>Produk pilihan,<br>pembayaran mudah.</h1>
        <p class="lead">Belanja kebutuhan harian Anda dengan pembayaran online yang aman melalui DOKU dan pengiriman ke seluruh Indonesia.</p>
        <div class="hero-actions">
            <a class="btn btn-primary btn-lg" href="/products">Belanja Sekarang</a>
            <a class="btn btn-ghost btn-lg" href="/cart">Lihat Keranjang</a>
        </div>
    </div>
    <div class="hero-art" aria-hidden="true">
        <img src="/assets/img/hero.svg" alt="" width="420" height="320">
    </div>
</section>

<?php if ($categories !== []): ?>
<section class="section">
    <div class="section-head">
        <h2>Kategori</h2>
        <a class="link" href="/products">Lihat semua produk &rarr;</a>
    </div>
    <div class="chips">
        <?php foreach ($categories as $category): ?>
            <a class="chip" href="/products?category=<?= e(rawurlencode((string) $category['slug'])) ?>"><?= e($category['name']) ?></a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="section">
    <div class="section-head">
        <h2>Produk Terbaru</h2>
    </div>
    <?php if ($featured === []): ?>
        <div class="empty-state">
            <h2>Belum ada produk</h2>
            <p>Produk yang ditambahkan lewat halaman admin akan tampil di sini.</p>
        </div>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($featured as $product): ?>
                <?php $cardProduct = $product; require BASE_PATH . '/views/partials/product_card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="section features">
    <div class="feature">
        <h3>Pembayaran Aman</h3>
        <p>Transaksi diproses oleh DOKU Checkout dengan berbagai metode pembayaran.</p>
    </div>
    <div class="feature">
        <h3>Ongkir Real-time</h3>
        <p>Ongkos kirim dihitung otomatis berdasarkan kota tujuan dan berat pesanan.</p>
    </div>
    <div class="feature">
        <h3>Pesanan Terpantau</h3>
        <p>Simpan tautan status pesanan untuk memantau pembayaran dan pengiriman.</p>
    </div>
</section>
