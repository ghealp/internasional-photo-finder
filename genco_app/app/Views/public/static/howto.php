<?php
/** Halaman Cara Pemesanan untuk alur baru (DESIGN.md bagian 6). */
$steps = [
    [
        'title' => 'Pilih Event Wisuda',
        'text' => 'Buka halaman Cari Foto Wisuda, lalu pilih universitas dan event wisuda Anda.',
    ],
    [
        'title' => 'Upload Selfie',
        'text' => 'Centang persetujuan, lalu unggah selfie atau ambil foto langsung dari kamera. Cukup satu wajah dengan cahaya yang cukup. Selfie tidak disimpan.',
    ],
    [
        'title' => 'Pilih Foto atau Paket',
        'text' => 'Lihat foto yang cocok, lalu pilih foto satuan atau paket semua foto. Tambahkan add-on cetak atau bingkai bila diperlukan.',
    ],
    [
        'title' => 'Bayar Online',
        'text' => 'Periksa rincian harga, lalu bayar lewat Midtrans (virtual account, QRIS, e-wallet, atau kartu). Anda tidak perlu menukar kwitansi.',
    ],
    [
        'title' => 'Download dan Pengiriman',
        'text' => 'Setelah pembayaran diterima, file HD dapat diunduh dari halaman pesanan. Add-on cetak dan bingkai dikirim ke alamat Anda.',
    ],
];
?>
<section class="page-banner">
    <div class="container">
        <nav class="breadcrumb-nav" aria-label="Breadcrumb">
            <a href="<?= e(url('/')) ?>">Beranda</a> <span>/</span>
            <span>Cara Pemesanan</span>
        </nav>
        <h1>Cara <span>Pemesanan</span></h1>
        <p>Pesan foto wisuda Anda dalam lima langkah.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <ol class="howto-list">
            <?php foreach ($steps as $i => $step): ?>
                <li class="howto-step">
                    <span class="howto-num" aria-hidden="true"><?= $i + 1 ?></span>
                    <div>
                        <h5><?= e($step['title']) ?></h5>
                        <p><?= e($step['text']) ?></p>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
        <div class="section-cta">
            <a class="btn-main" href="<?= e(url('/event')) ?>">Cari Foto Saya</a>
        </div>
    </div>
</section>
