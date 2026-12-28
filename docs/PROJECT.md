# PROJECT.md — Graduation Photo Finder

> Dokumen acuan utama proyek. Baca bersama `RULES.md` (aturan kode) dan `STEPS.md` (urutan pengerjaan).
> Bahasa: PHP 8.1+ native, MySQL, berjalan di **hosting cPanel** tanpa Node, Python, atau Docker.
> Desain dan frontend: lihat **`DESIGN.md`** (referensi tema Shelly + brand Internasional + konten website existing).

---

## 1. Ringkasan

Website tempat mahasiswa menemukan foto wisuda mereka dengan **upload selfie**, melihat preview ber-watermark, lalu membeli file HD. Foto asli tetap tersimpan di **Google Drive** fotografer. Pengenalan wajah dilakukan oleh **Amazon Rekognition** (API), jadi server cPanel tidak menjalankan AI.

Pembeli membayar satu transaksi **Midtrans** yang terdiri dari:

```
Total = harga foto (per foto / paket semua foto)
      + add-on opsional (cetak, bingkai)
      + ongkir (KiriminAja, hanya jika ada barang fisik)
```

Setelah pembayaran berhasil, **produksi dan pengiriman barang fisik diurus penuh oleh pemilik bisnis (Mitra)**. Website hanya mencatat pesanan dengan lengkap.

## 2. Ruang lingkup (harga Rp3,5 juta, satu kali pengerjaan)

### Termasuk
- Dashboard admin (1 akun)
- Buat event + hubungkan folder Google Drive (via service account)
- Sinkron daftar foto, indexing wajah (Rekognition), thumbnail ber-watermark
- Halaman mahasiswa: pilih event, consent, selfie, galeri hasil
- Pembelian: per foto atau paket semua foto
- Katalog add-on (cetak/bingkai) dengan harga, berat, dan ukuran
- Ongkir otomatis via KiriminAja
- Pembayaran Midtrans (Snap) + konfirmasi otomatis (webhook)
- Link download HD sementara (token)
- Daftar pesanan untuk diproses Mitra (+ export CSV)
- Pemasangan di hosting cPanel + panduan serah terima

### Tidak termasuk (jangan dikerjakan tanpa kesepakatan tertulis)
- Dashboard fotografer, laporan/grafik
- Desain kustom (pakai template Bootstrap)
- Fitur tambahan di luar daftar
- Biaya AWS, Midtrans, KiriminAja, hosting (dibayar Mitra langsung)

### Backlog (ide, belum disepakati)
- Mode event "gratis untuk mahasiswa" (kampus yang membayar)
- Pembuatan resi otomatis dan tracking pengiriman via API KiriminAja
- Login fotografer, multi-admin

> Aturan perubahan scope: semua permintaan baru dicatat di bagian Backlog, dinilai jamnya, lalu disetujui tertulis sebelum dikerjakan.

### Referensi desain dan website existing
- Tampilan mengikuti tema **Shelly** (layout, font Poppins, ukuran font), memakai **logo, warna, dan konten Internasional Garment & Graduation Photo** dari `https://www.internasional.co.id/`. Rinciannya ada di `DESIGN.md`.
- Website existing berjalan di WordPress + Elementor dengan toko online. Lokasi pemasangan aplikasi baru (disarankan subdomain, mis. `foto.internasional.co.id`) dan keputusan lain yang memengaruhi scope ada di `DESIGN.md` bagian 2. **Selesaikan keputusan itu sebelum Minggu 1.**

## 3. Peran pengguna

| Peran | Akses |
|---|---|
| **Pembeli (mahasiswa)** | Pilih event, selfie, lihat hasil, checkout, download |
| **Admin (Mitra)** | Kelola event, sinkron, produk add-on, pesanan, pengaturan |
| **Sistem (cron)** | Sinkron Drive, indexing foto, pembersihan data kedaluwarsa |

## 4. Stack teknologi

