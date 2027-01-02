# STEPS.md — Langkah Pengerjaan dari Awal sampai Selesai

> Ikuti urutan ini. Centang `[x]` setiap tugas yang selesai.
> Acuan: `PROJECT.md` (spesifikasi) dan `RULES.md` (aturan).
> Estimasi jam adalah perkiraan kasar: ±106–134 jam untuk scope awal, ditambah ±17–38 jam untuk desain/frontend sesuai `DESIGN.md` (±123–172 jam; jadwal bisa menjadi ±7 minggu). Sesuaikan dengan kecepatan kerja Anda.

| Fase | Minggu | Isi | Perkiraan |
|---|---|---|---|
| 0 | Sebelum mulai | Kesepakatan dan akses | ±4–6 jam |
| 1 | 1 | Fondasi aplikasi | ±16–20 jam |
| 2 | 2 | Sinkron Drive dan indexing wajah | ±22–28 jam |
| 3 | 3 | Halaman mahasiswa dan pencarian selfie | ±18–22 jam |
| 4 | 4 | Pembayaran, add-on, download | ±22–28 jam |
| 5 | 5 | Ongkir KiriminAja dan daftar pesanan | ±16–20 jam |
| 6 | 6 | Uji, keamanan, go-live, serah terima | ±12–16 jam |
| + | 1, 3, 6 | Desain dan frontend (`DESIGN.md`) | ±17–38 jam |

---

## FASE 0 — Persiapan (sebelum menulis kode)

### 0.1 Kesepakatan tertulis
- [ ] Scope sesuai `PROJECT.md` bagian "Termasuk / Tidak termasuk" disetujui Mitra (chat/email/dokumen).
- [ ] Termin pembayaran dan jadwal disepakati.
- [ ] Aturan perubahan scope disepakati (permintaan baru = Backlog + estimasi + persetujuan).
- [ ] Tanggung jawab dipertegas: produksi dan pengiriman barang oleh Mitra; biaya AWS/Midtrans/KiriminAja/hosting dibayar Mitra.
- [ ] Sepakati masa perbaikan bug setelah serah terima (mis. 7–14 hari) dan layanan maintenance bila diperlukan.
- [ ] **Keputusan desain** (`DESIGN.md` bagian 2): lokasi pemasangan (subdomain atau ganti website), membeli template HTML Shelly atau membuat CSS sendiri, halaman statis, Berita, menu Produk, newsletter, tim fotografer, akun pembeli.
- [ ] Persetujuan tertulis atas perubahan jam/biaya akibat desain mengikuti referensi Shelly.

### 0.2 Akses dan akun (milik Mitra)
- [ ] **cPanel**: akses login, versi PHP ≥ 8.1 (MultiPHP Manager), ekstensi sesuai `PROJECT.md`.
- [ ] **Subdomain staging** (mis. `staging.domain.com`) untuk uji.
- [ ] **Database MySQL** + user di cPanel (MySQL Databases).
- [ ] **Email SMTP** (mis. `noreply@domain.com`) di cPanel.
- [ ] **AWS**: akun atas nama Mitra → buat **IAM user** khusus aplikasi dengan izin Rekognition secukupnya (`CreateCollection`, `DeleteCollection`, `IndexFaces`, `DeleteFaces`, `SearchFacesByImage`, `ListCollections`/`DescribeCollection`) → simpan Access Key. Pasang **AWS Budgets** (peringatan biaya).
- [ ] **Google Cloud**: buat project → aktifkan **Google Drive API** → buat **service account** → unduh JSON key → catat email service account.
- [ ] **Midtrans**: kunci **sandbox** (Server Key, Client Key) dari akun Mitra.
- [ ] **KiriminAja**: akun Mitra, ajukan API key (perlu persetujuan, jadi urus sejak hari pertama), dapatkan kunci sandbox.
- [ ] **Bahan**: folder Drive contoh berisi 200–1.000 foto wisuda (JPEG/PNG) dan dibagikan ke email service account (Viewer).
- [ ] **Bahan desain**: `logo_color_long.png`, favicon, logo klien, foto wisuda asli untuk hero/galeri, foto produk add-on, jam operasional, teks Terms/Privacy/Refund.
- [ ] **Konten**: logo/warna brand, teks consent dan privasi (draf), harga foto/paket, daftar add-on (nama, harga, berat, ukuran), alamat asal pengiriman.

**Selesai bila:** semua kunci/akun tersedia dan tersimpan aman (jangan dikirim lewat chat publik).

---

## FASE 1 — Fondasi aplikasi (Minggu 1)

