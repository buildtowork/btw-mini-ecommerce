<?php

/**
 * @var array{items: list<array<string, mixed>>, total: int, page: int, pages: int, per_page: int} $result
 * @var string $search
 * @var array<string, mixed>|null $category
 * @var list<array<string, mixed>> $categories
 */
$categorySlug = is_array($category) ? (string) $category['slug'] : '';
?>
<h1>Semua Produk</h1>

<form method="get" action="/products" class="search-row" role="search">
    <?php if ($categorySlug !== ''): ?>
        <input type="hidden" name="category" value="<?= e($categorySlug) ?>">
    <?php endif; ?>
    <input class="input" type="search" name="q" value="<?= e($search) ?>" placeholder="Cari produk atau SKU..." aria-label="Cari produk">
    <button class="btn btn-primary" type="submit">Cari</button>
</form>

<?php if ($categories !== []): ?>
<div class="chips">
    <?php $allQuery = $search !== '' ? '?q=' . rawurlencode($search) : ''; ?>
    <a class="chip <?= $category === null ? 'is-active' : '' ?>" href="/products<?= e($allQuery) ?>">Semua</a>
    <?php foreach ($categories as $cat): ?>
        <?php
        $catQuery = ['category' => (string) $cat['slug']];
        if ($search !== '') {
            $catQuery['q'] = $search;
        }
        $isActive = $category !== null && (int) $category['id'] === (int) $cat['id'];
        ?>
        <a class="chip <?= $isActive ? 'is-active' : '' ?>" href="/products?<?= e(http_build_query($catQuery)) ?>"><?= e($cat['name']) ?></a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<p class="muted"><?= (int) $result['total'] ?> produk ditemukan<?= $category !== null ? ' di kategori ' . e($category['name']) : '' ?><?= $search !== '' ? ' untuk "' . e($search) . '"' : '' ?>.</p>

<?php if ($result['items'] === []): ?>
    <div class="empty-state">
        <h2>Produk tidak ditemukan</h2>
        <p>Coba kata kunci lain atau pilih kategori yang berbeda.</p>
        <a class="btn btn-primary" href="/products">Lihat Semua Produk</a>
    </div>
<?php else: ?>
    <div class="product-grid">
        <?php foreach ($result['items'] as $product): ?>
            <?php $cardProduct = $product; require BASE_PATH . '/views/partials/product_card.php'; ?>
        <?php endforeach; ?>
    </div>

    <?php if ((int) $result['pages'] > 1): ?>
        <nav class="pagination" aria-label="Halaman produk">
            <?php for ($p = 1; $p <= (int) $result['pages']; $p++): ?>
                <?php
                $pageQuery = [];
                if ($search !== '') {
                    $pageQuery['q'] = $search;
                }
                if ($categorySlug !== '') {
                    $pageQuery['category'] = $categorySlug;
                }
                if ($p > 1) {
                    $pageQuery['page'] = $p;
                }
                ?>
                <a class="page-link <?= $p === (int) $result['page'] ? 'is-active' : '' ?>" href="/products<?= $pageQuery !== [] ? '?' . e(http_build_query($pageQuery)) : '' ?>"><?= $p ?></a>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
