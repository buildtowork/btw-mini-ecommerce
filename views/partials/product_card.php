<?php

/**
 * Product card partial.
 *
 * @var array<string, mixed> $cardProduct
 * @var string $csrfToken
 */

$cardImage = is_string($cardProduct['image'] ?? null) && $cardProduct['image'] !== ''
    ? $cardProduct['image']
    : '/assets/img/placeholder.svg';
$cardUrl = '/products/' . rawurlencode((string) $cardProduct['slug']);
$cardStock = (int) ($cardProduct['stock'] ?? 0);
?>
<article class="product-card">
    <a class="product-media" href="<?= e($cardUrl) ?>">
        <img src="<?= e($cardImage) ?>" alt="<?= e($cardProduct['name']) ?>" loading="lazy" width="400" height="300">
        <?php if ($cardStock <= 0): ?>
            <span class="badge badge-danger product-flag">Stok habis</span>
        <?php elseif ($cardStock <= 5): ?>
            <span class="badge badge-warning product-flag">Sisa <?= $cardStock ?></span>
        <?php endif; ?>
    </a>
    <div class="product-body">
        <?php if (!empty($cardProduct['category_name'])): ?>
            <p class="product-cat"><?= e($cardProduct['category_name']) ?></p>
        <?php endif; ?>
        <h3 class="product-name"><a href="<?= e($cardUrl) ?>"><?= e($cardProduct['name']) ?></a></h3>
        <p class="price"><?= e(rupiah((int) $cardProduct['price'])) ?></p>
        <?php if ($cardStock > 0): ?>
            <form method="post" action="/cart/add" data-cart-form>
                <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="product_id" value="<?= (int) $cardProduct['id'] ?>">
                <input type="hidden" name="qty" value="1">
                <button type="submit" class="btn btn-primary btn-block">Tambah ke Keranjang</button>
            </form>
        <?php else: ?>
            <button type="button" class="btn btn-disabled btn-block" disabled>Stok Habis</button>
        <?php endif; ?>
    </div>
</article>
