# Panduan Deployment & Rollback — Hostinger (`https://me.buildto.work`)

## 1. Alur Rilis Standar

```
Develop -> Validasi PHP 8.5 & Keamanan -> Uji Fungsi -> Commit & Push GitHub -> Deploy ke Hostinger -> Smoke Test di https://me.buildto.work
```

Jangan deploy perubahan yang belum lolos validasi. Jangan jalankan perintah destruktif (`DROP TABLE`, `TRUNCATE`, reset database) di production tanpa persetujuan pemilik project.

## 2. Alur Branch Git

- `main` — kode stabil/siap rilis.
- `develop` — integrasi fitur.
- `feature/<nama-fitur>` atau `fix/<nama-perbaikan>` — pengembangan terisolasi; merge ke `develop` setelah lolos uji; `develop` di-merge ke `main` saat rilis.

Pesan commit: ringkas dan jelas, contoh `feat: tambah pencarian produk`, `fix: placeholder pencarian pada native prepare`, `docs: panduan rollback`.

Repository: <https://github.com/jerisariansyah/btw-mini-ecommerce>. Autentikasi memakai SSH key atau Personal Access Token milik pemilik repository. Jangan pernah menaruh password/token di file proyek.

## 3. Keamanan Repository

**Dilarang masuk Git:** `.env`, kredensial database, secret key DOKU, API key RajaOngkir, password SMTP, kredensial/token Hostinger, private key SSH, file log, session, upload privat, dump database berisi data pelanggan. `.gitignore` sudah mengecualikan semuanya; `.env.example` hanya berisi key kosong.

Jika secret telanjur ter-commit: segera rotasi kredensial di penyedia terkait, lalu bersihkan histori (mis. `git filter-repo`) sebelum push ulang. Anggap secret lama sudah bocor.

Sebelum commit:
```bash
git status
git diff --cached --name-only
git grep -nE "DB_PASSWORD=.+|SECRET_KEY=.+|API_KEY=.+" -- ':!.env.example' ':!docs' ':!README.md' || true
```

## 4. Menyiapkan Hostinger

1. **PHP 8.5**: hPanel → Website `me.buildto.work` → PHP Configuration → PHP 8.5; aktifkan ekstensi wajib (lihat `docs/PHP-8.5-SETUP.md`).
2. **Database**: hPanel → Databases → MySQL. Catat nama database, user, password, host. Dari dalam hosting, `DB_HOST=localhost`. Database dan user di hPanel adalah sumber kebenaran.
3. **HTTPS**: aktifkan SSL di hPanel dan paksa HTTPS.
4. **Akses**: pilih salah satu metode resmi yang tersedia di paket Anda:
   - **SSH Access** (hPanel → Advanced → SSH Access): buat akun SSH, lalu `ssh -p 65002 uXXXXX@<host>`.
   - **Git deployment** (hPanel → Advanced → GIT): hubungkan repository GitHub `jerisariansyah/btw-mini-ecommerce`, branch `main`, folder tujuan.
   - **SFTP** (hPanel → Files → FTP Accounts): fallback jika SSH/Git tidak tersedia.
5. **Lokasi file & document root**:
   - Pilihan terbaik: unggah project ke folder di luar `public_html`, misalnya `/home/uXXXX/domains/me.buildto.work/app`, lalu arahkan document root domain ke `app/public`. Semua folder internal dan `.env` otomatis tidak dapat diakses browser.
   - Jika document root harus tetap `public_html` (atau root project): taruh isi project di root tersebut. `.htaccess` root memblokir `src/`, `config/`, `database/`, `routes/`, `views/`, `storage/`, `bin/`, `docs/`, `vendor/`, dotfiles (`.env`, `.git`), dan file sensitif (`.sql`, `.log`, `.md`, `composer.json`), lalu meneruskan request ke `public/`. Pastikan `mod_rewrite` dan `.htaccess` aktif (AllowOverride).
6. **Periksa isi document root sebelum deploy** agar file project lain tidak tertimpa:
   ```bash
   ls -la /home/uXXXX/domains/me.buildto.work/
   ls -la /home/uXXXX/domains/me.buildto.work/public_html/   # jika ada
   ```

## 5. Backup Sebelum Perubahan Besar

```bash
# Backup file aplikasi (kecuali cache/session)
tar -czf ~/backups/btw-app-$(date +%Y%m%d-%H%M).tar.gz -C /home/uXXXX/domains/me.buildto.work/app .

# Backup database (tanpa DROP, hanya dump)
mysqldump -h localhost -u u183849192_MinEcom -p u183849192_MinEcom > ~/backups/btw-db-$(date +%Y%m%d-%H%M).sql
```
Simpan backup di luar document root (folder `~/backups`). Jangan commit dump ke Git.

## 6. File `.env` di Server

Buat `.env` di root project di server (tidak ikut Git), permission `600`:

