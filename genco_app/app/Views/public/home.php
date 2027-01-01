<?php
/**
 * Beranda publik (DESIGN.md bagian 5; STEPS.md 3.1).
 * @var list<array<string,mixed>> $events event aktif
 */
$events = is_array($data['events'] ?? null) ? $data['events'] : [];
?>
<section class="home-hero">
    <div class="container">
        <div class="home-hero-grid">
            <div class="home-hero-text">
                <h1>Dapatkan Foto Wisudamu <span>Tanpa Harus Keluar Rumah</span></h1>
                <p class="home-hero-lead">Bersama Internasional abadikan momen spesialmu menjadi lebih berkesan dan tidak terlupakan!</p>
                <form class="home-search" action="<?= e(url('/event')) ?>" method="get" role="search">
                    <label class="visually-hidden" for="homeSearchInput">Cari universitas / event wisuda</label>
                    <input class="form-control" id="homeSearchInput" type="search" name="q" placeholder="Cari universitas / event wisuda" maxlength="100">
                    <button class="btn-main" type="submit">Cari Foto Saya</button>
                </form>
                <div class="home-hero-actions">
                    <a class="btn-outline" href="<?= e(url('/event')) ?>">Pelajari</a>
                </div>
            </div>
            <div class="home-hero-art" aria-hidden="true">
                <span class="art-circle art-orange"></span>
                <span class="art-circle art-yellow"></span>
                <span class="art-circle art-soft"></span>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <h2 class="section-title">Kenapa <span>Internasional</span></h2>
            <p>Pengalaman lebih dari dua puluh tahun melayani wisudawan dan wisudawati di seluruh Indonesia.</p>
        </div>
        <div class="why-grid">
            <article class="card-soft why-card">
                <h5>Sejak 1987</h5>
                <p>Berdiri oleh dua personel dan kini tumbuh dalam jumlah personel serta klien yang terus bertambah.</p>
            </article>
            <article class="card-soft why-card why-card-highlight">
                <h5>Melayani Seluruh Indonesia</h5>
                <p>Spesialis upacara kelulusan dan semua kebutuhan wisuda Anda, dari foto sampai perlengkapan.</p>
                <a class="btn-outline" href="<?= e(url('/tentang-kami')) ?>">Pelajari</a>
            </article>
            <article class="card-soft why-card">
                <h5>Fotografer Berpengalaman</h5>
                <p>Lebih dari dua puluh tahun mengabadikan momen kelulusan ribuan wisudawan dan wisudawati.</p>
            </article>
        </div>
    </div>
</section>

<section class="section section-soft">
    <div class="container">
        <div class="section-head">
            <h2 class="section-title">Event Wisuda <span>Terbaru</span></h2>
            <p>Pilih event wisuda Anda, upload selfie, dan temukan foto Anda dalam hitungan menit.</p>
        </div>

        <?php if ($events === []): ?>
            <div class="card-soft empty-state">
                <p>Belum ada event yang dibuka untuk pencarian. Silakan hubungi kami lewat WhatsApp untuk informasi terbaru.</p>
            </div>
        <?php else: ?>
            <div class="event-grid">
                <?php foreach ($events as $ev): ?>
                    <?php require __DIR__ . '/events/_card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="section-cta">
            <a class="btn-outline" href="<?= e(url('/event')) ?>">Lihat Semua Event</a>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="cta-band">
            <div>
                <h4>Mari Bergabung <span>dengan Kami</span></h4>
                <p>Masukkan Email Anda Untuk Mendapatkan Berita Terbaru &amp; Diskon Spesial</p>
            </div>
            <a class="btn-blue" href="https://api.whatsapp.com/send/?phone=6287790001888&amp;text=Halo%2C+Saya+mau+tanya.." target="_blank" rel="noopener">Hubungi Kami</a>
        </div>
    </div>
</section>
