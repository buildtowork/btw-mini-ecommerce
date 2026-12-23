<?php

/**
 * @var array{items: list<array<string, mixed>>, total: int, page: int, pages: int, per_page: int} $result
 * @var string $search
 * @var string $csrfToken
 */
?>
<div class="page-head">
    <h1>Kelola Produk</h1>
    <a class="btn btn-primary" href="/admin/products/create">Tambah Produk</a>
</div>

<form method="get" action="/admin/products" class="search-row" role="search">
    <input class="input" type="search" name="q" value="<?= e($search) ?>" placeholder="Cari nama produk atau SKU..." aria-label="Cari produk">
    <button class="btn" type="submit">Cari</button>
</form>

<div class="card">
    <?php if ($result['items'] === []): ?>
        <p class="muted">Tidak ada produk<?= $search !== '' ? ' yang cocok dengan "' . e($search) . '"' : '' ?>.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Produk</th><th>Kategori</th><th class="num">Harga</th><th class="num">Stok</th><th>Status</th><th class="actions-col">Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($result['items'] as $item): ?>
                        <?php $thumb = is_string($item['image'] ?? null) && $item['image'] !== '' ? $item['image'] : '/assets/img/placeholder.svg'; ?>
                        <tr>
                            <td>
                                <div class="table-product">
                                    <img src="<?= e($thumb) ?>" alt="" width="44" height="44">
                                    <div>
                                        <strong><?= e($item['name']) ?></strong><br>
                                        <span class="muted small"><?= e($item['sku']) ?> &middot; <?= e($item['slug']) ?></span>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($item['category_name'] ?? '-') ?></td>
                            <td class="num"><?= e(rupiah((int) $item['price'])) ?></td>
                            <td class="num"><?= (int) $item['stock'] ?></td>
                            <td><span class="badge <?= (int) $item['is_active'] === 1 ? 'badge-success' : 'badge-neutral' ?>"><?= (int) $item['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
                            <td class="actions-col">
                                <a class="btn btn-small" href="/admin/products/<?= (int) $item['id'] ?>/edit">Ubah</a>
                                <form method="post" action="/admin/products/<?= (int) $item['id'] ?>/delete" class="inline-form" data-confirm="Hapus produk ini? Produk yang pernah dipesan hanya akan dinonaktifkan.">
                                    <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                                    <button class="btn btn-small btn-danger-text" type="submit">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ((int) $result['pages'] > 1): ?>
            <nav class="pagination" aria-label="Halaman produk">
                <?php for ($p = 1; $p <= (int) $result['pages']; $p++): ?>
                    <?php $query = array_filter(['q' => $search, 'page' => $p > 1 ? $p : '']); ?>
                    <a class="page-link <?= $p === (int) $result['page'] ? 'is-active' : '' ?>" href="/admin/products<?= $query !== [] ? '?' . e(http_build_query($query)) : '' ?>"><?= $p ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
        <p class="muted small">Total: <?= (int) $result['total'] ?> produk.</p>
    <?php endif; ?>
</div>