| Kebutuhan | Pilihan | Alasan |
|---|---|---|
| Bahasa | PHP 8.1+ (native, tanpa framework berat) | Didukung semua cPanel, mudah dipahami |
| Database | MySQL/MariaDB + PDO | Bawaan cPanel |
| Tampilan | HTML + CSS (Bootstrap) + JavaScript biasa; desain mengikuti `DESIGN.md` | Tanpa build step |
| Dependensi PHP | Composer: `google/apiclient`, `aws/aws-sdk-php`, `midtrans/midtrans-php`, `phpmailer/phpmailer`, `vlucas/phpdotenv` | Library resmi/stabil |
| Foto asli | Google Drive API (service account) | Foto tetap milik fotografer |
| Face recognition | Amazon Rekognition (collection per event) | Tidak perlu server AI |
| Gambar | Imagick (utama) atau GD (cadangan) | Resize dan watermark |
| Pembayaran | Midtrans Snap + webhook | Sudah dimiliki |
| Ongkir | KiriminAja API (baca dokumentasi terbaru, jangan menebak endpoint) | Sesuai kebutuhan klien |
| Background job | Cron cPanel menjalankan `cron/worker.php` | Tanpa Redis/Celery |

Persyaratan hosting (cek di MultiPHP Manager / MultiPHP INI Editor):
- PHP 8.1 atau lebih baru; ekstensi `pdo_mysql`, `curl`, `mbstring`, `json`, `fileinfo`, `gd` (dan `imagick` bila ada), `openssl`
- `memory_limit` minimal 256M untuk web; worker dijalankan dengan 512M
- Cron Jobs aktif (interval 1 menit lebih baik; 5 menit masih bisa)
- HTTPS aktif (AutoSSL)
- Ruang disk cukup untuk thumbnail (±2 GB per 20.000 foto)

## 5. Arsitektur

```mermaid
flowchart TD
    F[Fotografer] -->|upload foto| GD[Google Drive]
    GD -->|files.list / files.get| W[cron/worker.php]
    W --> DB[(MySQL: photos, faces)]
    W -->|resize + watermark| TH[Thumbnail publik]
    W -->|IndexFaces| REK[Amazon Rekognition]

    M[Mahasiswa] --> WEB[Website PHP]
    WEB -->|selfie, SearchFacesByImage| REK
    REK -->|ExternalImageId = photo id| WEB
    WEB --> GAL[Galeri preview ber-watermark]
    GAL --> CO[Checkout]
    CO -->|tarif| KA[KiriminAja]
    CO -->|Snap token| MT[Midtrans]
    MT -->|webhook| WEB
    WEB -->|token download| DL[Download HD]
    DL -->|stream| GD
    WEB --> ADM[Admin: daftar pesanan]
```

Keputusan penting:
1. **Foto asli tidak dipindahkan** ke hosting. Server hanya menyimpan ID file Drive, metadata, dan thumbnail ber-watermark.
2. **Selfie tidak disimpan.** Hanya diproses di memori lalu dibuang.
3. **Satu collection Rekognition per event** (`genco-event-{event_id}`), sehingga pencarian antar-event tidak tercampur.
4. **Hasil pencarian ditentukan oleh `ExternalImageId`** (`photo-{photos.id}`) yang dikirim saat indexing.
5. **Harga dihitung ulang di server** saat membuat pesanan. Angka dari browser tidak dipercaya.
6. **Status pembayaran hanya berubah lewat webhook Midtrans** yang tervalidasi.

## 6. Struktur folder di cPanel

Kode aplikasi diletakkan **di luar `public_html`** agar file sensitif tidak bisa diakses lewat browser.