### 1.1 Repository dan Composer (±1–2 jam)
- [x] Buat repo Git, struktur folder sesuai `PROJECT.md` bagian 6.
- [x] `composer init`, tambah: `google/apiclient`, `aws/aws-sdk-php`, `midtrans/midtrans-php`, `phpmailer/phpmailer`, `vlucas/phpdotenv`.
- [x] Autoload PSR-4: `"App\\": "app/"`.
- [x] Buat `.gitignore`, `.env.example`, `README` singkat.

### 1.2 Bootstrap dan konfigurasi (±2 jam)
- [x] `app/bootstrap.php`: muat autoload, `.env`, set timezone `Asia/Jakarta`, atur `display_errors` sesuai `APP_DEBUG`, mulai sesi aman, daftarkan error/exception handler yang menulis ke log.
- [x] `public_html/index.php`:

```php
<?php
declare(strict_types=1);
require __DIR__ . '/../genco_app/app/bootstrap.php';
```

- [x] `public_html/.htaccess`:

```apache
Options -Indexes
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^ index.php [L]
<FilesMatch "\.(env|sql|log|json|md|lock)$">
  Require all denied
</FilesMatch>
```

- [x] `public_html/thumbs/.htaccess` (blokir eksekusi PHP):

```apache
<FilesMatch "\.php$">
  Require all denied
</FilesMatch>
```

### 1.3 Inti aplikasi (±3–4 jam)
- [x] `Core/Env`, `Core/Logger` (file log harian), `Core/Database` (PDO singleton, mode exception, prepared statements, `utf8mb4`).
- [x] `Core/Router` sederhana: daftar `GET/POST` + pola `{param}`; 404 dan 405 ramah.
- [x] `Core/View`: `View::render('public/home', $data, 'layout')` + helper `e()`.
- [x] `Core/Csrf`: buat token, sisipkan di form, validasi di setiap POST.
- [x] Helper: `redirect()`, `json()`, `flash()`, `url()`.

### 1.4 Database (±1–2 jam)
- [x] Buat database di staging, jalankan `database/schema.sql` dari `PROJECT.md` bagian 8.
- [x] Isi awal tabel `settings` (watermark_text, consent_version, consent_text, ship_origin_label, retention_default_days).
- [x] Skrip `database/seed_admin.php` (CLI) untuk membuat akun admin pertama dengan `password_hash`.

### 1.5 Autentikasi admin (±3–4 jam)
- [x] `Core/Auth` (login, logout, `requireAdmin()`), `Core/RateLimiter` (tabel `rate_limits`).
- [x] Halaman `/admin/login`, `/admin/logout`, `/admin` (dashboard kosong).
- [x] Batasi percobaan login; `session_regenerate_id(true)` setelah login.

### 1.6 Layout dasar dan design system (±8–10 jam)
- [ ] Verifikasi font dan ukuran pada preview Shelly (`DESIGN.md` bagian 11), perbarui tabel 3.3.
- [x] `assets/css/tokens.css`, `base.css`, `components.css`; muat Poppins (self-host atau Google Fonts).
- [x] `Views/layout.php` publik mengikuti `DESIGN.md` bagian 4: header 2 baris (logo, info kontak, menu, ikon sosial), menu mobile, footer 4 kolom, tombol WhatsApp melayang.
- [x] `Views/layout.php` admin: Bootstrap standar dengan logo dan warna primer.
- [x] Flash message, halaman 404/500, favicon.
- [x] Jalankan migrasi `002_design_fields.sql` (`DESIGN.md` bagian 9).

### 1.7 Deploy pertama ke staging (±2 jam)
- [x] Unggah kode di luar `public_html`, isi `.env` staging, `composer install --no-dev --optimize-autoloader`.
- [x] Pastikan `storage/` dan `public_html/thumbs/` bisa ditulis.
- [x] Uji `https://staging.../admin/login` berfungsi; uji `https://staging.../.env` → **harus ditolak**.

**Selesai (DoD Minggu 1):** admin bisa login di staging, HTTPS aktif, `.env` tidak bisa diakses, log tertulis saat ada error, skema DB terpasang.

---

## FASE 2 — Sinkron Drive dan indexing wajah (Minggu 2)

### 2.1 CRUD event di admin (±3 jam)
- [x] `/admin/events` (daftar), form tambah/ubah: universitas, nama, tanggal, `drive_folder_id`, `price_single`, `price_all`, `retention_until`.
- [x] Slug otomatis (unik). Validasi `drive_folder_id` dengan regex `^[A-Za-z0-9_-]+$`.

### 2.2 DriveService (±4–5 jam)
- [x] Buat `DriveService` (list rekursif + download + stream).
- [x] Hanya JPEG dan PNG yang diindeks (Rekognition mendukung dua format ini); file lain dicatat sebagai dilewati.

