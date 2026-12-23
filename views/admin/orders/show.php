<?php

/**
 * @var array<string, mixed> $order
 * @var list<array<string, mixed>> $items
 * @var array<string, string> $statuses
 * @var list<string> $nextStatuses
 * @var list<array<string, mixed>> $events
 * @var string $csrfToken
 */
$status = (string) $order['status'];
?>
<div class="page-head">
    <div>
        <h1>Pesanan <?= e($order['order_number']) ?></h1>
        <p class="muted">Dibuat <?= e(date('d/m/Y H:i', strtotime((string) $order['created_at']))) ?></p>
    </div>
    <a class="btn btn-ghost" href="/admin/orders">&larr; Semua Pesanan</a>
</div>

<div class="order-layout">
    <section class="card">
        <div class="card-head">
            <h2>Item Pesanan</h2>
            <span class="badge badge-lg <?= e(order_status_class($status)) ?>"><?= e(order_status_label($status)) ?></span>
        </div>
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

        <h2>Ubah Status</h2>
        <?php if ($nextStatuses === []): ?>
            <p class="muted">Tidak ada perubahan status manual yang tersedia untuk status ini.</p>
        <?php else: ?>
            <form method="post" action="/admin/orders/<?= (int) $order['id'] ?>/status" class="status-form">
                <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                <label class="sr-only" for="status">Status baru</label>
                <select class="input" id="status" name="status" required>
                    <option value="">Pilih status baru</option>
                    <?php foreach ($nextStatuses as $next): ?>
                        <option value="<?= e($next) ?>"><?= e($statuses[$next] ?? $next) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-primary" type="submit">Simpan Status</button>
            </form>
        <?php endif; ?>
    </section>

    <aside class="stack">
        <section class="card">
            <h2>Pelanggan &amp; Pengiriman</h2>
            <p><strong><?= e($order['customer_name']) ?></strong><br><?= e($order['customer_email']) ?><br><?= e($order['customer_phone']) ?></p>
            <p><?= nl2br(e($order['shipping_address'])) ?><br><?= e($order['shipping_city']) ?></p>
            <p class="muted small">Kurir: <?= e(strtoupper((string) $order['shipping_courier'])) ?> &middot; Layanan: <?= e((string) $order['shipping_service']) ?><?php if (!empty($order['destination_id'])): ?> &middot; ID tujuan: <?= e((string) $order['destination_id']) ?><?php endif; ?></p>
        </section>

        <section class="card">
            <h2>Pembayaran</h2>
            <dl class="summary-list summary-list-plain">
                <div><dt>Invoice DOKU</dt><dd><?= e($order['invoice_number'] ?? '-') ?></dd></div>
                <div><dt>Kedaluwarsa</dt><dd><?= !empty($order['payment_expired_at']) ? e(date('d/m/Y H:i', strtotime((string) $order['payment_expired_at']))) : '-' ?></dd></div>
                <div><dt>Dibayar</dt><dd><?= !empty($order['paid_at']) ? e(date('d/m/Y H:i', strtotime((string) $order['paid_at']))) : '-' ?></dd></div>
            </dl>
            <?php if (is_string($order['payment_url']) && $order['payment_url'] !== '' && $status === 'pending'): ?>
                <p><a class="link" href="<?= e($order['payment_url']) ?>" target="_blank" rel="noopener noreferrer">Buka tautan pembayaran &rarr;</a></p>
            <?php endif; ?>
            <?php if ($events !== []): ?>
                <h3>Riwayat Notifikasi</h3>
                <ul class="simple-list">
                    <?php foreach ($events as $event): ?>
                        <li>
                            <span><?= e(date('d/m/Y H:i:s', strtotime((string) $event['created_at']))) ?></span>
                            <span class="badge <?= (int) $event['signature_valid'] === 1 ? 'badge-success' : 'badge-danger' ?>"><?= (int) $event['signature_valid'] === 1 ? 'Tanda tangan valid' : 'Tanda tangan tidak valid' ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </aside>
</div>
