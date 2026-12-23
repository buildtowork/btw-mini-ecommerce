# Checklist Smoke Test Pasca-Deploy

Jalankan setelah deploy ke `https://me.buildto.work` (atau staging). Uji otomatis bersifat read-only:

```bash
php bin/smoke-test.php https://me.buildto.work
```

Hasil yang diharapkan: `Result: PASS`.

## A. Platform & Keamanan

- [ ] `https://me.buildto.work` terbuka dengan HTTPS valid (gembok, tanpa peringatan campuran HTTP).
- [ ] `php -v` di server (SSH) menunjukkan `PHP 8.5.x`.
- [ ] `/admin/settings` (setelah login) menunjukkan versi PHP 8.5.x; semua ekstensi wajib hijau; `gd` atau `imagick` aktif.
- [ ] `/admin/settings` menunjukkan `APP_ENV=production`, `Mode debug: Nonaktif`.
- [ ] `https://me.buildto.work/.env` → 403/404, bukan isi konfigurasi.
- [ ] `https://me.buildto.work/config/config.php` → 403/404.
- [ ] `https://me.buildto.work/src/bootstrap.php` → 403/404.
- [ ] `https://me.buildto.work/storage/logs/` → 403/404.
- [ ] `https://me.buildto.work/composer.json`, `/README.md`, `/.git/config` → 403/404.
- [ ] `https://me.buildto.work/database/migrations/` → 403/404.
- [ ] Halaman 404 ramah (bukan stack trace / pesan debug).
- [ ] Response header memuat `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Content-Security-Policy`.

## B. Toko (Storefront)

- [ ] Beranda tampil rapi di desktop dan ponsel; CSS, JS, logo, dan gambar dimuat dari domain sendiri (tanpa CDN/font eksternal).
- [ ] `/products` menampilkan produk; pencarian `?q=...` berfungsi.
- [ ] Klik produk → Friendly URL `/products/{slug}` terbuka.
- [ ] "Tambah ke Keranjang" menambah badge keranjang tanpa reload (cek tab Network: request AJAX 200 JSON).
- [ ] `/cart` menampilkan item, jumlah, subtotal; ubah jumlah dan hapus berfungsi.
- [ ] `/checkout`: isi data penerima, ketik nama kota (min. 3 huruf) → saran kota muncul; pilih kurir → "Hitung Ongkos Kirim" menampilkan layanan dan tarif; total berubah sesuai pilihan.
- [ ] Tombol "Bayar Sekarang" aktif hanya jika DOKU sudah dikonfigurasi.

## C. Pembayaran DOKU (sandbox dulu, lalu production kecil)

- [ ] Checkout membuat order `pending` (terlihat di `/admin/orders`) dan mengarahkan ke halaman DOKU.
- [ ] Selesaikan pembayaran di DOKU (sandbox) → kembali ke `/payment/return` → halaman status pesanan menampilkan badge **Dibayar**.
- [ ] Webhook masuk ke `/payment/notification` (cek riwayat notifikasi di detail pesanan admin: "Tanda tangan valid").
- [ ] Stok produk berkurang tepat satu kali setelah dibayar.
- [ ] Notifikasi ganda tidak mengurangi stok dua kali.
- [ ] Tautan status pesanan `/order/{nomor}?token=...` terbuka; token salah → 404.

## D. Admin

- [ ] `/admin` tanpa login → redirect ke `/admin/login`.
- [ ] Login dengan akun admin berhasil; password salah menampilkan pesan error.
- [ ] Dasbor menampilkan statistik dan pesanan terbaru.
- [ ] Tambah produk dengan gambar JPG/PNG/WEBP → produk tampil di toko, gambar tampil dari `/uploads/products/...`.
- [ ] Upload file non-gambar (mis. `.php`/`.txt` diganti nama) ditolak dengan pesan format gambar.
- [ ] Ubah produk, hapus gambar, nonaktifkan produk berfungsi.
- [ ] Hapus produk yang pernah dipesan → hanya dinonaktifkan, riwayat pesanan tetap utuh.
- [ ] Ubah status pesanan mengikuti alur yang diizinkan (paid → processing → shipped → completed).
- [ ] Logout berhasil dan `/admin` kembali meminta login.

## E. Database & Log

- [ ] `php bin/check-php.php` → `Result: PASS`.
- [ ] `php bin/migrate.php status` → semua `[applied]`.
- [ ] `storage/logs/php-error.log` dan `storage/logs/app-*.log` tidak berisi `Fatal`, `Deprecated`, `Uncaught`, atau `WARNING` tak terduga.
- [ ] Data produk/pesanan lama masih ada setelah migrasi (bandingkan jumlah baris sebelum dan sesudah).
