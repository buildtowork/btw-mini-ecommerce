<?php

/**
 * @var string $content
 * @var string $appName
 * @var string $title
 * @var int $cartCount
 * @var array<string, list<string>> $flashes
 * @var string $csrfToken
 * @var string $currentPath
 */

$pageTitle = isset($title) && $title !== '' ? $title . ' — ' . $appName : $appName;
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e($csrfToken) ?>">
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" href="/assets/img/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="/">
            <img src="/assets/img/logo.svg" alt="" width="34" height="34">
            <span><?= e($appName) ?></span>
        </a>
        <nav class="site-nav" aria-label="Navigasi utama">
            <a href="/" class="<?= $currentPath === '/' ? 'is-active' : '' ?>">Beranda</a>
            <a href="/products" class="<?= str_starts_with($currentPath, '/products') ? 'is-active' : '' ?>">Produk</a>
            <a href="/cart" class="cart-link <?= str_starts_with($currentPath, '/cart') ? 'is-active' : '' ?>">Keranjang <span class="cart-badge" data-cart-count><?= (int) $cartCount ?></span></a>
        </nav>
    </div>
</header>
<?php if ($flashes !== []): ?>
<div class="container flash-wrap" role="status" aria-live="polite">
    <?php foreach ($flashes as $type => $messages): ?>
        <?php foreach ($messages as $message): ?>
            <div class="flash flash-<?= e($type) ?>"><?= e($message) ?></div>
        <?php endforeach; ?>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<main class="container page">
    <?= $content ?>
</main>
<footer class="site-footer">
    <div class="container footer-inner">
        <p>&copy; <?= date('Y') ?> <?= e($appName) ?>. Dibuat oleh <a href="https://www.buildto.work/" rel="noopener noreferrer">Build To Work</a>.</p>
        <p class="muted">Pembayaran diproses dengan aman melalui DOKU.</p>
    </div>
</footer>
<script src="/assets/js/app.js" defer></script>
</body>
</html>
