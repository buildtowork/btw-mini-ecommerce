<?php

/**
 * @var array<string, int> $stats
 * @var int $productCount
 * @var list<array<string, mixed>> $recentOrders
 * @var list<array<string, mixed>> $lowStock
 */
?>
<div class="page-head">
    <h1>Dasbor</h1>
    <a class="btn btn-primary" href="/admin/products/create">Tambah Produk</a>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <p class="stat-label">Total Pesanan</p>
        <p class="stat-value"><?= (int) $stats['total'] ?></p>
    </div>
    <div class="stat-card">
        <p class="stat-label">Menunggu Pembayaran</p>
        <p class="stat-value"><?= (int) $stats['pending'] ?></p>
    </div>
    <div class="stat-card">
        <p class="stat-label">Perlu Diproses</p>
        <p class="stat-value"><?= (int) $stats['paid'] + (int) $stats['processing'] ?></p>
    </div>
    <div class="stat-card">
        <p class="stat-label">Pendapatan Dibayar</p>
        <p class="stat-value stat-value-small"><?= e(rupiah((int) $stats['revenue'])) ?></p>
    </div>
    <div class="stat-card">
        <p class="stat-label">Jumlah Produk</p>
        <p class="stat-value"><?= (int) $productCount ?></p>
    </div>
</div>

<div class="admin-grid">
    <section class="card">
        <div class="card-head">
            <h2>Pesanan Terbaru</h2>
            <a class="link" href="/admin/orders">Semua pesanan &rarr;</a>
        </div>
        <?php if ($recentOrders === []): ?>
            <p class="muted">Belum ada pesanan.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>No. Pesanan</th><th>Pelanggan</th><th class="num">Total</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentOrders as $order): ?>
                            <tr>
                                <td>
                                    <a class="link" href="/admin/orders/<?= (int) $order['id'] ?>"><?= e($order['order_number']) ?></a><br>
                                    <span class="muted small"><?= e(date('d/m/Y H:i', strtotime((string) $order['created_at']))) ?></span>
                                </td>
                                <td><?= e($order['customer_name']) ?></td>
                                <td class="num"><?= e(rupiah((int) $order['total'])) ?></td>
                                <td><span class="badge <?= e(order_status_class((string) $order['status'])) ?>"><?= e(order_status_label((string) $order['status'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="card-head">
            <h2>Stok Menipis (&le; 5)</h2>
            <a class="link" href="/admin/products">Kelola produk &rarr;</a>
        </div>
        <?php if ($lowStock === []): ?>
            <p class="muted">Semua produk memiliki stok yang cukup.</p>
        <?php else: ?>
            <ul class="simple-list">
                <?php foreach ($lowStock as $product): ?>
                    <li>
                        <span>
                            <a class="link" href="/admin/products/<?= (int) $product['id'] ?>/edit"><?= e($product['name']) ?></a>
                            <span class="muted small"><?= e($product['sku']) ?><?= (int) $product['is_active'] === 1 ? '' : ' (nonaktif)' ?></span>
                        </span>
                        <span class="badge <?= (int) $product['stock'] === 0 ? 'badge-danger' : 'badge-warning' ?>"><?= (int) $product['stock'] ?> tersisa</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
