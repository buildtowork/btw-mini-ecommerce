<?php

/**
 * @var string $email
 * @var string|null $error
 * @var string $csrfToken
 */
?>
<div class="auth-card card">
    <img src="/assets/img/logo.svg" alt="" width="52" height="52">
    <h1>Masuk Admin</h1>
    <p class="muted">Kelola produk dan pesanan toko Anda.</p>
    <?php if ($error !== null && $error !== ''): ?>
        <div class="alert alert-error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" action="/admin/login" class="stack-form">
        <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">
        <div class="field">
            <label for="email">Email</label>
            <input class="input" id="email" name="email" type="email" required autocomplete="username" value="<?= e($email) ?>">
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input class="input" id="password" name="password" type="password" required autocomplete="current-password">
        </div>
        <button class="btn btn-primary btn-block" type="submit">Masuk</button>
    </form>
    <p class="muted small center"><a class="link" href="/">&larr; Kembali ke toko</a></p>
</div>