```
/home/USER/genco_app/              <- di luar public_html
├── app/
│   ├── Controllers/               PublicController, SearchController, CheckoutController,
│   │                              WebhookController, DownloadController, Admin*Controller
│   ├── Models/                    Event, Photo, Order, Product, ...
│   ├── Services/                  DriveService, FaceService, ImageService, MidtransService,
│   │                              ShippingService, MailService, PricingService
│   ├── Core/                      Router, Database, View, Csrf, Auth, Env, Logger, RateLimiter
│   └── Views/                     layout.php, public/*.php, admin/*.php, email/*.php
├── config/                        app.php (membaca .env)
├── cron/                          worker.php, purge.php, backup.php
├── database/                      schema.sql, migrations/001_*.sql ...
├── storage/                       logs/, tmp/, backups/, worker.lock
├── credentials/                   google-service-account.json (chmod 600)
├── vendor/                        hasil composer install
├── .env                           rahasia (JANGAN di-commit)
└── composer.json

/home/USER/public_html/            <- document root domain
├── index.php                      front controller (require ../genco_app/app/bootstrap.php)
├── .htaccess                      rewrite ke index.php + blokir file sensitif
├── assets/                        css, js, gambar, watermark.png
└── thumbs/                        thumbnail ber-watermark (nama acak)
```

Jika domain memakai subdomain dengan document root khusus, folder `public_html` di atas boleh diganti `genco_app/public/`.

Catatan: di hosting yang sama sudah ada website WordPress pada `public_html`. Jangan menimpa file WordPress. Pasang aplikasi ini pada **subdomain** (document root sendiri di cPanel → Domains/Subdomains), kecuali klien memutuskan lain (lihat `DESIGN.md` bagian 2).

## 7. Konfigurasi `.env`

```ini
APP_ENV=production          # local | staging | production
APP_URL=https://domainanda.com
APP_DEBUG=false
APP_KEY=isi_string_acak_64_karakter

DB_HOST=localhost
DB_NAME=cpuser_genco
DB_USER=cpuser_genco
DB_PASS=...

GOOGLE_SA_FILE=/home/USER/genco_app/credentials/google-service-account.json

AWS_REGION=ap-southeast-1     # pastikan region mendukung Rekognition
AWS_KEY=...
AWS_SECRET=...
FACE_MATCH_THRESHOLD=90       # tuning saat uji
FACE_SEARCH_MAX=500

MIDTRANS_ENV=sandbox          # sandbox | production
MIDTRANS_SERVER_KEY=...
MIDTRANS_CLIENT_KEY=...

KIRIMINAJA_ENV=sandbox
KIRIMINAJA_API_KEY=...
SHIP_ORIGIN_DISTRICT_ID=...   # ID kecamatan asal pengiriman Mitra (dari API alamat KiriminAja)

MAIL_HOST=mail.domainanda.com
MAIL_PORT=587
MAIL_USER=noreply@domainanda.com
MAIL_PASS=...
MAIL_FROM_NAME="Nama Brand"
ADMIN_NOTIFY_EMAIL=owner@domainanda.com

SEARCH_RATE_LIMIT=5           # pencarian selfie per IP per 10 menit
DOWNLOAD_TOKEN_DAYS=7
DOWNLOAD_MAX_PER_ITEM=5
SEARCH_SESSION_HOURS=24
```

Sertakan juga `.env.example` (tanpa nilai rahasia) di repository.

## 8. Skema database (MySQL, InnoDB, utf8mb4)

Simpan sebagai `database/schema.sql`. Perubahan berikutnya lewat file `database/migrations/NNN_nama.sql`.

