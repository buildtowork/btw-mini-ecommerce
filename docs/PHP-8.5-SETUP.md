# Panduan Konfigurasi PHP 8.5

Target runtime: **PHP 8.5.x** + MySQL/MariaDB + HTTPS. Aplikasi memakai `declare(strict_types=1)`, PSR-4 autoloading, dan tidak memakai fungsi/fitur yang dihapus atau deprecated di PHP 8.5 (tanpa cast non-standar, tanpa backtick, tanpa `curl_close`/`imagedestroy`).

## 1. Ekstensi Wajib

| Ekstensi | Kegunaan |
| --- | --- |
| `pdo`, `pdo_mysql` | Akses database MySQL/MariaDB |
| `curl`, `openssl` | Panggilan server-ke-server ke DOKU dan RajaOngkir (HTTPS) |
| `mbstring` | Validasi panjang teks dan potong string aman UTF-8 |
| `fileinfo` | Deteksi MIME file upload gambar |
| `json` | Payload DOKU/webhook |
| `xml` | Kebutuhan paket/ekosistem PHP |
| `zip` | Kebutuhan paket/arsip |
| `intl` | Transliterasi slug (`Transliterator`) |
| `gd` atau `imagick` | Pengolahan gambar (salah satu) |

Cek cepat: `php -m` lalu jalankan `php bin/check-php.php`.

## 2. `php.ini` — Development / Staging

```ini
; Versi: PHP 8.5
display_errors = On
display_startup_errors = On
error_reporting = E_ALL
log_errors = On
error_log = "/path/ke/project/storage/logs/php-error.log"

date.timezone = Asia/Jakarta
memory_limit = 256M
max_execution_time = 60
upload_max_filesize = 4M
post_max_size = 8M
max_file_uploads = 20
expose_php = Off

; Session
session.use_strict_mode = 1
session.use_only_cookies = 1
session.cookie_httponly = 1
session.cookie_samesite = "Lax"
session.gc_maxlifetime = 7200

; Opsional saat development
opcache.enable = 0
```

Catatan: `APP_DEBUG=true` hanya untuk development/staging (menampilkan pesan error di halaman). `UPLOAD_MAX_BYTES` di `.env` harus ≤ `upload_max_filesize` dan `post_max_size` > `upload_max_filesize`.

## 3. `php.ini` — Production

```ini
; Versi: PHP 8.5
display_errors = Off
display_startup_errors = Off
error_reporting = E_ALL
log_errors = On
log_errors_max_len = 0
error_log = "/home/uXXXX/domains/me.buildto.work/storage/logs/php-error.log"

date.timezone = Asia/Jakarta
memory_limit = 256M
max_execution_time = 60
upload_max_filesize = 4M
post_max_size = 8M
max_file_uploads = 20
expose_php = Off
allow_url_fopen = Off

; Session
session.use_strict_mode = 1
session.use_only_cookies = 1
session.cookie_httponly = 1
session.cookie_samesite = "Lax"
session.cookie_secure = 1
session.gc_maxlifetime = 7200

; OPcache (jika tersedia)
opcache.enable = 1
opcache.memory_consumption = 128
opcache.interned_strings_buffer = 16
opcache.max_accelerated_files = 10000
opcache.validate_timestamps = 1
opcache.revalidate_freq = 2
```

Catatan:
- Folder `storage/logs`, `storage/sessions`, `storage/cache`, dan `public/uploads` harus writable oleh user PHP.
- `display_errors = Off` dan `APP_DEBUG=false` wajib di production.
- Aplikasi juga memaksa `display_errors=0` saat `APP_DEBUG=false`.

## 4. Setelan di Hostinger (hPanel)

1. **PHP Configuration** → pilih **PHP 8.5** untuk domain `me.buildto.work`.
2. **PHP Extensions**: aktifkan `pdo_mysql`, `curl`, `openssl`, `mbstring`, `fileinfo`, `intl`, `zip`, `gd` (biasanya sudah aktif).
3. **PHP Options / php.ini**: samakan nilai penting dengan bagian Production di atas.
4. **SSL**: pastikan HTTPS aktif untuk `me.buildto.work` (hPanel → Security → SSL).
5. **Databases → MySQL**: database dan user sudah tersedia; gunakan `DB_HOST=localhost` dari dalam hosting.
6. **Document root**: arahkan ke folder `public/` bila tersedia di hPanel. Jika tidak bisa, gunakan `.htaccess` root yang sudah disiapkan (lihat `docs/DEPLOYMENT.md`).

## 5. Validasi Pra-Deploy (wajib)

```bash
php -v                      # pastikan PHP 8.5.x (CLI)
php -m                      # ekstensi wajib aktif
php bin/lint.php            # php -l ke seluruh file PHP
php bin/check-php.php       # kesiapan runtime, folder, konfigurasi, database
php bin/migrate.php status  # cek migrasi
```

Untuk runtime web server, buka `/admin/settings` setelah login: halaman menampilkan versi PHP aktif, status ekstensi, status DOKU/RajaOngkir, dan daftar migrasi.

Jangan menyatakan "PHP 8.5 ready" sebelum `php -v` di CLI dan web server benar-benar menunjukkan 8.5.x dan aplikasi lolos uji tanpa error/warning/deprecated.
