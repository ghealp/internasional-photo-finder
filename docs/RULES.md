# RULES.md — Aturan Pengembangan Graduation Photo Finder

> Aturan ini wajib dipatuhi oleh semua yang menulis kode di proyek ini (termasuk bila memakai asisten AI).
> Tujuan: kode **mudah dipahami**, **aman**, dan **berjalan stabil di hosting cPanel**.
> Rujukan: `PROJECT.md` (spesifikasi) dan `STEPS.md` (urutan kerja).

---

## 0. Aturan emas

1. **Sederhana dulu.** Pilih solusi paling mudah dibaca, bukan yang paling "canggih".
2. **Jangan keluar dari scope.** Kerjakan hanya yang tertulis di `PROJECT.md` bagian "Termasuk". Hal lain masuk Backlog.
3. **Jangan menebak API pihak ketiga.** Untuk Google Drive, Rekognition, Midtrans, dan KiriminAja: baca dokumentasi resmi terbaru sebelum menulis kode dan uji di sandbox.
4. **Uang dan data pribadi diperlakukan paling hati-hati.** Harga selalu dihitung di server, rahasia tidak pernah masuk repository, selfie tidak disimpan.
5. **Satu langkah, satu hasil yang bisa diuji.** Jangan menumpuk banyak perubahan tanpa mengujinya.

## 1. Bahasa dan teknologi

- PHP **8.1+**, `declare(strict_types=1);` di setiap file PHP.
- Tanpa framework berat. Cukup struktur `Controllers / Models / Services / Views` seperti di `PROJECT.md`.
- Database: MySQL lewat **PDO** saja.
- Frontend: HTML + CSS (Bootstrap, versi sesuai keputusan di `DESIGN.md`) + JavaScript biasa. **Tanpa Node/npm/build step.**
- Dependensi dikelola Composer. Tambah library baru hanya bila benar-benar perlu dan catat alasannya di `STEPS.md` (bagian Catatan).
- Tidak ada fitur yang memerlukan daemon, Docker, Redis, atau Python di server.

## 2. Gaya kode

| Hal | Aturan |
|---|---|
| Standar | PSR-12 secara umum (indentasi 4 spasi, kurung kurawal konsisten) |
| Namespace | `App\...` dengan autoload PSR-4 (`app/`) |
| Kelas | `PascalCase`, satu kelas satu file (`EventController.php`) |
| Method/variabel | `camelCase` |
| Tabel/kolom DB | `snake_case`, tabel jamak (`orders`), kolom jelas (`created_at`) |
| Konstanta/env | `UPPER_SNAKE_CASE` |
| Komentar | Bahasa Indonesia, jelaskan **kenapa**, bukan **apa** |
| Panjang fungsi | Usahakan di bawah 40 baris; pecah bila lebih |
| Tipe | Beri type hint pada parameter dan return |
| Magic | Hindari `extract()`, `eval()`, variabel dinamis, `global` |

Contoh benar:

```php
<?php
declare(strict_types=1);

namespace App\Services;

final class PricingService
{
    /** Hitung total foto. Harga paket dipakai jika lebih murah dari satuan. */
    public function photosTotal(int $count, int $priceSingle, ?int $priceAll, bool $buyAll): int
    {
        if ($buyAll && $priceAll !== null) {
            return $priceAll;
        }
        return $count * $priceSingle;
    }
}
```

## 3. Struktur dan tanggung jawab

- **Controller**: baca input, panggil service/model, pilih view. Tidak ada query SQL panjang atau logika harga di sini.
- **Service**: logika bisnis dan integrasi eksternal (`DriveService`, `FaceService`, `MidtransService`, `ShippingService`, `PricingService`, `MailService`, `ImageService`).
- **Model**: akses database untuk satu tabel/agregat.
- **View**: HTML saja. Hanya `foreach`, `if`, dan `echo` yang di-escape. Tidak ada query.
- Satu file entry web: `public_html/index.php`. Satu entry cron: `cron/worker.php` (+ `purge.php`, `backup.php`).
- Semua integrasi eksternal dibungkus di satu Service agar mudah diganti dan diuji.

## 4. Database