```sql
CREATE TABLE admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE events (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  university_name VARCHAR(150) NOT NULL,
  name VARCHAR(150) NOT NULL,
  slug VARCHAR(160) NOT NULL UNIQUE,
  event_date DATE NULL,
  drive_folder_id VARCHAR(100) NULL,
  rekognition_collection_id VARCHAR(100) NULL,
  status ENUM('draft','syncing','indexing','active','closed','archived') NOT NULL DEFAULT 'draft',
  sync_requested TINYINT(1) NOT NULL DEFAULT 0,
  last_synced_at DATETIME NULL,
  price_single INT UNSIGNED NOT NULL DEFAULT 0,      -- harga per foto (Rp)
  price_all INT UNSIGNED NULL,                       -- harga paket semua foto cocok (Rp), NULL = tidak ada
  retention_until DATE NULL,                         -- setelah tanggal ini data wajah dihapus
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE photos (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id INT UNSIGNED NOT NULL,
  drive_file_id VARCHAR(100) NOT NULL,
  file_name VARCHAR(255) NOT NULL,
  width INT UNSIGNED NULL,
  height INT UNSIGNED NULL,
  thumb_path VARCHAR(255) NULL,                      -- relatif terhadap /thumbs
  index_status ENUM('pending','processing','done','failed') NOT NULL DEFAULT 'pending',
  index_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  faces_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  error_message VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_event_file (event_id, drive_file_id),
  KEY idx_event_status (event_id, index_status),
  CONSTRAINT fk_photos_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE faces (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  photo_id BIGINT UNSIGNED NOT NULL,
  event_id INT UNSIGNED NOT NULL,
  rekognition_face_id VARCHAR(64) NOT NULL,
  confidence DECIMAL(5,2) NULL,
  bbox_json VARCHAR(255) NULL,
  KEY idx_photo (photo_id),
  KEY idx_event (event_id),
  CONSTRAINT fk_faces_photo FOREIGN KEY (photo_id) REFERENCES photos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE consents (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id INT UNSIGNED NOT NULL,
  consent_version VARCHAR(20) NOT NULL,
  ip_hash CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE search_sessions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  token CHAR(64) NOT NULL UNIQUE,
  event_id INT UNSIGNED NOT NULL,
  consent_id BIGINT UNSIGNED NULL,
  matched_json MEDIUMTEXT NOT NULL,                  -- [{"photo_id":1,"similarity":97.4}, ...]
  match_count INT UNSIGNED NOT NULL DEFAULT 0,
  ip_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE products (                              -- katalog add-on
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sku VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(150) NOT NULL,
  description VARCHAR(500) NULL,
  price INT UNSIGNED NOT NULL,
  weight_gram INT UNSIGNED NOT NULL,
  length_cm SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  width_cm SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  height_cm SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE event_products (                        -- harga/ketersediaan add-on per event
  event_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  price_override INT UNSIGNED NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (event_id, product_id),
  CONSTRAINT fk_ep_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
  CONSTRAINT fk_ep_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_code VARCHAR(40) NOT NULL UNIQUE,            -- dipakai sebagai order_id Midtrans
  public_token CHAR(32) NOT NULL,                    -- untuk halaman status pesanan
  event_id INT UNSIGNED NOT NULL,
  search_session_id BIGINT UNSIGNED NULL,
  buyer_name VARCHAR(120) NOT NULL,
  buyer_email VARCHAR(150) NOT NULL,
  buyer_phone VARCHAR(30) NOT NULL,
  status ENUM('pending_payment','paid','expired','cancelled','failed','refunded') NOT NULL DEFAULT 'pending_payment',
  subtotal INT UNSIGNED NOT NULL DEFAULT 0,          -- foto
  addon_total INT UNSIGNED NOT NULL DEFAULT 0,
  shipping_cost INT UNSIGNED NOT NULL DEFAULT 0,
  grand_total INT UNSIGNED NOT NULL DEFAULT 0,
  needs_shipping TINYINT(1) NOT NULL DEFAULT 0,
  ship_recipient VARCHAR(120) NULL,
  ship_phone VARCHAR(30) NULL,
  ship_address TEXT NULL,
  ship_postal VARCHAR(10) NULL,
  ship_district_id INT UNSIGNED NULL,
  ship_area_label VARCHAR(255) NULL,                 -- "Kecamatan, Kota, Provinsi"
  courier_code VARCHAR(40) NULL,
  courier_service VARCHAR(60) NULL,
  fulfillment_status ENUM('new','processing','shipped','done','cancelled') NOT NULL DEFAULT 'new',
  tracking_number VARCHAR(80) NULL,                  -- diisi manual oleh Mitra
  admin_note TEXT NULL,
  snap_token VARCHAR(100) NULL,
  paid_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_status (status),
  KEY idx_event (event_id),
  KEY idx_fulfillment (fulfillment_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE order_items (                           -- baris uang (dikirim ke Midtrans item_details)
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  item_type ENUM('photo','package_all','addon','shipping') NOT NULL,
  product_id INT UNSIGNED NULL,
  name VARCHAR(200) NOT NULL,
  unit_price INT UNSIGNED NOT NULL,
  qty INT UNSIGNED NOT NULL DEFAULT 1,
  line_total INT UNSIGNED NOT NULL,
  CONSTRAINT fk_oi_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE order_photos (                          -- foto yang dibeli (snapshot saat order dibuat)
  order_id BIGINT UNSIGNED NOT NULL,
  photo_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (order_id, photo_id),
  CONSTRAINT fk_op_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE payments (                              -- log notifikasi Midtrans
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  midtrans_transaction_id VARCHAR(80) NULL,
  payment_type VARCHAR(40) NULL,
  transaction_status VARCHAR(30) NOT NULL,
  fraud_status VARCHAR(30) NULL,
  gross_amount DECIMAL(12,2) NOT NULL,
  signature_valid TINYINT(1) NOT NULL,
  raw_payload MEDIUMTEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE download_tokens (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  photo_id BIGINT UNSIGNED NOT NULL,
  token CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  max_downloads TINYINT UNSIGNED NOT NULL DEFAULT 5,
  download_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE rate_limits (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  bucket VARCHAR(60) NOT NULL,
  key_hash CHAR(64) NOT NULL,
  hits INT UNSIGNED NOT NULL DEFAULT 1,
  window_start DATETIME NOT NULL,
  UNIQUE KEY uq_bucket_key (bucket, key_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE settings (
  `key` VARCHAR(60) NOT NULL PRIMARY KEY,
  `value` TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- Tambahan kolom/tabel untuk tampilan: lihat DESIGN.md bagian 9 (migrasi 002_design_fields.sql)
-- isi awal settings: watermark_text, consent_version, consent_text, privacy_url,
--                    ship_origin_label, ship_origin_postal, retention_default_days
```

