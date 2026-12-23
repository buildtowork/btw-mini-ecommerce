# BTW Mini Ecommerce

Toko online mini berbasis **PHP 8.5**, **MySQL/MariaDB**, dengan pembayaran **DOKU Checkout (Jokul)** dan ongkos kirim **RajaOngkir (Komerce)**.

- **Author:** [Build To Work](https://www.buildto.work/)
- **Repository:** <https://github.com/jerisariansyah/btw-mini-ecommerce>
- **Target live:** <https://me.buildto.work>
- **Runtime target:** PHP 8.5.x + MySQL + HTTPS

## Fitur

**Toko (storefront)**
- Beranda dengan produk terbaru dan kategori.
- Daftar produk dengan pencarian, filter kategori, dan paginasi.
- Halaman detail produk dengan Friendly URL (`/products/{slug}`).
- Keranjang belanja berbasis session dengan pembaruan stok dan harga dari database.
- Checkout dengan ongkos kirim real-time RajaOngkir (pencarian kota via AJAX, tarif tetap sebagai fallback).
- Pembayaran DOKU Checkout: redirect ke halaman bayar DOKU, halaman kembali (`/payment/return`), dan webhook terverifikasi HMAC (`/payment/notification`).
- Halaman status pesanan dengan token akses acak (`/order/{nomor}?token=...`).
- Seluruh aset (CSS, JS, gambar, ikon) lokal; tanpa CDN atau font eksternal.

**Admin (`/admin`)**
- Login admin dengan password hash dan pembatasan percobaan login.
- Dasbor: statistik pesanan, pendapatan dibayar, stok menipis, pesanan terbaru.
- Kelola produk: tambah, ubah, hapus/nonaktifkan, upload gambar (JPG/PNG/WEBP, validasi MIME + ukuran).
- Kelola pesanan: filter status, pencarian, detail, ubah status dengan aturan transisi.
- Halaman status sistem: status konfigurasi DOKU/RajaOngkir (nilai rahasia disamarkan), ekstensi PHP, migrasi database.

**Keamanan**
- PDO prepared statements, `declare(strict_types=1)`, PSR-4 autoloading.
- CSRF token untuk semua form dan request AJAX (`_token` / `X-CSRF-Token`).
- Cookie session `HttpOnly`, `SameSite=Lax`, `Secure` di HTTPS, regenerasi ID saat login.
- Escape output HTML dengan helper `e()`; security header (CSP tanpa inline script/style, `X-Frame-Options: DENY`, `nosniff`).
- Upload gambar: cek ukuran, MIME (`finfo`), header gambar (`getimagesize`), nama acak; folder upload tidak mengeksekusi script.
- Direktori internal (`src/`, `config/`, `database/`, `routes/`, `views/`, `storage/`, `bin/`, `vendor/`) dan file sensitif (`.env`, `.git`, `*.sql`, log) diblokir dari browser.
- Migrasi database menolak `DROP TABLE`, `TRUNCATE`, `RENAME TABLE`, dan `DELETE` tanpa `WHERE`.

## Kebutuhan Sistem

- PHP **8.5.x** (CLI dan web server)
- Ekstensi: `pdo`, `pdo_mysql`, `curl`, `openssl`, `mbstring`, `fileinfo`, `json`, `xml`, `zip`, `intl`, serta `gd` atau `imagick`
- MySQL 8.x atau MariaDB 10.6+
- Web server dengan `mod_rewrite` (Apache/LiteSpeed di Hostinger) untuk Friendly URL

Tidak ada paket pihak ketiga yang wajib dipasang: autoloader PSR-4 bawaan ada di `src/autoload.php`. `composer.json` disediakan untuk kompatibilitas (`composer install` opsional; `vendor/autoload.php` otomatis dipakai jika ada).

## Struktur Folder

```
public/            Document root: index.php, router.php (dev), assets/, uploads/, .htaccess
src/               Kode aplikasi (namespace Btw\Ecommerce\)
  Controller/      Controller toko dan Admin/
  Service/         CartService, CheckoutService, DokuService, RajaOngkirService, UploadService, AuthService
  Repository/      Akses database (PDO)
  Http/            Router, HttpClient, Middleware/
  Database/        Connection, Migrator
  Support/         Env, Config, Session, Csrf, View, Request, Response, Logger, Container
config/            config.php (membaca .env)
routes/            web.php (tabel rute)
views/             Template PHP (layouts, pages, admin, partials)
database/migrations/  File SQL migrasi (berurutan)
bin/               Script CLI: migrate, create-admin, lint, check-php, smoke-test
storage/           logs/, sessions/, cache/ (writable, tidak untuk web)
docs/              Panduan PHP 8.5, deployment, smoke test
.env.example       Template environment
.htaccess          Proteksi root jika document root bukan public/
```

## Setup Lokal

```bash
cp .env.example .env
# isi DB_*, APP_URL, APP_ENV=local, APP_DEBUG=true, SESSION_SECURE=false untuk HTTP lokal
php bin/migrate.php          # buat tabel + katalog demo
php bin/create-admin.php admin@example.com "PasswordKuat123" "Admin"
php -S 127.0.0.1:8080 -t public public/router.php
```

Buka <http://127.0.0.1:8080>. Admin di <http://127.0.0.1:8080/admin>.

## Konfigurasi `.env`

| Key | Keterangan |
| --- | --- |
| `APP_ENV`, `APP_DEBUG` | `production` + `false` di server. `local` + `true` saat pengembangan. |
| `APP_URL` | `https://me.buildto.work` |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Database MySQL. Di Hostinger gunakan `DB_HOST=localhost`. |
| `SESSION_SECURE` | `true` di HTTPS. |
| `DOKU_CLIENT_ID`, `DOKU_SECRET_KEY`, `DOKU_BASE_URL` | Kredensial DOKU Checkout. Sandbox: `https://api-sandbox.doku.com`, produksi: `https://api.doku.com`. |
| `RAJAONGKIR_API_KEY`, `RAJAONGKIR_BASE_URL`, `RAJAONGKIR_ORIGIN` | Kredensial RajaOngkir (Komerce) dan ID asal pengiriman. |
| `RAJAONGKIR_COURIERS` | Daftar kurir dipisah titik dua, mis. `jne:sicepat:pos`. |
| `SHIPPING_FALLBACK_ENABLED`, `SHIPPING_FALLBACK_COST` | Tarif tetap saat RajaOngkir gagal/belum diatur. |
| `UPLOAD_MAX_BYTES` | Batas ukuran gambar produk (default 2 MB). |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | Hanya untuk `php bin/create-admin.php` tanpa argumen. Hapus setelah admin dibuat. |

## Integrasi DOKU

1. Isi `DOKU_CLIENT_ID`, `DOKU_SECRET_KEY`, `DOKU_BASE_URL` di `.env` server.
2. Di Dashboard DOKU, atur:
   - **Notification URL:** `https://me.buildto.work/payment/notification`
   - **Redirect URL:** `https://me.buildto.work/payment/return`
3. Order memakai `order_number` sebagai `invoice_number` DOKU.
4. Status pesanan menjadi `paid` setelah webhook `SUCCESS` dengan nominal yang cocok, atau setelah halaman kembali memeriksa status ke API DOKU.
5. Stok produk dikurangi tepat satu kali saat pembayaran berhasil (idempoten).

## Integrasi RajaOngkir

1. Isi `RAJAONGKIR_API_KEY` dan `RAJAONGKIR_ORIGIN` di `.env` server.
2. Berat total pesanan dihitung dari berat produk x jumlah; maksimal 30 kg per pesanan.
3. Jika API gagal atau belum diatur dan `SHIPPING_FALLBACK_ENABLED=true`, checkout memakai tarif tetap `SHIPPING_FALLBACK_COST`.

## Perintah Penting

```bash
php bin/lint.php              # syntax check semua file PHP (php -l)
php bin/check-php.php         # cek PHP 8.5, ekstensi, permission, konfigurasi, database
php bin/migrate.php status    # lihat status migrasi
php bin/migrate.php           # terapkan migrasi yang belum jalan (aman untuk data eksisting)
php bin/create-admin.php ...  # buat/reset akun admin
php bin/smoke-test.php https://me.buildto.work   # smoke test read-only pasca-deploy
```

## Alur Branch GitHub

- `main` — kode stabil siap rilis.
- `develop` — integrasi fitur sebelum rilis.
- `feature/<nama>` atau `fix/<nama>` — pengembangan terisolasi, di-merge ke `develop` setelah lolos validasi.

Jangan pernah commit `.env`, kredensial database, secret DOKU, API key RajaOngkir, password SMTP, token Hostinger, log, session, upload privat, atau dump database.

## Deployment & Operasional

Panduan lengkap ada di:

- [docs/PHP-8.5-SETUP.md](docs/PHP-8.5-SETUP.md) — ekstensi, `php.ini` development vs production, OPcache, setelan Hostinger.
- [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) — alur rilis GitHub → Hostinger, `.env` server, permission, migrasi, rollback, aturan anti-destruktif.
- [docs/SMOKE-TEST.md](docs/SMOKE-TEST.md) — checklist smoke test pasca-deploy.