1. Hanya **prepared statements** (`$pdo->prepare()` + parameter). Dilarang menyambung string ke SQL.
2. Perubahan struktur lewat file `database/migrations/NNN_nama.sql` (berurutan). Jangan mengubah tabel langsung di phpMyAdmin tanpa membuat file migrasi.
3. Operasi yang mengubah beberapa tabel (buat pesanan, proses pembayaran) dibungkus **transaksi** (`beginTransaction` / `commit` / `rollBack`).
4. Nilai uang disimpan sebagai **integer rupiah** (bukan float).
5. Kolom waktu memakai zona waktu server yang konsisten (set `date_default_timezone_set('Asia/Jakarta')` dan `SET time_zone` pada koneksi).
6. Beri index pada kolom yang dipakai `WHERE`/`JOIN` (lihat `schema.sql`).

## 5. Keamanan (wajib)

### 5.1 Umum
- **Escape semua output**: `htmlspecialchars($v, ENT_QUOTES, 'UTF-8')` lewat helper `e()`.
- **CSRF token** di semua form `POST` (kecuali `/webhook/midtrans`).
- Validasi input di server (tipe, panjang, format email/telepon). Validasi di browser hanya pelengkap.
- Cookie sesi: `httponly`, `secure`, `samesite=Lax`; `session_regenerate_id(true)` setelah login.
- `display_errors` **off** di production; error masuk `storage/logs/`.
- Paksa HTTPS lewat `.htaccess`.
- Rahasia hanya di `.env` (di luar `public_html`). **Dilarang** menaruh key di kode, JS, atau repository.
- `.htaccess` memblokir akses ke `.env`, `.sql`, `.log`, `.json` kredensial, dan folder `vendor`/`storage` bila tidak sengaja berada di web root.

### 5.2 Admin
- Password disimpan dengan `password_hash()` (bcrypt/argon2) dan dicek `password_verify()`.
- Batasi percobaan login (mis. 5 kali gagal → tunggu 10 menit) memakai tabel `rate_limits`.
- Semua route `/admin/*` lewat pemeriksaan `Auth::requireAdmin()`.

### 5.3 Upload selfie
- Maks 5 MB, hanya JPEG/PNG/WebP. Cek tipe dengan `finfo` (bukan ekstensi atau `$_FILES['type']`).
- Muat ulang gambar lewat GD/Imagick lalu simpan ulang di memori (membuang EXIF/metadata dan payload tersembunyi).
- **Selfie tidak boleh disimpan ke disk, database, atau log.** Setelah `SearchFacesByImage`, buang dari memori.
- Rate limit pencarian: nilai `SEARCH_RATE_LIMIT` per IP per 10 menit **dan** batas harian per event. Ini juga melindungi dari tagihan AWS yang membengkak.

### 5.4 Pembayaran
- **Harga dihitung ulang di server** dari database saat membuat pesanan. Jangan menerima harga, ongkir, atau total dari browser.
- Callback `onSuccess` di Snap **tidak** dianggap bukti bayar. Satu-satunya sumber kebenaran adalah webhook yang tervalidasi.
- Webhook wajib: verifikasi `signature_key` dengan `hash_equals`, cek `gross_amount` sama dengan `orders.grand_total`, dan **idempotent** (notifikasi sama dua kali tidak menggandakan download token atau email).
- Simpan setiap notifikasi di tabel `payments` (termasuk bila signature tidak valid, ditandai `signature_valid = 0`).

Pola signature Midtrans:

```php
$n = json_decode(file_get_contents('php://input'), true) ?? [];
$expected = hash('sha512', ($n['order_id'] ?? '') . ($n['status_code'] ?? '')
          . ($n['gross_amount'] ?? '') . $_ENV['MIDTRANS_SERVER_KEY']);
if (!hash_equals($expected, (string)($n['signature_key'] ?? ''))) {
    http_response_code(403);
    exit('invalid signature');
}
```