## 9. Daftar halaman dan route

**Publik**

| Method | Path | Fungsi |
|---|---|---|
| GET | `/` | Daftar event aktif |
| GET | `/e/{slug}` | Halaman event: consent + upload selfie |
| POST | `/e/{slug}/search` | Proses selfie, buat `search_session`, redirect ke hasil |
| GET | `/r/{token}` | Galeri hasil (preview ber-watermark) |
| GET | `/checkout/{token}` | Pilih foto/paket, add-on, alamat bila perlu |
| GET | `/api/shipping/areas?q=` | Cari kecamatan (proxy ke KiriminAja, di-cache) |
| POST | `/api/shipping/rates` | Hitung ongkir (server-side) |
| POST | `/checkout/{token}` | Buat pesanan, hitung ulang harga, ambil Snap token |
| GET | `/pay/{order_code}` | Halaman bayar (memuat Snap) |
| POST | `/webhook/midtrans` | Notifikasi pembayaran (tanpa CSRF, wajib signature) |
| GET | `/order/{order_code}?t=...` | Status pesanan + link download |
| GET | `/download/{token}` | Stream foto HD dari Drive |
| GET | `/privasi`, `/terms`, `/refund` | Halaman kebijakan (isi disalin dari website existing + bagian data wajah) |
| GET | `/tentang-kami`, `/cara-pemesanan`, `/klien-kami`, `/produk`, `/faq`, `/kontak` | Halaman statis (lihat `DESIGN.md` bagian 6) |
| POST | `/newsletter` | Simpan email berlangganan |

**Admin** (semua butuh login)

| Path | Fungsi |
|---|---|
| `/admin/login`, `/admin/logout` | Autentikasi |
| `/admin` | Ringkasan: event aktif, pesanan baru |
| `/admin/events`, `/admin/events/new`, `/admin/events/{id}` | CRUD event, harga, folder Drive |
| `POST /admin/events/{id}/sync` | Minta sinkron + indexing |
| `GET /admin/events/{id}/progress` | JSON progres (pending/done/failed) |
| `/admin/products` | CRUD katalog add-on |
| `/admin/orders`, `/admin/orders/{id}` | Daftar dan detail pesanan, ubah status fulfillment + nomor resi |
| `/admin/orders/export.csv` | Export pesanan |
| `/admin/settings` | Watermark, alamat asal pengiriman, teks consent, retensi |