```php
final class DriveService
{
    private \Google\Service\Drive $drive;

    public function __construct(string $serviceAccountFile)
    {
        $client = new \Google\Client();
        $client->setAuthConfig($serviceAccountFile);
        $client->setScopes([\Google\Service\Drive::DRIVE_READONLY]);
        $this->drive = new \Google\Service\Drive($client);
    }

    /** Semua JPEG/PNG dalam folder, termasuk subfolder. */
    public function listImages(string $folderId): \Generator
    {
        $queue = [$folderId];
        while ($queue) {
            $current = array_shift($queue);
            $pageToken = null;
            do {
                $res = $this->drive->files->listFiles([
                    'q' => "'{$current}' in parents and trashed = false",
                    'fields' => 'nextPageToken, files(id,name,mimeType)',
                    'pageSize' => 200,
                    'pageToken' => $pageToken,
                    'supportsAllDrives' => true,
                    'includeItemsFromAllDrives' => true,
                ]);
                foreach ($res->getFiles() as $f) {
                    $mime = (string) $f->getMimeType();
                    if ($mime === 'application/vnd.google-apps.folder') {
                        $queue[] = $f->getId();
                    } elseif (in_array($mime, ['image/jpeg', 'image/png'], true)) {
                        yield ['id' => $f->getId(), 'name' => $f->getName()];
                    }
                }
                $pageToken = $res->getNextPageToken();
            } while ($pageToken);
        }
    }

    /** Unduh isi file ke memori (untuk indexing). */
    public function download(string $fileId): string
    {
        return (string) $this->stream($fileId);
    }

    /** Stream untuk download HD ke pembeli. */
    public function stream(string $fileId): \Psr\Http\Message\StreamInterface
    {
        $res = $this->drive->files->get($fileId, ['alt' => 'media', 'supportsAllDrives' => true]);
        return $res->getBody();
    }
}
```

- [x] Skrip uji `cron/test_drive.php`: tampilkan 10 nama file pertama dari folder contoh.

### 2.3 Sinkron folder → tabel `photos` (±2–3 jam)
- [x] Tombol **Sinkron** di admin: set `events.sync_requested = 1`.
- [x] Worker (langkah 2.6) membaca `listImages()` lalu `INSERT IGNORE INTO photos` (unik `event_id + drive_file_id`), status `pending`.
- [x] Simpan `last_synced_at`. Foto baru di Drive yang muncul belakangan bisa disinkron ulang tanpa menduplikasi.

### 2.4 ImageService (±4–5 jam)
- [x] Fungsi `resizeForIndex(bytes): bytes` → sisi panjang maks 1600 px, JPEG kualitas ±85.
- [x] Fungsi `makeWatermarkedPreview(bytes, outPath)` → sisi panjang ±800 px, watermark berulang/diagonal (teks dari `settings.watermark_text` atau `assets/watermark.png`), JPEG kualitas ±70.
- [x] Nama file thumbnail acak: `hash_hmac('sha256', (string)$photoId, $_ENV['APP_KEY'])` dipotong, disimpan di `public_html/thumbs/{event_id}/`.
- [x] Gunakan Imagick bila ada, GD bila tidak. Bebaskan memori setelah tiap gambar.

### 2.5 FaceService — indexing (±3–4 jam)

```php
use Aws\Rekognition\RekognitionClient;

final class FaceService
{
    private RekognitionClient $rek;

    public function __construct()
    {
        $this->rek = new RekognitionClient([
            'version' => 'latest',
            'region' => $_ENV['AWS_REGION'],
            'credentials' => ['key' => $_ENV['AWS_KEY'], 'secret' => $_ENV['AWS_SECRET']],
        ]);
    }

    public function ensureCollection(string $collectionId): void
    {
        try {
            $this->rek->describeCollection(['CollectionId' => $collectionId]);
        } catch (\Aws\Rekognition\Exception\RekognitionException $e) {
            if ($e->getAwsErrorCode() !== 'ResourceNotFoundException') { throw $e; }
            $this->rek->createCollection(['CollectionId' => $collectionId]);
        }
    }

    /** @return array<int,array{face_id:string,confidence:float,bbox:array}> */
    public function indexPhoto(string $collectionId, int $photoId, string $jpegBytes): array
    {
        $res = $this->rek->indexFaces([
            'CollectionId' => $collectionId,
            'Image' => ['Bytes' => $jpegBytes],
            'ExternalImageId' => 'photo-' . $photoId,
            'MaxFaces' => 50,
            'QualityFilter' => 'AUTO',
            'DetectionAttributes' => [],
        ]);
        $out = [];
        foreach ($res['FaceRecords'] as $rec) {
            $out[] = [
                'face_id' => $rec['Face']['FaceId'],
                'confidence' => (float) $rec['Face']['Confidence'],
                'bbox' => $rec['Face']['BoundingBox'],
            ];
        }
        return $out;
    }
}
```