### 5.5 Download
- Token acak: `bin2hex(random_bytes(32))`. Ada masa berlaku (`DOWNLOAD_TOKEN_DAYS`) dan kuota unduh (`DOWNLOAD_MAX_PER_ITEM`).
- URL Google Drive tidak pernah dikirim ke browser; file di-stream oleh server.
- Thumbnail publik memakai **nama file acak** dan hanya versi ber-watermark. File asli tidak pernah ditaruh di `public_html`.

## 6. Privasi dan data pribadi (UU PDP)

Wajah adalah **data biometrik**. Aturan minimum:
1. Tampilkan **consent** yang jelas sebelum selfie diunggah; simpan versi teks, waktu, dan hash IP di tabel `consents`.
2. Sediakan halaman `/privasi` yang menjelaskan data apa yang diproses, tujuan, lama simpan, dan cara meminta penghapusan.
3. Selfie tidak disimpan. `search_sessions` dihapus otomatis setelah `SEARCH_SESSION_HOURS`.
4. Data wajah event (collection Rekognition + tabel `faces`) dihapus pada `retention_until`.
5. Sediakan prosedur penghapusan data atas permintaan (minimal tombol/skrip admin untuk menghapus pesanan atau sesi tertentu).
6. Alamat dan telepon pembeli hanya dipakai untuk pengiriman dan tidak diekspos di halaman publik.
7. Jangan menaruh IP mentah, selfie, atau data wajah di log.
8. Konfirmasi dengan Mitra: lama retensi data pesanan, dan perlu tidaknya konsultasi hukum untuk teks privasi dan transfer data ke penyedia di luar negeri.

## 7. Aturan khusus hosting cPanel

1. **Tidak ada proses yang berjalan terus-menerus.** Semua pekerjaan latar belakang lewat cron.
2. **Batas waktu dan memori.** Request web harus selesai cepat (< 30 detik). Pekerjaan berat (download Drive, resize, Rekognition) hanya di `worker.php`.
3. Worker memproses **batch kecil** per eksekusi (mis. 20–50 foto atau maksimal ±50 detik), lalu berhenti.
4. Worker memakai **file lock** agar dua cron tidak berjalan bersamaan:

```php
$lock = fopen(__DIR__ . '/../storage/worker.lock', 'c');
if (!flock($lock, LOCK_EX | LOCK_NB)) {
    exit(0); // masih ada worker lain yang berjalan
}
$deadline = time() + 50;
while (time() < $deadline) {
    $photo = Photo::claimNextPending();   // set status processing
    if (!$photo) break;
    // ... proses satu foto ...
}
```

5. Perintah cron (cek path PHP di hosting Anda, biasanya salah satu dari ini):

```
* * * * * /usr/local/bin/php -d memory_limit=512M /home/USER/genco_app/cron/worker.php >> /home/USER/genco_app/storage/logs/worker.log 2>&1
15 2 * * * /usr/local/bin/php /home/USER/genco_app/cron/purge.php >> /home/USER/genco_app/storage/logs/purge.log 2>&1
30 3 * * 0 /usr/local/bin/php /home/USER/genco_app/cron/backup.php >> /home/USER/genco_app/storage/logs/backup.log 2>&1
```

6. Gambar besar: foto 24 MP bisa memakan >90 MB memori bila dimuat penuh. Gunakan Imagick (dengan hint ukuran saat membaca) bila tersedia; bila memakai GD, proses **satu foto per waktu** dan bebaskan memori (`imagedestroy`/`clear`).
7. Folder yang perlu bisa ditulis: `storage/` (logs, tmp, backups) dan `public_html/thumbs/`. Selain itu izin default (folder 755, file 644; file kredensial 600).
8. Composer: jalankan `composer install --no-dev --optimize-autoloader` di lokal atau di terminal cPanel, lalu unggah folder `vendor/` bila hosting tidak menyediakan terminal.
9. Pantau kuota disk (thumbnail) dan batas inode hosting.

## 8. Aturan integrasi pihak ketiga

### 8.1 Google Drive
- Akses lewat **service account**. Fotografer cukup membagikan folder (peran Viewer) ke email service account.
- File JSON kredensial di `credentials/` dengan izin `600`, tidak pernah di-commit.
- Validasi `drive_folder_id` dengan regex `^[A-Za-z0-9_-]+$` sebelum dipakai di query.
- Ambil daftar file bertahap dengan `pageToken`; sertakan `supportsAllDrives` dan `includeItemsFromAllDrives` bila memakai Shared Drive.
- Hormati kuota Drive API: beri jeda kecil dan tangani error `429/403` dengan percobaan ulang bertahap.

