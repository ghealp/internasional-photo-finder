# Graduation Photo Finder — Internasional Garment & Graduation Photo

Website untuk menemukan foto wisuda dengan upload selfie, melihat preview ber-watermark, lalu membeli file HD. Foto asli tetap di Google Drive. Pengenalan wajah memakai Amazon Rekognition. Pembayaran memakai Midtrans. Ongkir memakai KiriminAja.

Dokumen acuan:
- `docs/PROJECT.md` — spesifikasi, skema database, route.
- `docs/RULES.md` — aturan kode dan keamanan.
- `docs/STEPS.md` — urutan pengerjaan.
- `docs/DESIGN.md` — desain dan frontend.

## Teknologi

- PHP 8.1+ native (tanpa framework), MySQL/MariaDB (PDO), HTML + CSS Bootstrap + JavaScript biasa.
- Tanpa Node, npm, build step, Docker, atau Redis.
- Berjalan di hosting cPanel: web di `public_html/`, kode aplikasi di `genco_app/` (di luar `public_html`).

## Struktur folder

```
internasional/
├── docs/                     dokumen proyek
├── genco_app/                kode aplikasi (di luar public_html)
│   ├── app/
│   │   ├── Controllers/      controller publik, admin, webhook, download
│   │   ├── Models/           akses database
│   │   ├── Services/         integrasi eksternal dan logika bisnis
│   │   ├── Core/             Router, Database, View, Csrf, Auth, Env, Logger, RateLimiter
│   │   └── Views/            layout, public, admin, email
│   ├── config/               konfigurasi aplikasi (membaca .env)
│   ├── cron/                 worker.php, purge.php, backup.php
│   ├── database/             schema.sql, migrations/
│   ├── storage/              logs, tmp, backups (tidak di-commit)
│   ├── credentials/          kunci Google service account (tidak di-commit)
│   ├── vendor/               hasil composer install (tidak di-commit)
│   ├── .env                  rahasia (tidak di-commit)
│   ├── .env.example          contoh isi .env
│   └── composer.json
└── public_html/              document root
    ├── index.php             front controller (dibuat di Fase 1.2)
    ├── .htaccess             rewrite + blokir file sensitif (Fase 1.2)
    ├── assets/               css, js, fonts, img
    └── thumbs/               thumbnail ber-watermark (tidak di-commit)
```

## Kebutuhan lokal

- PHP 8.1+ dengan ekstensi `pdo_mysql`, `curl`, `mbstring`, `json`, `fileinfo`, `gd` (atau `imagick`), `openssl`.
- Composer.
- MySQL/MariaDB (XAMPP).

## Persiapan lokal

1. Masuk ke folder aplikasi:
   ```
   cd genco_app
   ```
2. Pasang dependensi:
   ```
   composer install
   ```
3. Salin `.env.example` menjadi `.env`, lalu isi nilai lokal (DB, kunci sandbox, dll).
4. Buat database dan jalankan `database/schema.sql` (dibuat di Fase 1.4).
5. Arahkan document root ke folder `public_html/`.

## Deploy ke cPanel

Panduan lengkap ada di `docs/DEPLOY.md`. Ringkasnya:

1. Unggah isi `genco_app/` ke `/home/USER/genco_app/` (di luar `public_html`) dan isi `public_html/` ke document root subdomain.
2. Jalankan `composer install --no-dev --optimize-autoloader` di lokal atau terminal cPanel, lalu unggah `vendor/` bila perlu.
3. Isi `.env` dengan nilai staging atau production (lihat `docs/DEPLOY.md` bagian 6).
4. Pastikan `storage/` dan `public_html/thumbs/` bisa ditulis.
5. Jalankan `database/schema.sql`, `database/migrations/002_design_fields.sql`, lalu `database/seed_admin.php`.

## Aturan penting

- Jangan commit `.env`, `vendor/`, `credentials/`, `storage/`, atau `public_html/thumbs/`.
- Harga selalu dihitung ulang di server.
- Selfie tidak pernah disimpan.
- Status pembayaran hanya berubah lewat webhook Midtrans yang tervalidasi.