- [x] Simpan setiap wajah ke tabel `faces`; `photos.faces_count` diperbarui.
- [x] Foto tanpa wajah tetap `done` dengan `faces_count = 0` (tetap bisa dijual bila perlu; keputusan produk).

### 2.6 Worker cron (±4–5 jam)
- [x] `cron/worker.php` dengan **file lock**, batas waktu ±50 detik, memori 512M (lihat `RULES.md` bagian 7).
- [x] Urutan kerja per eksekusi: (1) proses event dengan `sync_requested = 1`, (2) ambil foto `pending` satu per satu, (3) selesai.
- [x] Per foto: set `processing` → download → resize → `indexPhoto` → simpan `faces` → thumbnail → `done`.
- [x] Error: catat `error_message`, `index_attempts++`; kembali `pending` bila < 3 kali, selain itu `failed`.
- [x] Foto yang tersangkut `processing` > 10 menit dikembalikan ke `pending` (kolom `processing_started_at`, migrasi 003).
- [x] Bila tidak ada `pending` tersisa → event `active`.
- [x] Pasang cron di cPanel (perintah ada di `RULES.md` bagian 7).

### 2.7 Halaman progres (±2 jam)
- [x] `/admin/events/{id}` menampilkan jumlah `pending / processing / done / failed` + persentase.
- [x] `/admin/events/{id}/progress` mengembalikan JSON; JavaScript memperbaruinya tiap 10 detik.
- [x] Tombol "Coba ulang yang gagal".

### 2.8 Uji (±2 jam)
- [x] Uji 50 foto → 1.000 foto. Catat waktu per foto dan jumlah gagal. (Diuji 50 foto lalu 500 foto atas permintaan Mitra; lihat `docs/LAPORAN-UJI-2.8.md`.)
- [x] Periksa di AWS console: collection berisi wajah; periksa biaya awal. (Cek lewat AWS CloudShell: `describe-collection` dan Cost Explorer.)

**Selesai (DoD Minggu 2):** satu event nyata (≥1.000 foto) terindeks penuh tanpa intervensi manual; thumbnail ber-watermark muncul; progres terlihat di admin; tidak ada error beruntun di log.

---

## FASE 3 — Halaman mahasiswa dan pencarian selfie (Minggu 3)

### 3.1 Beranda dan halaman event (±3–4 jam, + ±8–12 jam untuk beranda sesuai `DESIGN.md` bagian 5)
- [ ] `/` memakai peta section di `DESIGN.md` bagian 5 (hero, klien, kenapa Internasional, event terbaru, produk & add-on, galeri, CTA newsletter).
- [x] Daftar event menampilkan event berstatus `active` (nama universitas, event, tanggal, lokasi, harga mulai).
- [x] `/e/{slug}`: penjelasan singkat, **checkbox consent** (wajib), input kamera/file selfie, petunjuk "satu wajah, pencahayaan cukup".

### 3.2 Consent (±1–2 jam)
- [x] Saat submit, simpan ke `consents` (versi teks, `hash('sha256', IP + APP_KEY)`), tolak bila tidak dicentang.

### 3.3 Upload selfie aman (±2–3 jam)
- [x] Validasi ukuran ≤ 5 MB, tipe via `finfo`, muat ulang gambar (membuang metadata), perkecil ±1024 px.
- [x] **Jangan menyimpan** selfie. Hanya variabel di memori.
- [x] Rate limit pencarian per IP (`SEARCH_RATE_LIMIT`/10 menit) + batas harian per event.

### 3.4 FaceService — pencarian (±3 jam)

```php
/** @return array<int,float> photo_id => similarity tertinggi */
public function searchBySelfie(string $collectionId, string $selfieBytes): array
{
    try {
        $res = $this->rek->searchFacesByImage([
            'CollectionId' => $collectionId,
            'Image' => ['Bytes' => $selfieBytes],
            'FaceMatchThreshold' => (float) ($_ENV['FACE_MATCH_THRESHOLD'] ?? 90),
            'MaxFaces' => (int) ($_ENV['FACE_SEARCH_MAX'] ?? 500),
            'QualityFilter' => 'AUTO',
        ]);
    } catch (\Aws\Rekognition\Exception\RekognitionException $e) {
        if ($e->getAwsErrorCode() === 'InvalidParameterException') {
            throw new NoFaceInSelfieException(); // tampilkan pesan ramah
        }
        throw $e;
    }
    $photos = [];
    foreach ($res['FaceMatches'] as $m) {
        $ext = $m['Face']['ExternalImageId'] ?? '';
        if (preg_match('/^photo-(\d+)$/', $ext, $mm)) {
            $id = (int) $mm[1];
            $photos[$id] = max($photos[$id] ?? 0.0, (float) $m['Similarity']);
        }
    }
    arsort($photos);
    return $photos;
}
```

