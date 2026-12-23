<?php

/**
 * @var string $content
 * @var string $appName
 * @var string $title
 * @var array<string, list<string>> $flashes
 * @var string $csrfToken
 * @var string $currentPath
 * @var array<string, mixed>|null $adminUser
 */

$pageTitle = isset($title) && $title !== '' ? $title . ' — Admin ' . $appName : 'Admin ' . $appName;
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e($csrfToken) ?>">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" href="/assets/img/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="admin-body">
<header class="admin-topbar">
    <div class="container admin-topbar-inner">
        <a class="brand brand-dark" href="/admin">
            <img src="/assets/img/logo.svg" alt="" width="30" height="30">
            <span>Admin</span>
        </a>
        <nav class="admin-nav" aria-label="Navigasi admin">
            <a href="/admin" class="<?= $currentPath === '/admin' ? 'is-active' : '' ?>">Dasbor</a>
            <a href="/admin/products" class="<?= str_starts_with($currentPath, '/admin/products') ? 'is-active' : '' ?>">Produk</a>
            <a href="/admin/orders" class="<?= str_starts_with($currentPath, '/admin/orders') ? 'is-active' : '' ?>">Pesanan</a>
            <a href="/admin/settings" class="<?= str_starts_with($currentPath, '/admin/settings') ? 'is-active' : '' ?>">Sistem</a>
            <a href="/" target="_blank" rel="noopener noreferrer">Lihat Toko</a>
        </nav>
        <div class="admin-user">
            <span class="admin-user-name"><?= e($adminUser['name'] ?? 'Admin') ?></span>
            <form method="post" action="/admin/logout" class="inline-form">
                <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
                <button type="submit" class="btn btn-small btn-ghost">Keluar</button>
            </form>
        </div>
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
<script src="/assets/js/app.js" defer></script>
</body>
</html>
