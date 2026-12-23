<?php

/**
 * @var array{items: list<array<string, mixed>>, total: int, page: int, pages: int, per_page: int} $result
 * @var string $status
 * @var string $search
 * @var array<string, string> $statuses
 */
?>
<div class="page-head">
    <h1>Pesanan</h1>
</div>

<form method="get" action="/admin/orders" class="search-row" role="search">
    <?php if ($status !== ''): ?>
        <input type="hidden" name="status" value="<?= e($status) ?>">
    <?php endif; ?>
    <input class="input" type="search" name="q" value="<?= e($search) ?>" placeholder="Cari nomor pesanan, nama, email, telepon..." aria-label="Cari pesanan">
    <button class="btn" type="submit">Cari</button>
</form>

<div class="chips">
    <?php $statusQuery = $search !== '' ? '?q=' . rawurlencode($search) : ''; ?>
    <a class="chip <?= $status === '' ? 'is-active' : '' ?>" href="/admin/orders<?= e($statusQuery) ?>">Semua</a>
    <?php foreach ($statuses as $key => $label): ?>
        <?php $query = array_filter(['status' => $key, 'q' => $search]); ?>
        <a class="chip <?= $status === $key ? 'is-active' : '' ?>" href="/admin/orders?<?= e(http_build_query($query)) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</div>

<div class="card">
    <?php if ($result['items'] === []): ?>
        <p class="muted">Tidak ada pesanan yang cocok.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>No. Pesanan</th><th>Pelanggan</th><th class="num">Total</th><th>Status</th><th>Dibuat</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($result['items'] as $order): ?>
                        <tr>
                            <td><a class="link" href="/admin/orders/<?= (int) $order['id'] ?>"><?= e($order['order_number']) ?></a></td>
                            <td><?= e($order['customer_name']) ?><br><span class="muted small"><?= e($order['customer_email']) ?></span></td>
                            <td class="num"><?= e(rupiah((int) $order['total'])) ?></td>
                            <td><span class="badge <?= e(order_status_class((string) $order['status'])) ?>"><?= e(order_status_label((string) $order['status'])) ?></span></td>
                            <td><?= e(date('d/m/Y H:i', strtotime((string) $order['created_at']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ((int) $result['pages'] > 1): ?>
            <nav class="pagination" aria-label="Halaman pesanan">
                <?php for ($p = 1; $p <= (int) $result['pages']; $p++): ?>
                    <?php $query = array_filter(['status' => $status, 'q' => $search, 'page' => $p > 1 ? $p : '']); ?>
                    <a class="page-link <?= $p === (int) $result['page'] ? 'is-active' : '' ?>" href="/admin/orders<?= $query !== [] ? '?' . e(http_build_query($query)) : '' ?>"><?= $p ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
        <p class="muted small">Total: <?= (int) $result['total'] ?> pesanan.</p>
    <?php endif; ?>
</div>