### 8.2 Amazon Rekognition
- Satu collection per event: `genco-event-{id}`.
- `ExternalImageId` = `photo-{photos.id}` (hanya karakter yang diizinkan AWS: huruf, angka, `_ . - :`).
- Kirim gambar sebagai `Bytes` setelah diperkecil (±1600 px, JPEG kualitas ±85) agar di bawah batas ukuran.
- `IndexFaces`: set `MaxFaces` eksplisit (mis. 50 untuk foto kelompok) dan `QualityFilter` `AUTO`.
- `SearchFacesByImage` memakai wajah terbesar pada gambar selfie, jadi minta pengguna memakai selfie **satu wajah**. Tuning `FACE_MATCH_THRESHOLD` lewat uji nyata (mulai 90).
- Tangani error: tidak ada wajah di selfie (tampilkan pesan ramah), throttling (coba ulang bertahap), collection tidak ada.
- Dilarang memanggil Rekognition dari JavaScript browser. Key AWS hanya di server.

### 8.3 Midtrans
- Pakai **Snap**. Pisahkan kunci sandbox dan production lewat `MIDTRANS_ENV`.
- `order_id` = `orders.order_code`, unik, maks 50 karakter, tidak dipakai ulang.
- `gross_amount` integer. **Jumlah `price × quantity` semua `item_details` harus sama dengan `gross_amount`.** Ongkir dikirim sebagai satu item.
- Atur URL notifikasi di dashboard Midtrans ke `https://domain/webhook/midtrans`.
- Pesanan `pending_payment` yang tidak dibayar menjadi `expired` lewat notifikasi Midtrans.

### 8.4 KiriminAja
- Baca dokumentasi resmi (developer.kiriminaja.com) sebelum menulis kode. Uji di **sandbox** dulu.
- Alamat memakai ID wilayah dari API alamat mereka. **Cache** hasil pencarian wilayah agar hemat permintaan dan cepat.
- Ongkir dihitung **di server** berdasarkan total berat/ukuran add-on, asal pengiriman Mitra, dan tujuan. Simpan kurir, layanan, dan biaya terpilih di `orders`.
- Total berat dan ukuran produk bersumber dari tabel `products`; wajib terisi benar (selisih ongkir akibat data salah ditanggung Mitra).
- Hanya pesanan yang berisi barang fisik yang meminta alamat dan ongkir. Pesanan digital murni tidak.
- Pembuatan resi otomatis dan tracking adalah Backlog; saat ini Mitra membuat resi sendiri dan mengisi `tracking_number` secara manual.

### 8.5 Email
- PHPMailer lewat SMTP akun email domain di cPanel. Email transaksional: konfirmasi bayar + link pesanan ke pembeli, pesanan baru ke Mitra.
- Kegagalan kirim email **tidak boleh** membatalkan pesanan; catat di log dan tetap tampilkan link di halaman status pesanan.

## 9. Penanganan error dan log

- Gunakan `try/catch` di batas integrasi (Drive, Rekognition, Midtrans, KiriminAja). Jangan menelan error tanpa log.
- Log ke `storage/logs/app-YYYY-MM-DD.log`: waktu, level, pesan, konteks (ID pesanan/foto). **Tanpa** rahasia, selfie, atau data pribadi lengkap.
- Pesan untuk pengguna ramah dan tidak membocorkan detail teknis ("Terjadi kendala, silakan coba lagi").
- Webhook selalu membalas HTTP 200 setelah diproses dengan benar (agar Midtrans tidak mengulang tanpa perlu); 403 untuk signature tidak valid; 500 untuk kesalahan internal agar dicoba ulang.

## 10. UI dan teks