- [x] Satu foto dengan banyak wajah cocok tetap dihitung **satu foto** (de-duplikasi via array di atas).
- [ ] Penanganan error: tidak ada wajah → pesan "Wajah tidak terdeteksi, coba foto lain"; throttling → coba ulang bertahap; error lain → pesan umum + log.

### 3.5 Sesi pencarian dan galeri (±3–4 jam)
- [x] Simpan hasil di `search_sessions` (`matched_json`, `expires_at = now + SEARCH_SESSION_HOURS`), token acak 64 hex.
- [x] `/r/{token}`: grid thumbnail ber-watermark, jumlah foto ditemukan, tombol "Pilih" per foto dan "Beli semua foto saya".
- [x] Token kedaluwarsa → pesan "Sesi berakhir, silakan cari lagi".
- [x] Hasil kosong → pesan dan saran (selfie lebih jelas, coba lagi).

### 3.6 Halaman privasi dan syarat (±1 jam)
- [x] `/privasi` dan `/syarat` mengambil teks dari `settings` (dapat diubah admin).

### 3.7 Uji akurasi (±2–3 jam)
- [ ] 10 sukarelawan dari foto nyata: catat foto yang benar muncul, salah muncul (false match), terlewat.
- [ ] Sesuaikan `FACE_MATCH_THRESHOLD` (naik bila banyak salah, turun bila banyak terlewat).
- [ ] Uji di ponsel (kamera depan, cahaya redup, kacamata/masker).

**Selesai (DoD Minggu 3):** mahasiswa bisa selfie → melihat galeri ber-watermark dari event yang benar; selfie tidak tersimpan (cek disk/DB); rate limit bekerja; consent tercatat.

---

## FASE 4 — Pembayaran, add-on, dan download (Minggu 4)

### 4.1 Katalog add-on di admin (±3–4 jam)
- [x] `/admin/products`: tambah/ubah/nonaktifkan produk (nama, deskripsi, harga, **berat gram**, panjang/lebar/tinggi cm).
- [x] Per event: aktif/nonaktif add-on dan `price_override` (tabel `event_products`).
- [x] Validasi: berat ≥ 1, ukuran ≥ 1, harga ≥ 0.

### 4.2 PricingService (±2 jam)
- [x] Hitung: total foto (per foto atau paket semua), total add-on (harga event atau default), subtotal; **semua dari database**.
- [x] Uji unit sederhana (skrip CLI) untuk kombinasi: 1 foto, 5 foto, semua foto, dengan/ tanpa add-on.

### 4.3 Halaman checkout (±3–4 jam)
- [x] `/checkout/{token}`: pilih foto (atau paket semua), pilih add-on (jumlah), data pembeli (nama, email, telepon), ringkasan harga.
- [ ] Tampilkan bagian alamat hanya jika ada add-on fisik (diisi di Fase 5).
- [x] JavaScript hanya untuk tampilan; total final dihitung server.

### 4.4 Buat pesanan + Snap token (±4–5 jam)

```php
// POST /checkout/{token}
$pdo->beginTransaction();
try {
    // 1. Ambil search_session, pastikan belum kedaluwarsa
    // 2. Pastikan photo_id terpilih ADA di matched_json (jangan percaya input browser)
    // 3. PricingService -> subtotal, addon_total; ongkir diisi di Fase 5
    // 4. INSERT orders (order_code, public_token, status 'pending_payment', total)
    // 5. INSERT order_items (photo/package_all/addon/shipping) + order_photos
    $pdo->commit();
} catch (\Throwable $e) {
    $pdo->rollBack();
    throw $e;
}

// di luar transaksi:
\Midtrans\Config::$serverKey = $_ENV['MIDTRANS_SERVER_KEY'];
\Midtrans\Config::$isProduction = ($_ENV['MIDTRANS_ENV'] ?? 'sandbox') === 'production';
\Midtrans\Config::$isSanitized = true;
\Midtrans\Config::$is3ds = true;

$snapToken = \Midtrans\Snap::getSnapToken([
    'transaction_details' => ['order_id' => $order['order_code'], 'gross_amount' => (int) $order['grand_total']],
    'item_details' => $itemDetails,   // dari order_items; jumlahnya harus sama dengan gross_amount
    'customer_details' => ['first_name' => $order['buyer_name'], 'email' => $order['buyer_email'], 'phone' => $order['buyer_phone']],
]);
// simpan ke orders.snap_token, lalu redirect ke /pay/{order_code}
```