```ini
APP_NAME="BTW Mini Ecommerce"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://me.buildto.work
APP_TIMEZONE=Asia/Jakarta

DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=u183849192_MinEcom
DB_USERNAME=u183849192_MinEcom
DB_PASSWORD="<password database>"
DB_CHARSET=utf8mb4

SESSION_NAME=btw_session
SESSION_SECURE=true

DOKU_CLIENT_ID=
DOKU_SECRET_KEY=
DOKU_BASE_URL=https://api.doku.com
DOKU_PAYMENT_DUE_DATE=60

RAJAONGKIR_API_KEY=
RAJAONGKIR_BASE_URL=https://rajaongkir.komerce.id/api/v1
RAJAONGKIR_ORIGIN=
RAJAONGKIR_COURIERS=jne:sicepat:pos
SHIPPING_FALLBACK_ENABLED=true
SHIPPING_FALLBACK_COST=20000

UPLOAD_MAX_BYTES=2097152
```

`DOKU_BASE_URL` sandbox: `https://api-sandbox.doku.com` (jangan campur kredensial sandbox dengan URL produksi).

## 7. Permission Folder

```bash
cd /home/uXXXX/domains/me.buildto.work/app
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod 600 .env
chmod -R 775 storage public/uploads
chmod 775 bin/*.php
```

Folder yang harus writable: `storage/logs`, `storage/sessions`, `storage/cache`, `public/uploads` (beserta `public/uploads/products` yang dibuat otomatis saat upload pertama).

## 8. Migrasi Database

```bash
php bin/migrate.php status   # lihat migrasi yang sudah/belum diterapkan
php bin/migrate.php          # terapkan yang belum (CREATE TABLE IF NOT EXISTS, INSERT IGNORE)
```

- Migrasi berjalan maju saja dan idempoten; data eksisting tidak dihapus.
- Runner menolak `DROP TABLE`, `TRUNCATE`, `RENAME TABLE`, dan `DELETE` tanpa `WHERE`.
- Perubahan skema berikutnya: tambah file baru `database/migrations/YYYY_MM_DD_NNNNNN_deskripsi.sql`; jangan ubah file yang sudah diterapkan.
- Jika SSH tidak tersedia, jalankan migrasi lewat terminal hPanel atau minta penyedia menjalankan perintahnya; jangan pernah mengimpor dump yang berisi `DROP TABLE`/`CREATE DATABASE`.

## 9. Membuat Akun Admin

```bash
php bin/create-admin.php admin@example.com "PasswordKuat123" "Nama Admin"
```
Atau isi `ADMIN_EMAIL` dan `ADMIN_PASSWORD` sementara di `.env`, jalankan `php bin/create-admin.php`, lalu hapus kedua baris itu dari `.env`. Password minimal 10 karakter.

## 10. Membersihkan Cache

- OPcache: restart PHP (hPanel) atau `opcache_reset()`; tidak ada cache aplikasi berbasis file yang wajib dihapus.
- Log lama (opsional, di luar jam sibuk): `find storage/logs -name 'app-*.log' -mtime +30 -delete`.
- Session kedaluwarsa: `find storage/sessions -name 'sess_*' -mmin +120 -delete` (aplikasi juga membersihkan otomatis via GC).

## 11. Smoke Test Pasca-Deploy

```bash
php bin/smoke-test.php https://me.buildto.work
```
Script ini read-only: memeriksa halaman utama, katalog, login admin, aset lokal, endpoint AJAX, Friendly URL, header keamanan, halaman 404, dan bahwa path internal/sensitif terblokir. Lanjutkan dengan checklist manual di `docs/SMOKE-TEST.md`.

## 12. Rollback

**Rollback kode**
1. Identifikasi commit stabil terakhir: `git log --oneline -10`.
2. Di server: `git checkout <commit-stabil>` (Git deploy) atau unggah ulang arsip rilis sebelumnya lewat SFTP, lalu `find . -type d -exec chmod 755 {} \;` bila perlu.
3. Jangan menimpa `.env` dan `public/uploads/` saat unggah ulang (kecualikan dari arsip).

**Rollback database**
- Migrasi tidak menghapus data. Jika perubahan terakhir menambah tabel/kolom dan harus dibatalkan, lakukan perubahan manual terarah (`ALTER TABLE ... DROP COLUMN` hanya untuk kolom baru yang belum berisi data pelanggan) setelah backup dan persetujuan pemilik project.
- Untuk kerusakan data: hentikan sementara toko, restore dari `~/backups/btw-db-*.sql` menggunakan phpMyAdmin hPanel atau `mysql` CLI, lalu verifikasi dengan `php bin/smoke-test.php`.
- `DROP DATABASE` tidak boleh dijalankan di production.

**Setelah rollback:** jalankan `php bin/lint.php`, `php bin/check-php.php`, dan `php bin/smoke-test.php https://me.buildto.work`.

## 13. DOKU & RajaOngkir di Production

- DOKU Dashboard: Notification URL `https://me.buildto.work/payment/notification`, Redirect URL `https://me.buildto.work/payment/return`. Simpan kredensial hanya di `.env` server.
- RajaOngkir (Komerce): buat API key di dashboard, isi `RAJAONGKIR_API_KEY`, `RAJAONGKIR_ORIGIN` (ID tujuan asal), dan `RAJAONGKIR_COURIERS`.
- Verifikasi status di `/admin/settings` (nilai rahasia disamarkan).