- Bahasa antarmuka: **Bahasa Indonesia** yang sopan dan singkat. Mobile-first (kebanyakan mahasiswa memakai ponsel).
- Tampilkan **harga total dan rinciannya** sebelum pembayaran (foto, add-on, ongkir).
- Teks consent dan privasi dapat diubah dari admin (`settings`).
- Aksesibilitas dasar: label pada input, kontras teks cukup, tombol cukup besar untuk jari.
- **Ikuti `DESIGN.md`** untuk layout, font, ukuran font, warna, dan konten. Jangan mengubah token desain (warna/ukuran) tanpa persetujuan.
- Seluruh warna dan ukuran bersumber dari token CSS (`tokens.css`); dilarang menulis warna hex langsung di banyak tempat.
- Font **Poppins**; ukuran heading/teks sesuai tabel di `DESIGN.md` 3.3 setelah diverifikasi.
- Logo hanya dari file resmi, di latar terang, tidak diubah warna/proporsinya.
- **Lisensi aset:** dilarang memakai kode, gambar, atau ikon dari tema Shelly tanpa lisensi pembelian. Foto di website harus foto milik klien.
- Teks oranye kecil memakai `--c-primary-text` agar kontras cukup; cek kontras sebelum rilis.
- Konten yang disalin dari website existing wajib dibaca ulang (ada salah ketik) dan FAQ lama diperbarui sesuai alur baru (`DESIGN.md` 8.2).
- Gambar dioptimasi (WebP, `loading="lazy"`, `alt` terisi).

## 11. Git dan lingkungan

- Branch: `main` (stabil), `develop`, dan `feature/nama-fitur`. Merge ke `main` hanya setelah lulus uji.
- Commit kecil dan jelas, contoh: `feat: sinkron folder Google Drive`, `fix: validasi signature webhook`.
- `.gitignore`: `.env`, `vendor/`, `credentials/`, `storage/`, `public_html/thumbs/`.
- Tiga lingkungan: **local**, **staging** (subdomain, kunci sandbox), **production** (kunci production). Jangan menguji dengan kunci production.
- Deploy: cPanel Git Version Control atau unggah ZIP/FTP; setelah deploy jalankan migrasi SQL yang baru dan kosongkan cache bila ada.

## 12. Pengujian

Setiap fitur harus lulus uji manual sebelum dianggap selesai. Minimum:
- **Indexing**: 50 foto → 1.000 foto → penuh. Cek jumlah `done/failed`.
- **Akurasi**: uji dengan 10 sukarelawan; catat false match dan miss; sesuaikan threshold.
- **Pembayaran (sandbox)**: skenario `settlement`, `pending`, `expire`, `deny`, `cancel`; kirim webhook dua kali (harus idempotent); coba ubah `gross_amount` (harus ditolak).
- **Ongkir**: tarif di checkout sama dengan yang tercatat di pesanan; coba berat 0 dan alamat tidak valid.
- **Download**: token kedaluwarsa, kuota habis, token salah.
- **Keamanan**: coba SQL injection, XSS pada nama/alamat, upload bukan gambar, akses `/admin` tanpa login, akses `.env` lewat URL.
- **Beban ringan**: 50–100 pengguna membuka galeri bersamaan; perhatikan waktu respons dan CPU hosting.

## 13. Kontrol scope dan kualitas

- Permintaan baru: catat di Backlog → estimasi jam → persetujuan tertulis → baru dikerjakan.
- Jangan menambah tabel/kolom/fitur "sekadar jaga-jaga".
- Hapus kode mati dan `var_dump`/`print_r` sebelum commit.
- Definition of Done sebuah fitur: berfungsi di staging, lulus uji di bagian 12 yang relevan, tidak ada error di log, tercatat di `STEPS.md` (centang).

## 14. Bila memakai asisten AI untuk menulis kode

- Beri `PROJECT.md`, `RULES.md`, dan langkah aktif dari `STEPS.md` sebagai konteks.
- Minta **satu langkah** per permintaan, dengan file yang dibuat/diubah disebutkan jelas.
- Periksa sendiri semua kode yang menyentuh uang, kredensial, dan data pribadi.
- Jangan mempercayai nama endpoint atau field API yang diusulkan AI tanpa mencocokkan dengan dokumentasi resmi.
- Jangan menempelkan kunci rahasia ke percakapan AI.
