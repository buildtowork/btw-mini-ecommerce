<?php

/**
 * @var string $title
 * @var int $status
 * @var string $message
 */
?>
<section class="error-page">
    <p class="error-code"><?= (int) $status ?></p>
    <h1><?= e($title) ?></h1>
    <p><?= e($message) ?></p>
    <p><a class="btn btn-primary" href="/">Kembali ke Beranda</a></p>
</section>
