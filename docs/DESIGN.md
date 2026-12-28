# DESIGN.md — Desain dan Frontend (Referensi Shelly + Brand Internasional)

> Dokumen ini melengkapi `PROJECT.md`, `RULES.md`, dan `STEPS.md`.
> Tujuan: tampilan website mengikuti **tema Shelly (School WordPress Theme)** dalam hal layout, jenis font, dan ukuran font, dengan **logo, warna, dan konten Internasional Garment & Graduation Photo**.

---

## 1. Sumber referensi dan batasannya

| Sumber | Dipakai untuk | Catatan |
|---|---|---|
| Screenshot halaman Shelly (1920 px lebar, dilampirkan klien) | Layout, urutan section, proporsi, warna | Dasar utama dokumen ini |
| Preview Shelly di ThemeForest (`preview.themeforest.net/.../29947537`) | Verifikasi font dan ukuran | **Tidak bisa dibaca otomatis** (situs menolak akses otomatis). Verifikasi manual, lihat bagian 11 |
| `https://www.internasional.co.id/` (website existing) | Konten, menu, kontak, produk, FAQ | Lihat bagian 8 |
| `logo_color_long.png` (1219 × 170 px, transparan) | Logo wajib | Aturan pemakaian di bagian 3.1 |

**Penting tentang angka ukuran:** font dan ukuran di dokumen ini adalah **hasil pengukuran dari screenshot** (kanvas 1920 px, container ±1140 px, jarak antar baris judul hero ±70 px). Font diperkirakan **Poppins**. Angka final harus dicocokkan lewat DevTools pada preview asli (bagian 11) lalu ditulis di kolom "Terverifikasi".

## 2. Keputusan yang harus dikonfirmasi sebelum mulai

Website existing berjalan di **WordPress + Elementor**, dengan toko online (keranjang, akun Masuk/Register, halaman Produk). Itu memengaruhi cara pemasangan website baru.

| # | Keputusan | Pilihan | Default (disarankan) |
|---|---|---|---|
| 1 | **Lokasi website baru** | **A.** Aplikasi Photo Finder di subdomain/subfolder (mis. `foto.internasional.co.id`), website WordPress lama tetap hidup untuk Produk/Toko dan Berita. **B.** Aplikasi baru **menggantikan** seluruh website di domain utama. | **A.** Opsi B berarti memigrasikan toko (produk, keranjang, akun, pesanan, pembayaran) dan jauh di luar scope Rp3,5 juta; butuh penawaran terpisah |
| 2 | **Sumber kode tampilan** | **1.** Membeli *Shelly – School Website Template (Bootstrap 4 HTML)* di ThemeForest (lisensi resmi), lalu diubah ke view PHP. **2.** Membuat CSS sendiri yang *terinspirasi* layout Shelly (tanpa menyalin kode/aset). | **1** bila anggaran lisensi disetujui; menghemat banyak jam. Jangan menyalin kode/gambar tema tanpa lisensi |
| 3 | **Halaman statis** (Tentang, Cara Pemesanan, Klien, FAQ, Kontak, kebijakan) | Dibuat ulang di aplikasi baru, atau tetap di WordPress dan hanya ditautkan | Dibuat ulang (konten disalin dari website existing) |
| 4 | **Halaman Berita (blog)** | Termasuk / tidak | Tidak termasuk; tautkan ke website lama |
| 5 | **Menu Produk** | Tautkan ke toko lama, atau hanya katalog add-on (cetak/bingkai) | Katalog add-on di aplikasi + tautan ke toko lama untuk kategori lain |
| 6 | **Newsletter** ("Mari Bergabung dengan Kami") | Form email disimpan di database / diganti tombol WhatsApp | Simpan di database (tabel kecil, export CSV) |
| 7 | **Bagian "Teachers"** di Shelly | Dipakai untuk "Tim Fotografer" / dihilangkan | Dihilangkan sampai klien memberi foto + nama tim |
| 8 | **Akun pembeli (Masuk/Register)** | Pakai akun seperti website lama / checkout tanpa akun | Checkout tanpa akun (lebih cepat untuk mahasiswa) |

> Dampak jam: lihat bagian 12. Tulis keputusan akhir di `STEPS.md` bagian "Catatan keputusan".

## 3. Identitas brand

