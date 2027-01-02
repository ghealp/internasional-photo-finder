<?php
/**
 * Halaman FAQ (DESIGN.md bagian 6 dan 8.2). Jawaban disesuaikan dengan alur baru.
 */
$faqs = [
    [
        'q' => 'Apakah saya dapat memesan foto wisuda secara online?',
        'a' => 'Bisa. Cari foto Anda lewat website: pilih event wisuda, upload selfie, lalu pilih foto yang ingin dibeli. Pembayaran dilakukan online.',
    ],
    [
        'q' => 'Bagaimana cara mencari foto saya?',
        'a' => 'Buka menu Cari Foto Wisuda, pilih universitas dan event Anda, centang persetujuan, lalu upload selfie. Foto yang cocok akan tampil dengan watermark.',
    ],
    [
        'q' => 'Apakah foto selfie saya disimpan?',
        'a' => 'Tidak. Selfie hanya diproses di memori server untuk mencocokkan wajah dan tidak disimpan di disk, database, atau log. Lihat Kebijakan Privasi untuk penjelasan lengkap.',
    ],
    [
        'q' => 'Bagaimana cara membayar pesanan?',
        'a' => 'Pembayaran dilakukan online lewat Midtrans, misalnya virtual account, QRIS, e-wallet, atau kartu sesuai metode yang aktif. Anda tidak perlu menukar bukti transfer dengan kwitansi.',
    ],
    [
        'q' => 'Apakah saya bisa diwakilkan oleh orang lain?',
        'a' => 'Bisa. Anda cukup membagikan tautan pesanan kepada orang yang membantu Anda. Untuk pesanan yang dikirim, isi nama dan alamat penerima saat checkout.',
    ],
    [
        'q' => 'Berapa lama foto siap diunduh?',
        'a' => 'Setelah pembayaran diterima, file foto HD dapat langsung diunduh dari halaman status pesanan. Tautan unduhan juga dikirim ke email Anda.',
    ],
    [
        'q' => 'Bagaimana bila saya kehilangan bukti pembayaran atau tautan pesanan?',
        'a' => 'Bukti bayar tersedia di halaman status pesanan dan email konfirmasi. Bila tautan hilang, hubungi kami lewat WhatsApp atau email dengan menyebut nama dan tanggal event.',
    ],
    [
        'q' => 'Apakah stand pembayaran menerima cash?',
        'a' => 'Tidak. Semua pembayaran pesanan website dilakukan online lewat Midtrans, sehingga tidak ada pembayaran tunai atau penukaran kwitansi di stand.',
    ],
    [
        'q' => 'Apakah harga sudah termasuk add-on dan pengiriman?',
        'a' => 'Harga foto dan add-on tercantum di halaman event dan checkout. Ongkir dihitung dari alamat tujuan dan ditampilkan sebelum Anda membayar.',
    ],
    [
        'q' => 'Apakah saya masih bisa mendapatkan foto jika saya lulus setahun yang lalu?',
        'a' => 'Foto disimpan selama masa retensi event, umumnya enam bulan sejak wisuda. Setelah masa itu data wajah dihapus. Hubungi kami untuk memeriksa ketersediaan foto Anda.',
    ],
    [
        'q' => 'Bagaimana bila barang cetak atau bingkai rusak atau salah kirim?',
        'a' => 'Barang yang rusak atau salah dapat diganti. Lihat halaman Kebijakan Refund dan hubungi kami dengan menyertakan kode pesanan serta foto barang.',
    ],
    [
        'q' => 'Apakah ukuran yang tersedia untuk jubah toga dan jaket alma mater?',
        'a' => 'Ukuran yang biasanya tersedia adalah XS, S, M, L, XL, LL, dan LLL. Kami juga dapat menyesuaikan ukuran untuk permintaan khusus.',
    ],
    [
        'q' => 'Berapa lama waktu yang diperlukan untuk toga atau jaket yang disampaikan?',
        'a' => 'Waktu pengerjaan bergantung pada jumlah pesanan. Sebagai gambaran, pesanan 1.000 set toga wisuda membutuhkan waktu maksimal dua bulan, termasuk pengiriman.',
    ],
    [
        'q' => 'Apakah ada jumlah minimum untuk pemesanan?',
        'a' => 'Tidak ada. Kami menerima semua pesanan tanpa jumlah minimal.',
    ],
    [
        'q' => 'Apakah kami bisa mendapat contoh sebelum memutuskan pemesanan?',
        'a' => 'Bisa. Kami memahami pentingnya contoh untuk memastikan kualitas produk. Hubungi kami untuk mengatur pengiriman contoh.',
    ],
    [
        'q' => 'Bisakah kami meminta desain khusus untuk toga atau jaket alma mater?',
        'a' => 'Bisa. Toga dan jaket almamater menunjukkan keunikan setiap universitas atau sekolah. Kami membantu menjaga keunikan tersebut sesuai permintaan.',
    ],
];
?>
<section class="page-banner">
    <div class="container">
        <nav class="breadcrumb-nav" aria-label="Breadcrumb">
            <a href="<?= e(url('/')) ?>">Beranda</a> <span>/</span>
            <span>FAQ</span>
        </nav>
        <h1>Pertanyaan yang <span>Sering Ditanyakan</span></h1>
        <p>Jawaban singkat untuk pertanyaan umum tentang foto wisuda dan pemesanan.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="faq-list">
            <?php foreach ($faqs as $i => $faq): ?>
                <details class="faq-item"<?= $i === 0 ? ' open' : '' ?>>
                    <summary><?= e($faq['q']) ?></summary>
                    <div class="faq-body">
                        <p><?= e($faq['a']) ?></p>
                    </div>
                </details>
            <?php endforeach; ?>
        </div>
        <div class="section-cta">
            <p class="text-small">Belum menemukan jawaban? <a href="<?= e(url('/kontak')) ?>">Hubungi kami</a>.</p>
        </div>
    </div>
</section>
