<?php

/**
 * @var array{items: list<array{product: array<string, mixed>, qty: int, line_total: int}>, count: int, subtotal: int, weight: int} $summary
 * @var list<string> $errors
 * @var array<string, mixed> $old
 * @var list<string> $couriers
 * @var bool $shippingConfigured
 * @var bool $fallbackEnabled
 * @var int $fallbackCost
 * @var bool $paymentConfigured
 * @var string $csrfToken
 */
$selectedCourier = (string) ($old['courier'] ?? '');
$oldService = (string) ($old['service'] ?? '');
$prefillFallback = !$shippingConfigured && $fallbackEnabled;
?>
<h1>Checkout</h1>

<?php if ($errors !== []): ?>
    <div class="alert alert-error" role="alert">
        <strong>Periksa kembali data Anda:</strong>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if (!$paymentConfigured): ?>
    <div class="alert alert-warning" role="alert">
        Pembayaran online (DOKU) belum dikonfigurasi di server. Checkout belum dapat diproses sampai kredensial DOKU diisi pada <code>.env</code>.
    </div>
<?php endif; ?>

<div class="checkout-layout" data-checkout data-subtotal="<?= (int) $summary['subtotal'] ?>">
    <form method="post" action="/checkout" class="card checkout-form" novalidate>
        <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="destination_id" value="<?= e($old['destination_id'] ?? '') ?>" data-destination-id>

        <h2>Data Penerima</h2>
        <div class="form-grid">
            <div class="field">
                <label for="name">Nama lengkap</label>
                <input class="input" id="name" name="name" type="text" required maxlength="100" value="<?= e($old['name'] ?? '') ?>" autocomplete="name">
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input class="input" id="email" name="email" type="email" required maxlength="150" value="<?= e($old['email'] ?? '') ?>" autocomplete="email">
            </div>
            <div class="field">
                <label for="phone">Nomor telepon</label>
                <input class="input" id="phone" name="phone" type="tel" required maxlength="20" value="<?= e($old['phone'] ?? '') ?>" autocomplete="tel">
            </div>
        </div>
        <div class="field">
            <label for="address">Alamat pengiriman lengkap</label>
            <textarea class="input" id="address" name="address" rows="3" required maxlength="500" placeholder="Jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kode pos"><?= e($old['address'] ?? '') ?></textarea>
        </div>

        <h2>Pengiriman</h2>
        <?php if ($shippingConfigured): ?>
            <p class="muted small">Ketik minimal 3 huruf nama kota/kecamatan lalu pilih dari daftar agar ongkos kirim akurat.</p>
        <?php else: ?>
            <p class="muted small">Layanan ongkir otomatis belum dikonfigurasi; digunakan tarif tetap.</p>
        <?php endif; ?>
        <div class="form-grid">
            <div class="field">
                <label for="city">Kota / kecamatan tujuan</label>
                <input class="input" id="city" name="city" type="text" required maxlength="100" value="<?= e($old['city'] ?? '') ?>" list="city-list" data-city-input autocomplete="off">
                <datalist id="city-list" data-city-list></datalist>
            </div>
            <div class="field">
                <label for="courier">Kurir</label>
                <select class="input" id="courier" name="courier" required data-courier>
                    <option value="">Pilih kurir</option>
                    <?php foreach ($couriers as $courier): ?>
                        <option value="<?= e($courier) ?>" <?= $selectedCourier === $courier ? 'selected' : '' ?>><?= e(strtoupper($courier)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="field shipping-calc">
            <button type="button" class="btn" data-shipping-calc>Hitung Ongkos Kirim</button>
            <span class="muted small">Berat total: <?= (int) $summary['weight'] ?> gram</span>
        </div>
        <div class="shipping-options" data-shipping-options>
            <?php if ($prefillFallback): ?>
                <label class="shipping-option">
                    <input type="radio" name="service" value="Reguler" data-cost="<?= (int) $fallbackCost ?>" checked required>
                    <span class="shipping-option-text"><strong>Reguler</strong><span class="muted">Tarif tetap</span></span>
                    <span class="shipping-price"><?= e(rupiah($fallbackCost)) ?></span>
                </label>
            <?php elseif ($oldService !== ''): ?>
                <label class="shipping-option">
                    <input type="radio" name="service" value="<?= e($oldService) ?>" data-cost="0" checked required>
                    <span class="shipping-option-text"><strong><?= e($oldService) ?></strong><span class="muted">Klik hitung ulang untuk memastikan tarif terbaru</span></span>
                </label>
            <?php else: ?>
                <p class="muted small" data-shipping-placeholder>Belum ada layanan dipilih. Klik "Hitung Ongkos Kirim".</p>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary btn-block btn-lg" <?= $paymentConfigured ? '' : 'disabled' ?>>Bayar Sekarang</button>
        <p class="muted small center">Anda akan diarahkan ke halaman pembayaran DOKU yang aman.</p>
    </form>

    <aside class="summary-card">
        <h2>Pesanan Anda</h2>
        <ul class="order-mini">
            <?php foreach ($summary['items'] as $item): ?>
                <li>
                    <span><?= e($item['product']['name']) ?> <span class="muted">&times;<?= (int) $item['qty'] ?></span></span>
                    <strong><?= e(rupiah((int) $item['line_total'])) ?></strong>
                </li>
            <?php endforeach; ?>
        </ul>
        <dl class="summary-list">
            <div><dt>Subtotal</dt><dd><?= e(rupiah((int) $summary['subtotal'])) ?></dd></div>
            <div><dt>Ongkos kirim</dt><dd data-shipping-total>Belum dipilih</dd></div>
            <div class="summary-total"><dt>Total</dt><dd data-grand-total><?= e(rupiah((int) $summary['subtotal'])) ?></dd></div>
        </dl>
        <a class="link" href="/cart">&larr; Ubah keranjang</a>
    </aside>
</div>
