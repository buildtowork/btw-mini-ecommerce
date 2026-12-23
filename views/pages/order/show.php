<?php

/**
 * @var array<string, mixed> $order
 * @var list<array<string, mixed>> $items
 */
$status = (string) $order['status'];
?>
<div class="order-head">
    <div>
        <p class="muted">Nomor pesanan</p>
        <h1><?= e($order['order_number']) ?></h1>
    </div>
    <span class="badge badge-lg <?= e(order_status_class($status)) ?>"><?= e(order_status_label($status)) ?></span>
</div>

<?php if ($status === 'pending' && is_string($order['payment_url']) && $order['payment_url'] !== ''): ?>
    <div class="alert alert-info">
        <p>Selesaikan pembayaran Anda. Pesanan akan diproses otomatis setelah pembayaran diterima.</p>
        <a class="btn btn-primary" href="<?= e($order['payment_url']) ?>" rel="noopener noreferrer">Lanjutkan Pembayaran</a>
    </div>
<?php elseif (in_array($status, ['paid', 'processing', 'shipped', 'completed'], true)): ?>
    <div class="alert alert-success"><p>Terima kasih! Pembayaran pesanan ini sudah kami terima.</p></div>
<?php elseif (in_array($status, ['cancelled', 'failed'], true)): ?>
    <div class="alert alert-error"><p>Pesanan ini dibatalkan atau pembayarannya tidak berhasil. Silakan buat pesanan baru.</p></div>
<?php endif; ?>

<div class="order-layout">
    <section class="card">
        <h2>Item Pesanan</h2>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Produk</th><th class="num">Harga</th><th class="num">Qty</th><th class="num">Subtotal</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?= e($item['product_name']) ?><br><span class="muted small"><?= e($item['product_sku']) ?></span></td>
                            <td class="num"><?= e(rupiah((int) $item['product_price'])) ?></td>
                            <td class="num"><?= (int) $item['quantity'] ?></td>
                            <td class="num"><?= e(rupiah((int) $item['line_total'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <dl class="summary-list">
            <div><dt>Subtotal</dt><dd><?= e(rupiah((int) $order['subtotal'])) ?></dd></div>
            <div><dt>Ongkos kirim (<?= e(strtoupper((string) $order['shipping_courier'])) ?> <?= e((string) $order['shipping_service']) ?>)</dt><dd><?= e(rupiah((int) $order['shipping_cost'])) ?></dd></div>
            <div class="summary-total"><dt>Total</dt><dd><?= e(rupiah((int) $order['total'])) ?></dd></div>
        </dl>
    </section>

    <aside class="card">
        <h2>Data Pengiriman</h2>
        <p><strong><?= e($order['customer_name']) ?></strong><br><?= e($order['customer_email']) ?><br><?= e($order['customer_phone']) ?></p>
        <p><?= nl2br(e($order['shipping_address'])) ?><br><?= e($order['shipping_city']) ?></p>
        <p class="muted small">Dibuat: <?= e(date('d/m/Y H:i', strtotime((string) $order['created_at']))) ?></p>
        <?php if (!empty($order['paid_at'])): ?>
            <p class="muted small">Dibayar: <?= e(date('d/m/Y H:i', strtotime((string) $order['paid_at']))) ?></p>
        <?php endif; ?>
        <p class="muted small">Simpan tautan halaman ini untuk memantau pesanan Anda.</p>
        <a class="btn btn-ghost btn-block" href="/products">Lanjut Belanja</a>
    </aside>
</div>