- [x] Format `order_code`: `GPF-` + `ymd` + `-` + 8 karakter acak huruf besar.
- [ ] Nama item Midtrans dipotong ≤ 50 karakter; jumlah `harga × qty` harus cocok dengan `gross_amount`.

### 4.5 Halaman bayar (±2 jam)
- [ ] `/pay/{order_code}`: muat `snap.js` (sandbox/production sesuai `.env`) dengan `data-client-key`; panggil `snap.pay(snapToken, {...})`.
- [ ] Setelah Snap selesai, arahkan ke `/order/{order_code}?t=...` yang menampilkan status dari **database** (bukan dari callback).

### 4.6 Webhook Midtrans (±4–5 jam)
> Ditunda bersama uji Snap sampai kunci sandbox Midtrans tersedia dan semua antarmuka selesai (permintaan Mitra).
- [ ] Route `POST /webhook/midtrans` (kecualikan dari CSRF).
- [ ] Langkah: baca JSON → verifikasi `signature_key` (lihat `RULES.md` 5.4) → cari order dari `order_id` → cek `gross_amount` → simpan ke `payments` → ubah status.
- [ ] Pemetaan status:

| Midtrans | orders.status |
|---|---|
| `settlement` | `paid` |
| `capture` + `fraud_status = accept` | `paid` |
| `pending` | `pending_payment` |
| `expire` | `expired` |
| `deny`, `failure` | `failed` |
| `cancel` | `cancelled` |
| `refund`, `partial_refund`, `chargeback` | `refunded` |

- [ ] **Idempotent**: pindah ke `paid` hanya sekali:

```php
$stmt = $pdo->prepare("UPDATE orders SET status='paid', paid_at=NOW() WHERE id=? AND status<>'paid'");
$stmt->execute([$orderId]);
if ($stmt->rowCount() === 1) {
    // pertama kali paid: buat download_tokens, kirim email
}
```

- [ ] Daftarkan URL `https://domain/webhook/midtrans` di dashboard Midtrans (sandbox untuk staging).

### 4.7 Download token dan streaming (±3–4 jam)
- [x] Saat `paid`: untuk setiap baris `order_photos` buat `download_tokens` (`bin2hex(random_bytes(32))`, masa berlaku `DOWNLOAD_TOKEN_DAYS`, kuota `DOWNLOAD_MAX_PER_ITEM`).
- [x] `/download/{token}`: validasi dengan satu `UPDATE` atomik lalu stream:

```php
$stmt = $pdo->prepare(
  "UPDATE download_tokens SET download_count = download_count + 1
   WHERE token = ? AND expires_at > NOW() AND download_count < max_downloads"
);
$stmt->execute([$token]);
if ($stmt->rowCount() !== 1) { /* tampilkan 'link tidak valid / kedaluwarsa' */ }

set_time_limit(0);
header('Content-Type: image/jpeg');
header('Content-Disposition: attachment; filename="' . $safeName . '"');
$stream = $drive->stream($photo['drive_file_id']);
while (!$stream->eof()) {
    echo $stream->read(8192);
    flush();
}
```

- [x] Pastikan tidak ada URL Drive di HTML/JS.

### 4.8 Email transaksional (±2–3 jam)
- [ ] `MailService` (PHPMailer, SMTP cPanel): email ke pembeli (konfirmasi + link `/order/...`) dan ke Mitra (pesanan baru). (Kode dan template selesai; pengiriman nyata belum diuji karena SMTP staging belum diisi dan webhook Midtrans ditunda.)
- [x] Gagal kirim → log, tidak membatalkan pesanan.

### 4.9 Halaman status pesanan (±1–2 jam)
- [x] `/order/{order_code}?t=...`: status bayar, rincian, daftar foto + tombol download (bila `paid`), info pengiriman bila ada.

### 4.10 Uji sandbox (±2–3 jam)
- [ ] Skenario `settlement`, `pending`, `expire`, `deny`, `cancel`.
- [ ] Kirim webhook dua kali → tidak ada token/email ganda.
- [ ] Ubah `gross_amount` di payload → ditolak.
- [ ] Token download: kedaluwarsa, kuota habis, salah.

**Selesai (DoD Minggu 4):** pembeli bisa memilih foto + add-on, membayar di sandbox, status berubah otomatis lewat webhook, download HD bekerja dengan token, email terkirim.

---

## FASE 5 — Ongkir KiriminAja dan daftar pesanan (Minggu 5)

### 5.1 Pelajari dan uji API (±2–3 jam)
- [ ] Baca dokumentasi resmi KiriminAja (developer.kiriminaja.com): autentikasi, pencarian alamat/ID kecamatan, cek tarif, format berat/dimensi.
- [ ] Skrip uji `cron/test_kiriminaja.php` di **sandbox**: cari kecamatan, cek tarif untuk satu paket contoh.
- [ ] Catat ID kecamatan asal pengiriman Mitra ke `.env` (`SHIP_ORIGIN_DISTRICT_ID`).