### 3.1 Logo
- File: `logo_color_long.png` (1219 × 170, latar transparan). Simpan di `assets/img/logo.png` dan buat versi 2× untuk layar retina (lebar 600 px) dan favicon.
- Favicon: pakai file existing `https://www.internasional.co.id/wp-content/uploads/2023/01/favicon-144x144-1.png` (unduh lalu simpan lokal).
- Pakai hanya di **latar putih/terang**. Jangan diwarnai ulang, diputar, atau diregangkan.
- Ukuran: tinggi **40–48 px** di header desktop (lebar ±290–340 px), **32 px** di mobile; area kosong di sekeliling minimal setinggi huruf "I".
- Logo yang sama dipakai di footer.

### 3.2 Palet warna (token CSS)

Warna logo diukur dari file logo; warna layout diukur dari screenshot Shelly. Kombinasinya: **struktur dan warna pendukung Shelly, oranye utama dari logo**.

| Token | Hex | Sumber | Pemakaian |
|---|---|---|---|
| `--c-primary` | `#F88000` | Logo (oranye "NASIONAL") | Kata aksen di judul, lingkaran dekorasi, ikon, garis aksen |
| `--c-primary-text` | `#B85400` | Turunan lebih gelap | **Teks oranye kecil**, tautan, harga (agar lolos kontras) |
| `--c-amber` | `#F8A000` | Logo (kotak kuning) | Ujung gradien, hover |
| `--c-yellow` | `#FDC12A` | Shelly | Lingkaran dekorasi kuning |
| `--c-heading` | `#384048` | Logo (teks abu gelap) | Judul |
| `--c-text` | `#494949` | Shelly | Teks isi |
| `--c-link` | `#135E9E` | Shelly (menu) | Menu navigasi, tautan footer, tombol sekunder |
| `--c-bg-soft` | `#F5FCFF` | Shelly | Latar section selang-seling, footer |
| `--c-bg-dark` | `#262626` | Shelly | Bar atas (opsional) |
| `--c-border` | `#E3EEF4` | Turunan | Garis pemisah, border input |
| `--c-success` | `#2FB44A` | Turunan hijau logo | Status sukses (pembayaran berhasil) |
| Gradien CTA | `#F88000 → #FBB12C` (90°) | Shelly disesuaikan logo | Band "Mari Bergabung" |

Aturan kontras (WCAG AA ≈ 4,5 : 1 untuk teks normal):
- Oranye `#F88000` di atas putih hanya ±2,6 : 1. Pakai **hanya untuk judul besar dan dekorasi**. Untuk teks kecil dan tautan gunakan `--c-primary-text`.
- Tombol solid oranye memakai teks gelap `#262626` (bukan putih). Tombol outline: border `--c-primary`, teks `--c-primary-text`.
- Teks di atas gradien oranye: pakai `#262626`, atau perdalam gradien (mis. `#E06D00 → #F59A00`) bila ingin teks putih. Ini sedikit berbeda dari referensi demi keterbacaan. Cek dengan alat kontras sebelum final.
- Verifikasi akhir dengan alat pemeriksa kontras (mis. DevTools "Contrast ratio").

### 3.3 Tipografi (perkiraan dari screenshot, wajib diverifikasi)

Font: **Poppins** (Google Fonts), bobot 400, 500, 600, 700. Fallback: `system-ui, -apple-system, "Segoe UI", Arial, sans-serif`. Disarankan *self-host* file `woff2` (unduh dari google-webfonts-helper) agar cepat dan tidak bergantung pihak ketiga; alternatif: tautan Google Fonts dengan `display=swap`.

| Elemen | Desktop ≥1200 | Tablet 768–991 | Mobile <768 | Bobot | Warna |
|---|---|---|---|---|---|
| H1 (hero) | 62 / 70 px | 46 / 54 | 34 / 42 | 600–700 | `--c-heading`, kata aksen `--c-primary` |
| H2 (judul section) | 38 / 46 px | 32 / 40 | 28 / 36 | 600 | `--c-heading`, kata aksen `--c-primary` |
| H3 | 28 / 36 | 26 / 34 | 24 / 32 | 600 | `--c-heading` |
| H4 (judul band CTA) | 32 / 40 | 28 / 36 | 24 / 32 | 700 | putih/gelap sesuai latar |
| H5 (judul kartu) | 18 / 26 | 18 / 26 | 17 / 25 | 600 | `--c-heading` |
| Teks isi | 16 / 26 | 16 / 26 | 15 / 24 | 400 | `--c-text` |
| Teks kecil / meta | 13–14 / 22 | sama | 13 / 20 | 400 | `--c-text` |
| Menu navigasi | 15 / 24 | 15 | menu mobile 16 | 500 | `--c-link` |
| Tombol | 14 / 20 | sama | sama | 500 | lihat 3.2 |
| Harga | 16 / 24 | sama | sama | 700 | `--c-primary-text` |

