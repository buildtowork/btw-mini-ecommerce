<?php

/**
 * @var bool $dokuConfigured
 * @var string $dokuBaseUrl
 * @var string $dokuClientIdMasked
 * @var int $dokuDueDate
 * @var bool $shippingConfigured
 * @var string $shippingBaseUrl
 * @var string $shippingOrigin
 * @var list<string> $shippingCouriers
 * @var bool $fallbackEnabled
 * @var int $fallbackCost
 * @var string $phpVersion
 * @var string $appEnv
 * @var bool $appDebug
 * @var string $appUrl
 * @var array<string, bool> $extensions
 * @var list<array<string, mixed>> $migrations
 * @var int $uploadMaxBytes
 * @var string $serverTime
 */
$hasImageLibrary = ($extensions['gd'] ?? false) || ($extensions['imagick'] ?? false);
$baseUrl = $appUrl !== '' ? $appUrl : 'https://me.buildto.work';
?>
<div class="page-head">
    <h1>Pengaturan &amp; Status Sistem</h1>
</div>
<p class="muted">Kredensial rahasia hanya disimpan di file <code>.env</code> pada server dan tidak pernah ditampilkan penuh di halaman ini.</p>

<div class="admin-grid">
    <section class="card">
        <h2>Aplikasi</h2>
        <dl class="summary-list summary-list-plain">
            <div><dt>Lingkungan</dt><dd><span class="badge <?= $appEnv === 'production' ? 'badge-success' : 'badge-warning' ?>"><?= e($appEnv) ?></span></dd></div>
            <div><dt>Mode debug</dt><dd><span class="badge <?= $appDebug ? 'badge-danger' : 'badge-success' ?>"><?= $appDebug ? 'Aktif (matikan di production)' : 'Nonaktif' ?></span></dd></div>
            <div><dt>URL aplikasi</dt><dd><?= e($appUrl !== '' ? $appUrl : '(APP_URL belum diisi)') ?></dd></div>
            <div><dt>Versi PHP</dt><dd><?= e($phpVersion) ?></dd></div>
            <div><dt>Waktu server</dt><dd><?= e($serverTime) ?></dd></div>
            <div><dt>Batas upload</dt><dd><?= e((string) round($uploadMaxBytes / 1048576, 1)) ?> MB</dd></div>
        </dl>
    </section>

    <section class="card">
        <h2>Pembayaran DOKU</h2>
        <dl class="summary-list summary-list-plain">
            <div><dt>Status</dt><dd><span class="badge <?= $dokuConfigured ? 'badge-success' : 'badge-danger' ?>"><?= $dokuConfigured ? 'Terkonfigurasi' : 'Belum dikonfigurasi' ?></span></dd></div>
            <div><dt>Client ID</dt><dd><?= e($dokuClientIdMasked !== '' ? $dokuClientIdMasked : '-') ?></dd></div>
            <div><dt>Base URL API</dt><dd><?= e($dokuBaseUrl) ?></dd></div>
            <div><dt>Batas pembayaran</dt><dd><?= $dokuDueDate ?> menit</dd></div>
        </dl>
        <h3>URL untuk Dashboard DOKU</h3>
        <dl class="summary-list summary-list-plain">
            <div><dt>Notification URL</dt><dd><code><?= e($baseUrl) ?>/payment/notification</code></dd></div>
            <div><dt>Redirect URL</dt><dd><code><?= e($baseUrl) ?>/payment/return</code></dd></div>
        </dl>
        <p class="muted small">Isi <code>DOKU_CLIENT_ID</code>, <code>DOKU_SECRET_KEY</code>, dan <code>DOKU_BASE_URL</code> di <code>.env</code> server.</p>
    </section>

    <section class="card">
        <h2>Pengiriman RajaOngkir</h2>
        <dl class="summary-list summary-list-plain">
            <div><dt>Status</dt><dd><span class="badge <?= $shippingConfigured ? 'badge-success' : 'badge-warning' ?>"><?= $shippingConfigured ? 'Terkonfigurasi' : 'Belum dikonfigurasi' ?></span></dd></div>
            <div><dt>Base URL API</dt><dd><?= e($shippingBaseUrl) ?></dd></div>
            <div><dt>ID asal pengiriman</dt><dd><?= e($shippingOrigin !== '' ? $shippingOrigin : '-') ?></dd></div>
            <div><dt>Kurir aktif</dt><dd><?= e($shippingCouriers !== [] ? strtoupper(implode(', ', $shippingCouriers)) : '-') ?></dd></div>
            <div><dt>Tarif tetap (fallback)</dt><dd><?= $fallbackEnabled ? 'Aktif &mdash; ' . e(rupiah($fallbackCost)) : 'Nonaktif' ?></dd></div>
        </dl>
        <p class="muted small">Isi <code>RAJAONGKIR_API_KEY</code> dan <code>RAJAONGKIR_ORIGIN</code> di <code>.env</code> server.</p>
    </section>

    <section class="card">
        <h2>Ekstensi PHP</h2>
        <ul class="extension-list">
            <?php foreach ($extensions as $extension => $loaded): ?>
                <li>
                    <span><?= e($extension) ?></span>
                    <?php if ($extension === 'gd' || $extension === 'imagick'): ?>
                        <span class="badge <?= $hasImageLibrary ? 'badge-success' : 'badge-danger' ?>"><?= $loaded ? 'Aktif' : ($hasImageLibrary ? 'Tidak wajib' : 'Perlu salah satu') ?></span>
                    <?php else: ?>
                        <span class="badge <?= $loaded ? 'badge-success' : 'badge-danger' ?>"><?= $loaded ? 'Aktif' : 'Tidak aktif' ?></span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>

<section class="card">
    <h2>Migrasi Database</h2>
    <?php if ($migrations === []): ?>
        <p class="muted">Belum ada migrasi yang tercatat.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>File Migrasi</th><th>Diterapkan</th></tr></thead>
                <tbody>
                    <?php foreach ($migrations as $migration): ?>
                        <tr>
                            <td><code><?= e($migration['migration']) ?></code></td>
                            <td><?= e(date('d/m/Y H:i', strtotime((string) $migration['applied_at']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