### 5.2 ShippingService (±4–5 jam)
- [ ] `searchAreas(string $q)`: cari wilayah, **cache** hasil (file JSON/tabel) agar hemat permintaan.
- [ ] `getRates(int $destDistrictId, int $weightGram, array $dims, int $itemValue)`: kembalikan daftar kurir/layanan + biaya + estimasi (sesuai format respons dokumentasi).
- [ ] Berat total = Σ (berat produk × qty); ukuran mengikuti aturan dokumentasi untuk banyak barang (tetapkan aturan sederhana, mis. paket terbesar + tumpukan tinggi, dan tuliskan di kode).
- [ ] Timeout dan error ditangani (tampilkan "Ongkir tidak tersedia, coba lagi").

### 5.3 Form alamat di checkout (±3–4 jam)
- [ ] Muncul hanya bila ada add-on fisik: nama penerima, telepon, alamat lengkap, kode pos, **pilih kecamatan** (kotak pencarian dengan saran dari `/api/shipping/areas`).
- [ ] Setelah kecamatan dipilih dan add-on ditetapkan → panggil `/api/shipping/rates` → tampilkan pilihan kurir.

### 5.4 Ongkir masuk pesanan (±3–4 jam)
- [ ] Saat `POST /checkout/{token}`: **hitung ulang ongkir di server** untuk kurir/layanan yang dipilih (jangan terima biaya dari browser).
- [ ] Simpan `ship_*`, `courier_code`, `courier_service`, `shipping_cost`, `needs_shipping = 1`.
- [ ] Tambahkan baris `order_items` bertipe `shipping` dan item `SHIPPING` ke `item_details` Midtrans; pastikan total tetap cocok.
- [ ] Pesanan digital murni tidak meminta alamat/ongkir.

### 5.5 Daftar pesanan untuk Mitra (±4–5 jam)
- [x] `/admin/orders`: filter status bayar, status fulfillment, event, tanggal; pencarian kode/nama/email.
- [x] `/admin/orders/{id}`: rincian lengkap (pembeli, item, add-on, alamat, kurir, total, riwayat pembayaran).
- [x] Ubah `fulfillment_status` (`new/processing/shipped/done/cancelled`), isi `tracking_number` dan catatan admin secara manual.
- [x] Export CSV (`/admin/orders/export.csv`) berisi pesanan `paid` (kode, pembeli, item, alamat, kurir, resi).
- [ ] Email "pesanan baru" ke Mitra memuat ringkasan alamat dan item. (Template selesai; pengiriman nyata menunggu SMTP staging dan webhook Midtrans.)

### 5.6 Uji (±2 jam)
- [ ] Ongkir di checkout sama dengan yang tercatat; ubah kecamatan → ongkir ikut berubah.
- [ ] Add-on berat besar/banyak; kombinasi digital + fisik; digital saja.
- [ ] Total Midtrans = foto + add-on + ongkir (cek `item_details`).

**Selesai (DoD Minggu 5):** pembeli bisa membeli foto + add-on + ongkir dalam satu pembayaran; Mitra melihat semua yang dibutuhkan untuk memproses pesanan, dan mengekspornya bila perlu.

---

## FASE 6 — Uji, keamanan, go-live, serah terima (Minggu 6)

### 6.0 Halaman statis dan penyelesaian frontend (±6–8 jam)
- [x] `/tentang-kami`, `/cara-pemesanan` (alur baru), `/klien-kami`, `/produk`, `/faq` (diperbarui, `DESIGN.md` 8.2), `/kontak`, `/terms`, `/privasi` (+ bagian data wajah), `/refund`.
- [ ] Form newsletter (`POST /newsletter`) + export CSV di admin.
- [ ] QA desain: checklist `DESIGN.md` bagian 13 (responsif 1920 → 390 px, kontras, gambar, Lighthouse).

### 6.1 Pembersihan data dan retensi (±2 jam)
- [ ] `cron/purge.php` (harian): hapus `search_sessions` kedaluwarsa, bersihkan `storage/tmp`, untuk event dengan `retention_until` terlewat → `DeleteCollection`, hapus `faces`, status `archived`.
- [ ] Tombol admin "Hapus data wajah event ini" (manual) dan "Hapus pesanan/sesi" untuk permintaan penghapusan.

### 6.2 Backup (±1–2 jam)
- [ ] `cron/backup.php` mingguan: dump database ke `storage/backups/` (simpan 4 salinan terakhir). Jika `mysqldump` tidak tersedia di hosting, aktifkan **cPanel Backup** dan jelaskan ke Mitra.
- [ ] Pastikan folder backup tidak dapat diakses lewat web.