Pola judul section: dua warna, kata terakhir beraksen, contoh **"Event Wisuda *Terbaru*"**.

```html
<h2 class="section-title">Event Wisuda <span>Terbaru</span></h2>
```

```css
.section-title { font-size: 38px; line-height: 46px; font-weight: 600; color: var(--c-heading); }
.section-title span { color: var(--c-primary); }
```

### 3.4 Bentuk, jarak, dan efek
| Properti | Nilai |
|---|---|
| Container | 1140 px (Bootstrap), gutter 30 px |
| Breakpoint | 576 / 768 / 992 / 1200 px |
| Jarak antar section | 100 px desktop, 60 px mobile |
| Jarak judul → konten | ±56 px |
| Radius kartu | 20 px; gambar 14–20 px; input 10 px; tombol pill 999 px |
| Bayangan kartu | `0 10px 40px rgba(38,38,38,.07)` |
| Garis aksen | 3 px (kutipan hero, garis bawah kartu kelas) |
| Dekorasi | Lingkaran solid oranye/kuning (80–125 px) dan titik kecil, dipakai hemat |

## 4. Layout global

### 4.1 Header (desktop ≥ 992 px)
Dua baris di dalam container, dipisah garis tipis `--c-border`.
1. **Baris atas:** logo di kiri (tinggi 40–48 px). Di kanan, tiga blok info dengan ikon oranye (outline, 28 px): **Telepon/WhatsApp** (`+62-877-9000-1888`), **Jam Operasional** (isi setelah dikonfirmasi klien), **Lokasi** (Jl. Pasar Minggu Raya KM17 No.5H, Pancoran, Jakarta Selatan 12510). Label tebal 14 px, nilai 13 px.
2. **Baris menu:** item menu 15 px/500 warna `--c-link`; item aktif diberi garis bawah 3 px (`--c-primary`). Dropdown (caret kecil) untuk **Produk**. Di kanan: ikon sosial bulat outline oranye (32 px): Facebook, Instagram, Line, WhatsApp.
3. Mobile/tablet: logo + tombol hamburger; menu membuka panel samping; info kontak pindah ke dalam panel. Header boleh *sticky* (tinggi mengecil saat scroll).

**Menu (mengikuti website existing, ditambah menu baru):**

`Beranda · Cari Foto Wisuda · Tentang Kami · Cara Pemesanan · Klien Kami · Produk ▾ · FAQ · Kontak Kami`

Menu "Cari Foto Wisuda" mengarah ke daftar event (aplikasi). Ikon keranjang dan Masuk/Register dari website lama **tidak dipakai** (checkout tanpa akun).

### 4.2 Footer
Latar `--c-bg-soft`. Kolom: (1) logo + tagline, ikon sosial; (2) **Kontak** (email, telepon, alamat, dengan ikon oranye); (3) **Navigasi** (Tentang Kami, Cara Pemesanan, Klien Kami, Kontak Kami, Berita, FAQ); (4) **Produk** (kategori). Tautan footer berwarna `--c-link` dengan strip kecil di depan, seperti "Quick Links" Shelly. Garis pemisah, lalu baris bawah: copyright kiri (13 px), ikon sosial kanan, dan tautan **Terms of Service, Privacy, Refund Policy**.

### 4.3 Elemen melayang
Tombol **WhatsApp** melayang di pojok kanan bawah (menggantikan widget "Halo, Ada yang bisa kami bantu?"), tautan: `https://api.whatsapp.com/send/?phone=6287790001888&text=Halo%2C+Saya+mau+tanya..`.

## 5. Beranda: peta section Shelly → konten Internasional

