# DEPLOY.md — Panduan Deploy Staging

Panduan singkat deploy pertama ke **staging** (subdomain cPanel). Jalankan berurutan.
Untuk production, ulangi dengan kunci production dan `APP_ENV=production`.

## 1. Prasyarat

- Akses cPanel (PHP ≥ 8.1, ekstensi `pdo_mysql`, `curl`, `mbstring`, `json`, `fileinfo`, `gd`/`imagick`, `openssl`).
- Subdomain staging dengan document root sendiri, mis. `staging.domainanda.com` → `/home/USER/public_html_staging`.
- Database MySQL + user database di cPanel.
- HTTPS aktif (AutoSSL).

## 2. Unggah kode

Struktur di server:

```
/home/USER/genco_app/            <- kode aplikasi (di luar document root)
/home/USER/public_html_staging/  <- isi folder public_html/ repo
```

Pilihan unggah:
- **Git Version Control cPanel**: clone repo, lalu arahkan document root ke subfolder `public_html`.
- **ZIP/FTP**: unggah isi `genco_app/` (tanpa `vendor/`, `.env`, `storage/*`) dan isi `public_html/` (tanpa `thumbs/*` selain `.htaccess`).

Penting: jangan menimpa folder WordPress di `public_html` lama. Pakai subdomain.

## 3. Dependensi

Jalankan di terminal cPanel (di `/home/USER/genco_app`) atau di lokal lalu unggah `vendor/`:

```
composer install --no-dev --optimize-autoloader
```

## 4. Database

1. Buat database dan user di cPanel (MySQL Databases), lalu beri user akses penuh ke database.
2. Dari phpMyAdmin atau terminal, jalankan berurutan:
   - `database/schema.sql`
   - `database/migrations/002_design_fields.sql`
3. Buat akun admin pertama (lewati argumen sandi agar diminta tanpa ditampilkan):
   ```
   php database/seed_admin.php "Nama Admin" admin@domainanda.com
   ```

## 5. Folder yang bisa ditulis

Pastikan bisa ditulis proses PHP (izin 755 atau 775, pemilik user cPanel):

- `genco_app/storage/` (`logs/`, `tmp/`, `backups/`)
- `public_html_staging/thumbs/`

`storage/` dan `public_html/thumbs/` sudah berisi `.htaccess`/`.gitkeep`; jangan dihapus.
Folder `credentials/` (kunci Google) memakai izin 600.

## 6. Isi `.env` staging

Salin `genco_app/.env.example` menjadi `genco_app/.env`, lalu isi:

```ini
APP_ENV=staging
APP_URL=https://staging.domainanda.com
APP_DEBUG=false
APP_KEY=<64 karakter acak>

DB_HOST=localhost
DB_NAME=cpuser_genco_staging
DB_USER=cpuser_genco
DB_PASS=<sandi database>

GOOGLE_SA_FILE=/home/USER/genco_app/credentials/google-service-account.json

AWS_REGION=ap-southeast-1
AWS_KEY=<kunci IAM staging>
AWS_SECRET=<rahasia IAM staging>

MIDTRANS_ENV=sandbox
MIDTRANS_SERVER_KEY=<server key sandbox>
MIDTRANS_CLIENT_KEY=<client key sandbox>

KIRIMINAJA_ENV=sandbox
KIRIMINAJA_API_KEY=<kunci sandbox>
SHIP_ORIGIN_DISTRICT_ID=

MAIL_HOST=mail.domainanda.com
MAIL_PORT=587
MAIL_USER=noreply@domainanda.com
MAIL_PASS=<sandi email>
MAIL_FROM_NAME="Internasional Garment & Graduation Photo"
ADMIN_NOTIFY_EMAIL=owner@domainanda.com
```

Buat `APP_KEY` acak, mis.:
```
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Jangan memakai kunci production di staging. `.env` tidak boleh di-commit.

## 7. Uji setelah deploy

1. Buka `https://staging.domainanda.com/admin/login` → halaman masuk tampil.
2. Login dengan akun admin hasil `seed_admin.php` → diarahkan ke `/admin`.
3. Buka `https://staging.domainanda.com/.env` → **harus ditolak (403/404)**.
4. Buka `https://staging.domainanda.com/tidak-ada` → halaman 404 dengan layout.
5. Cek log: `genco_app/storage/logs/app-YYYY-MM-DD.log`. Tidak boleh ada error.
6. Cek HTTPS aktif dan `APP_DEBUG=false` (tidak ada detail error di browser).

## 8. Setelah staging lolos

- Perbarui `docs/STEPS.md` (centang 1.4 item 1 dan 1.7).
- Untuk production nanti: ganti kunci Midtrans/KiriminAja/AWS ke production, set `APP_ENV=production`, daftarkan webhook Midtrans, dan pasang cron.