## 10. Alur utama

### 10.1 Sinkron dan indexing (cron)
1. Admin membuat event, mengisi `drive_folder_id`, menekan **Sinkron** (`sync_requested = 1`).
2. `worker.php` membuat collection Rekognition bila belum ada.
3. Worker membaca isi folder Drive (halaman demi halaman, termasuk subfolder) dan `INSERT IGNORE` ke `photos` dengan status `pending`.
4. Worker mengambil foto `pending` satu per satu (batch kecil per menit):
   download dari Drive → perkecil (maks 1600 px sisi panjang) → `IndexFaces` → simpan `faces` → buat thumbnail ber-watermark → status `done`.
5. Kegagalan dicatat di `error_message`, `index_attempts` bertambah; setelah 3 kali gagal status `failed`.
6. Bila tidak ada lagi `pending`, event berstatus `active`.

### 10.2 Pencarian selfie
1. Mahasiswa mencentang **consent** (versi consent dicatat).
2. Upload selfie → validasi (jenis, ukuran, rate limit) → proses di memori.
3. `SearchFacesByImage` pada collection event → kumpulkan `ExternalImageId` unik + `Similarity`.
4. Simpan `search_sessions` (kedaluwarsa 24 jam) dan redirect ke `/r/{token}`.
5. Galeri hanya menampilkan thumbnail ber-watermark. Selfie dibuang.

### 10.3 Checkout dan pembayaran
1. Pembeli memilih foto atau paket semua foto, menambah add-on (opsional).
2. Jika ada add-on fisik: isi alamat, pilih kecamatan (ID KiriminAja), server menghitung ongkir dari total berat/ukuran, pembeli memilih kurir.
3. Server membuat `orders` + `order_items` + `order_photos`, menghitung ulang semua harga, memanggil `Snap::getSnapToken`.
4. Pembeli membayar lewat Snap. **Status sukses di browser tidak dipercaya.**
5. Midtrans memanggil `/webhook/midtrans` → validasi signature → ubah status → bila `paid`: buat `download_tokens`, kirim email ke pembeli dan Mitra.

### 10.4 Download
`/download/{token}` mengecek token (belum kedaluwarsa, kuota belum habis) → mengambil file dari Drive lewat service account → men-stream ke browser. URL Drive tidak pernah tampil ke pembeli.

### 10.5 Pembersihan data (cron harian)
- Hapus `search_sessions` kedaluwarsa.
- Untuk event dengan `retention_until` terlewat: `DeleteCollection` di Rekognition, hapus baris `faces`, status event `archived`.
- Hapus file `storage/tmp` lama.

## 11. Layanan eksternal dan biaya (dibayar Mitra)

| Layanan | Dipakai untuk | Pola biaya |
|---|---|---|
| Amazon Rekognition | IndexFaces (sekali per foto), SearchFacesByImage (tiap selfie), penyimpanan data wajah | Per panggilan + kecil per bulan |
| Midtrans | Pembayaran | Potongan per transaksi berhasil |
| KiriminAja | Tarif ongkir (dan resi bila dibuat manual lewat dashboard mereka) | Sesuai penggunaan layanan kurir |
| Hosting + domain | Menjalankan website | Perpanjangan tahunan/bulanan |
| Google Drive | Penyimpanan foto asli | Kuota akun fotografer |

## 12. Glosarium status

- **orders.status**: `pending_payment` → `paid` | `expired` | `cancelled` | `failed` | `refunded`
- **orders.fulfillment_status** (diurus Mitra): `new` → `processing` → `shipped` → `done` (atau `cancelled`)
- **photos.index_status**: `pending` → `processing` → `done` | `failed`
- **events.status**: `draft` → `syncing`/`indexing` → `active` → `closed` → `archived`