### 6.3 Audit keamanan (±2–3 jam)
- [ ] Jalankan checklist `RULES.md` bagian 5 dan 12 (SQL injection, XSS, CSRF, upload, akses admin, `.env`, signature webhook, token download).
- [ ] Pastikan `display_errors` off, log tidak memuat rahasia, izin file benar.
- [ ] Tinjau dependensi (`composer audit` bila tersedia).

### 6.4 Uji menyeluruh di staging (±3–4 jam)
- [ ] Alur lengkap dari nol: sinkron → selfie → checkout (digital + add-on + ongkir) → bayar sandbox → download → pesanan muncul di admin.
- [ ] Uji ≥ 100 pengguna membuka galeri bersamaan (alat ringan seperti `ab`/k6); pantau CPU/RAM hosting.
- [ ] Uji di Android, iPhone, dan desktop.

### 6.5 Peralihan ke production (±2 jam)
- [ ] Salin kode ke production, isi `.env` production: kunci **Midtrans production**, **KiriminAja production**, kunci AWS production, `APP_ENV=production`, `APP_DEBUG=false`.
- [ ] Ganti URL notifikasi Midtrans production ke `https://domain/webhook/midtrans`.
- [ ] Pasang tiga cron (worker, purge, backup) dengan path PHP yang benar.
- [ ] Buat akun admin production dan ganti password awal.
- [ ] **Uji transaksi nyata kecil** (mis. produk uji Rp1.000–Rp10.000), pastikan webhook, email, dan download bekerja; refund/batalkan sesuai kebijakan Midtrans.

### 6.6 Serah terima (±2–3 jam)
- [ ] Panduan admin singkat (PDF/MD): membuat event, menghubungkan Drive (bagikan folder ke email service account), sinkron, mengatur harga dan add-on, memproses pesanan, mengisi resi.
- [ ] Dokumen teknis: daftar `.env`, cron, layanan eksternal + dashboard-nya, lokasi log, cara deploy, cara restore backup.
- [ ] Sesi pelatihan 30–60 menit dengan Mitra.
- [ ] Serahkan semua akun/kunci milik Mitra; pastikan akun AWS/Midtrans/KiriminAja/hosting **atas nama Mitra**; hapus akses developer yang tidak diperlukan sesuai kesepakatan.
- [ ] Tandatangani/konfirmasi serah terima tertulis; mulai hitung masa perbaikan bug.

**Selesai (DoD Minggu 6):** sistem berjalan di production, transaksi uji berhasil, backup dan cron aktif, Mitra bisa mengoperasikan tanpa bantuan developer.

---

## Checklist go-live (ringkas)

- [ ] HTTPS aktif, `.env` dan `vendor/` tidak bisa diakses dari web
- [ ] Kunci production terpasang; kunci sandbox tidak dipakai
- [ ] Webhook Midtrans production terdaftar dan teruji
- [ ] Cron worker/purge/backup berjalan (cek log)
- [ ] AWS Budgets aktif; batas rate limit selfie terpasang
- [ ] Consent dan halaman privasi final disetujui Mitra
- [ ] Event pertama sudah terindeks penuh dan diuji akurasinya
- [ ] Email pembeli dan Mitra masuk (cek folder spam)
- [ ] Panduan dan akses sudah diserahkan

## Risiko dan mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| API key KiriminAja belum disetujui | Minggu 5 tertunda | Ajukan sejak Fase 0; kerjakan bagian lain lebih dulu |
| Hosting lambat saat banyak pengunjung | Galeri/download tersendat | Thumbnail kecil, caching, uji beban, siap upgrade hosting |
| Foto sangat besar membuat worker kehabisan memori | Indexing gagal | Imagick/hint ukuran, satu foto per waktu, memori 512M |
| Akurasi pencarian belum memuaskan | Mahasiswa tidak menemukan foto | Tuning threshold, panduan selfie, uji sukarelawan |
| Tagihan AWS melonjak karena penyalahgunaan | Biaya tak terduga | Rate limit per IP/hari, AWS Budgets |
| Data berat/ukuran produk salah | Ongkir kurang dari tagihan kurir | Validasi di admin, uji tarif, tanggung jawab dicatat tertulis |
| Permintaan fitur baru di tengah jalan | Jam melebar | Backlog + estimasi + persetujuan tertulis |
| Salah paham soal biaya layanan | Konflik dengan Mitra | Tunjukkan slide rincian biaya; semua akun atas nama Mitra |

## Catatan keputusan (isi selama pengerjaan)

| Tanggal | Keputusan/perubahan | Alasan | Disetujui oleh |
|---|---|---|---|
| | | | |