Urutan dan gaya mengikuti Shelly. Data dinamis diambil dari database aplikasi.

| # | Section Shelly | Layout (ringkas) | Isi untuk Internasional |
|---|---|---|---|
| 1 | **Hero** | 2 kolom. Kiri: H1 (kata terakhir beraksen), paragraf dengan garis oranye 3 px di kiri, kotak pencarian pill (tinggi ±56 px, border biru muda, ikon cari di kanan). Kanan: kumpulan foto bulat (±250, 200, 150, 100 px) + lingkaran oranye (±125 px) dan kuning (±80 px) | H1: **"Dapatkan Foto Wisudamu *Tanpa Harus Keluar Rumah*"**. Paragraf: "Bersama Internasional abadikan momen spesialmu menjadi lebih berkesan dan tidak terlupakan!". Kotak pencarian: **"Cari universitas / event wisuda"** (menyaring event aktif). Tombol: **Cari Foto Saya** (utama) dan **Pelajari** (sekunder). Foto bulat: foto wisuda asli dari klien |
| 2 | Pembatas gelombang (SVG) | Hero → section berlatar `--c-bg-soft` | Pakai SVG gelombang yang sama gayanya |
| 3 | *(tambahan)* **Telah dipercaya oleh** | Baris logo klien, abu-abu lalu berwarna saat hover, slider otomatis | 14 logo klien dari website existing (unduh dari halaman Klien Kami) |
| 4 | **Welcome to…** (3 kartu; kartu tengah lebih tinggi dengan foto bulat dan tombol outline "Learn more") | Judul tengah + subjudul + 3 kartu | **"Kenapa *Internasional*"**. Tiga kartu dari halaman Tentang Kami: **Sejak 1987** (berdiri oleh 2 personel, kini tumbuh dalam jumlah personel dan klien), **Melayani Seluruh Indonesia** (spesialis upacara kelulusan dan kebutuhannya), **Fotografer Berpengalaman** (lebih dari dua puluh tahun, ribuan wisudawan/wati). Tombol kartu tengah: "Pelajari" |
| 5 | **Upcoming Event** | Kiri: judul + paragraf + kolase foto bulat sudut; kanan: 3 kartu event bertumpuk, digeser selang-seling | **"Event Wisuda *Terbaru*"**. Kartu event dari tabel `events` berstatus `active`: chip tanggal, chip jumlah foto, nama universitas + event, lokasi (ikon pin oranye), harga "mulai Rp…" di kanan, tombol "Cari Foto" |
| 6 | **Our Classes** (slider 3 kartu) | Gambar atas, garis oranye di bawah gambar, meta, judul, baris bawah, panah slider bulat outline | **"Produk & *Add-on*"**. Kartu dari tabel `products` (cetak, bingkai): foto produk, nama, harga (oranye). Tombol outline "Lihat Semua Produk" dan panah slider |
| 7 | **Study Process Gallery** | Kolase gambar bulat sudut berukuran beragam + titik dekorasi | **"Galeri *Momen Wisuda*"**: foto contoh dari klien (versi ber-watermark) |
| 8 | **Our Awesome Teachers** (4 kartu foto) | Foto potret + tombol share bulat oranye + nama + peran biru | Dilewati (keputusan #7). Bila dipakai: "Tim *Fotografer*" |
| 9 | **Band CTA** (gradien oranye, sudut membulat 30 px, lingkaran dekorasi) | Kiri judul + paragraf; kanan form (nama, email, pesan) + tombol biru | **"Mari Bergabung *dengan Kami*"**: "Masukkan Email Anda Untuk Mendapatkan Berita Terbaru & Diskon Spesial". Satu field email + tombol **Berlangganan** (teks dari website existing) |
| 10 | **Footer** | Lihat 4.2 | Data kontak dan tautan existing |

Aturan gambar: foto hero/galeri harus **foto wisuda asli** dari klien (jangan memakai foto demo Shelly, itu berlisensi). Format WebP, sisi panjang maks 1200 px (kualitas ±80), `loading="lazy"`, `alt` deskriptif, `object-fit: cover` untuk bentuk bulat/sudut membulat.

## 6. Halaman lain

| Halaman | Path | Layout | Isi |
|---|---|---|---|
| Tentang Kami | `/tentang-kami` | Banner judul + breadcrumb "Home / Tentang Kami"; gambar + 2 paragraf | Salin dari `/about/` (gambar `about-img-1.jpg`). **Periksa ejaan**: teks asli memuat beberapa salah ketik |
| Cara Pemesanan | `/cara-pemesanan` | Langkah bernomor (lingkaran oranye) + ilustrasi | **Tulis ulang** untuk alur baru: pilih event → upload selfie → pilih foto/paket + add-on → bayar → download/pesanan dikirim. Alur lama (Daftar → Verifikasi Email → Keranjang → Checkout) tidak berlaku |
| Klien Kami | `/klien-kami` | Judul "Telah Dipercaya oleh Banyak Klien" + grid logo | Logo klien dari website existing |
| Produk | `/produk` | Grid kartu produk, filter kategori | Kategori existing: Album & Bingkai Foto, Dokumentasi Acara Penting, Jas Almamater, Trophy & Medali, UBSI dan UNM, Uni. Gunadarma. Di aplikasi baru hanya add-on; kategori lain ditautkan ke toko lama (keputusan #5) |
| FAQ | `/faq` | Akordeon | Salin dari `/faq/` lalu **perbarui** (bagian 8.2) |
| Kontak Kami | `/kontak` | Info kontak + peta (tautan Google Maps) + tombol WhatsApp | Data pada bagian 8.1. Periksa halaman `/contact/` lama untuk formulir bila ada |
| Terms / Privasi / Refund | `/terms`, `/privasi`, `/refund` | Halaman teks | Salin dari `/term/`, `/privacy-policy/`, `/refund/`; **tambahkan** bagian data wajah (consent, retensi) pada Privasi |
| Berita | tidak termasuk | – | Tautan ke website lama |

## 7. Halaman aplikasi Photo Finder dengan gaya yang sama

Gunakan komponen yang sama (font, warna, kartu, tombol pill, judul dua warna) agar terasa satu website.

| Halaman | Rancangan |
|---|---|
| Daftar event (`/event`) | Judul "Pilih *Event Wisuda*", kotak cari, grid kartu event (gaya kartu event Shelly) |
| Halaman event (`/e/{slug}`) | Banner judul; kartu putih membulat berisi: penjelasan 3 langkah, **checkbox consent**, tombol unggah/ambil selfie (pill oranye), tips "satu wajah, cahaya cukup" |
| Hasil pencarian (`/r/{token}`) | Grid foto ber-watermark bersudut membulat; pilih dengan centang bulat oranye; bar bawah menempel: jumlah dipilih + total + tombol "Lanjut" |
| Checkout | Dua kolom: kiri form (data pembeli, add-on, alamat, kurir), kanan kartu ringkasan harga (foto, add-on, ongkir, total) |
| Status pesanan | Kartu status berwarna (`--c-success` untuk berhasil), daftar foto dan tombol download |
| Admin | **Bootstrap standar** dengan logo dan warna primer; tidak perlu meniru Shelly (hemat jam) |

Tombol:
- Utama (solid): latar `--c-primary`, teks `#262626`, radius pill, padding 10 × 28 px, hover `--c-amber`.
- Sekunder (outline): border 1,5 px `--c-primary`, teks `--c-primary-text`, hover latar `--c-primary` + teks `#262626`.
- Biru (aksi form/CTA): latar `--c-link`, teks putih, radius 8 px.

## 8. Konten dari website existing (bank konten)

### 8.1 Data bisnis (siap dipakai)
| Item | Isi |
|---|---|
| Nama | Internasional Garment & Graduation Photo |
| Tagline | "Bersama Internasional abadikan momen spesialmu menjadi lebih berkesan dan tidak terlupakan!" |
| Deskripsi meta | "Dapatkan Foto Wisudamu Tanpa Harus Keluar Rumah. Bersama Internasional abadikan momen spesialmu menjadi lebih berkesan dan tidak terlupakan!" |
| Email | info@internasional.co.id |
| Telepon / WhatsApp | +62-877-9000-1888 |
| Alamat | Jalan Pasar Minggu Raya KM17 No.5H, Pancoran, Jakarta Selatan 12510, Indonesia |
| Facebook | https://www.facebook.com/internasionalphoto/ |
| Instagram | https://www.instagram.com/internasionalphoto/ |
| Line | https://line.me/R/ti/p/%40cnq9662y |
| WhatsApp | https://api.whatsapp.com/send/?phone=6287790001888&text=Halo%2C+Saya+mau+tanya.. |
| Blog lama | http://internasionalphoto.blogspot.com/ |
| Teks newsletter | "Mari Bergabung dengan Kami. Masukkan Email Anda Untuk Mendapatkan Berita Terbaru & Diskon Spesial" |
| Berdiri | 1987 (2 personel), >20 tahun pengalaman, melayani seluruh Indonesia |
| Hak cipta | "© 2026 Internasional's. All rights reserved" (perbarui tahun) |

**Belum ada di website existing (tanyakan ke klien):** jam operasional, nama-nama klien (logo di website tidak memiliki teks), foto tim, daftar produk beserta harga dan berat/ukuran (untuk ongkir), serta gaya "Berita".

### 8.2 FAQ yang harus diperbarui
Beberapa jawaban lama berlaku untuk sistem **stand dan transfer ATM**, bukan untuk website baru:

| Pertanyaan lama | Perubahan |
|---|---|
| "Apakah saya dapat memesan foto-foto ini online?" (lama: tidak, sistem baru sedang dibuat) | Jawab: **bisa**, lewat website (cari foto dengan selfie) |
| "Apakah stand pembayaran menerima cash?" (lama: hanya transfer ATM, tukar bukti) | Ganti: pembayaran online lewat Midtrans (VA, QRIS, e-wallet, kartu sesuai yang diaktifkan); tidak perlu tukar kwitansi |
| "Apakah orang lain bisa mewakilkan?" / "Berapa lama sebelum foto siap diambil?" / "Bila kwitansi hilang" | Sesuaikan: file HD diunduh lewat tautan; barang cetak/bingkai dikirim; bukti bayar lewat email/halaman pesanan |
| "Apakah saya masih bisa mendapatkan foto jika lulus setahun lalu?" (lama: dijamin **6 bulan** sejak wisuda) | Selaraskan dengan retensi sistem: isi `events.retention_until` default **event_date + 6 bulan** (konfirmasi klien) |
| FAQ toga dan jaket alma mater | Tetap (bisnis garmen), cukup disalin |

## 9. Perubahan database untuk kebutuhan tampilan

Simpan sebagai `database/migrations/002_design_fields.sql`:

```sql
ALTER TABLE events
  ADD COLUMN venue VARCHAR(150) NULL AFTER event_date,
  ADD COLUMN cover_image VARCHAR(255) NULL AFTER venue,
  ADD COLUMN logo_path VARCHAR(255) NULL AFTER cover_image;

ALTER TABLE products
  ADD COLUMN image_path VARCHAR(255) NULL AFTER description;

CREATE TABLE newsletter_subscribers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL UNIQUE,
  ip_hash CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

Form admin event/produk ditambah kolom unggah gambar (validasi tipe dan ukuran, simpan di `public_html/uploads/`). Rute tambahan: `POST /newsletter`, serta halaman statis pada bagian 6.

## 10. Struktur aset frontend

```
public_html/assets/
├── css/
│   ├── tokens.css        <- variabel warna, font, radius (bagian 3)
│   ├── base.css          <- reset, tipografi, tombol
│   ├── components.css    <- header, footer, kartu, chip, slider
│   └── pages.css         <- gaya khusus per halaman
├── js/
│   ├── main.js           <- menu mobile, header sticky
│   └── slider.js         <- slider sederhana (atau Swiper via CDN)
├── fonts/                <- Poppins woff2 (bila self-host)
└── img/
    ├── logo.png, logo@2x.png, favicon.png
    ├── clients/          <- logo klien
    ├── gallery/          <- foto kolase
    └── decor/            <- gelombang SVG, titik, lingkaran
```

Token minimum (`tokens.css`):

```css
:root {
  --c-primary: #F88000;  --c-primary-text: #B85400;  --c-amber: #F8A000;  --c-yellow: #FDC12A;
  --c-heading: #384048;  --c-text: #494949;  --c-link: #135E9E;
  --c-bg-soft: #F5FCFF;  --c-bg-dark: #262626;  --c-border: #E3EEF4;  --c-success: #2FB44A;
  --font-main: "Poppins", system-ui, -apple-system, "Segoe UI", Arial, sans-serif;
  --radius-card: 20px;   --radius-input: 10px;   --radius-pill: 999px;
  --shadow-card: 0 10px 40px rgba(38, 38, 38, .07);
  --gradient-cta: linear-gradient(90deg, #F88000, #FBB12C);
}
body { font-family: var(--font-main); font-size: 16px; line-height: 26px; color: var(--c-text); }
```

Bootstrap: bila memakai template HTML Shelly (keputusan #2 opsi 1), ikuti versi Bootstrap bawaannya (4). Bila membuat sendiri, gunakan Bootstrap 5. Satu versi saja untuk seluruh situs.

## 11. Cara memverifikasi font dan ukuran dari preview Shelly

1. Buka preview Shelly di Chrome (resolusi layar 1920 px lebar, zoom 100%).
2. Klik kanan pada elemen (judul hero, menu, paragraf, tombol, harga) → **Inspect**.
3. Di tab **Computed**, catat `font-family`, `font-size`, `font-weight`, `line-height`, `color`.
4. Isi tabel di bawah, lalu ganti angka di bagian 3.3 bila berbeda.

| Elemen | font-family | size | weight | line-height | color | Terverifikasi |
|---|---|---|---|---|---|---|
| H1 hero | | | | | | ☐ |
| H2 judul section | | | | | | ☐ |
| Menu navigasi | | | | | | ☐ |
| Teks isi | | | | | | ☐ |
| Judul kartu | | | | | | ☐ |
| Tombol | | | | | | ☐ |
| Harga | | | | | | ☐ |

## 12. Dampak ke jam kerja dan urutan pengerjaan

Estimasi kasar (belum divalidasi):

| Pekerjaan | Dari nol (CSS sendiri) | Dari template HTML berlisensi |
|---|---|---|
| Design system (tokens, tipografi, tombol, kartu) + header/footer | ±8–10 jam | ±4–6 jam |
| Beranda (10 section, responsif) | ±8–12 jam | ±5–8 jam |
| Halaman statis (Tentang, Cara Pemesanan, Klien, FAQ, Kontak, kebijakan) | ±6–8 jam | ±4–6 jam |
| Halaman aplikasi (event, selfie, galeri, checkout, status) bergaya sama | ±6–8 jam | ±4–6 jam |
| **Total tambahan** | **±28–38 jam** | **±17–26 jam** |

Angka ini **di atas** estimasi awal (±106–134 jam) karena scope awal hanya menyebut "pakai template Bootstrap". Pastikan klien menyetujui perubahan ini, atau kurangi cakupan (mis. halaman statis tetap di WordPress).

Urutan kerja (selaras `STEPS.md`):
- **Minggu 1:** tokens, tipografi, header, footer, WhatsApp melayang.
- **Minggu 3:** beranda dan halaman aplikasi sisi mahasiswa (event, selfie, galeri).
- **Minggu 4–5:** checkout dan status pesanan bergaya sama.
- **Minggu 6:** halaman statis, uji responsif, optimasi gambar.

## 13. Checklist QA desain
- [ ] Logo tampil tajam (retina), tidak terdistorsi, di header dan footer
- [ ] Font Poppins termuat (bobot 400/500/600/700); tidak ada lonjakan layout saat memuat
- [ ] Ukuran font sesuai tabel 3.3 (sudah diverifikasi bagian 11)
- [ ] Warna sesuai token; teks kecil oranye memakai `--c-primary-text`
- [ ] Layout sesuai referensi di 1920, 1366, 1024, 768, 390 px
- [ ] Tidak ada scroll horizontal di mobile; tombol minimal 44 px tinggi
- [ ] Semua gambar punya `alt`, di-*lazy load*, ukuran file wajar (< 200 KB per foto galeri)
- [ ] Menu mobile, dropdown Produk, slider, akordeon FAQ berfungsi
- [ ] Tautan sosial, WhatsApp, email, dan telepon benar
- [ ] Teks bebas salah ketik (periksa ulang konten yang disalin dari website lama)
- [ ] Skor Lighthouse mobile (Performance/Accessibility) dicek dan dicatat
- [ ] Tidak ada gambar, ikon, atau kode dari Shelly yang dipakai tanpa lisensi
