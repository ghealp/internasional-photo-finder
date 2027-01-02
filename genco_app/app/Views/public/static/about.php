<?php
/** Halaman Tentang Kami (DESIGN.md bagian 6). */
?>
<section class="page-banner">
    <div class="container">
        <nav class="breadcrumb-nav" aria-label="Breadcrumb">
            <a href="<?= e(url('/')) ?>">Beranda</a> <span>/</span>
            <span>Tentang Kami</span>
        </nav>
        <h1>Tentang <span>Kami</span></h1>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="about-grid">
            <div class="about-media">
                <img src="<?= e(url('/assets/img/about.webp')) ?>" alt="Dokumentasi layanan foto wisuda Internasional Garment &amp; Graduation Photo" width="800" height="1200" loading="lazy">
            </div>
            <div>
                <h2 class="section-title">Internasional Garment &amp; <span>Graduation Photo</span></h2>
                <p>Internasional Garment &amp; Graduation Photo berdiri dan dibentuk oleh dua personel pada tahun 1987. Sejak itu, Internasional tumbuh, baik dalam jumlah personel maupun jumlah klien. Kami menerima sambutan hangat dari universitas dan wisudawan/wati atas kualitas layanan dan komitmen kami dalam menjalani bisnis. Melayani seluruh Indonesia, Internasional berspesialisasi dalam menangani upacara kelulusan dan segala kebutuhannya. Untuk mengabadikan keberhasilan Anda, izinkan fotografer profesional Internasional mengabadikan momen berharga pada hari spesial Anda.</p>
                <p>Tim fotografer kami terdiri dari staf yang berpengalaman dan berdedikasi tinggi. Dengan menggabungkan kegembiraan dan keindahan pada hari spesial, foto kenangan akan menjadi memori yang berharga. Dengan lebih dari dua puluh tahun pengalaman dan ribuan wisudawan/wati, kami mengabadikan kenangan indah Anda. Kami siap menangani kebutuhan foto wisuda Anda secara profesional, ramah, dan fleksibel. Hari kelulusan adalah salah satu hari terpenting dalam hidup Anda; mengabadikannya dengan foto kenangan adalah pilihan terbaik.</p>
                <div class="about-highlights">
                    <span class="chip">Sejak 1987</span>
                    <span class="chip">Lebih dari 20 tahun</span>
                    <span class="chip">Melayani seluruh Indonesia</span>
                </div>
                <div class="about-actions">
                    <a class="btn-main" href="<?= e(url('/event')) ?>">Cari Foto Wisuda</a>
                    <a class="btn-outline" href="<?= e(url('/kontak')) ?>">Hubungi Kami</a>
                </div>
            </div>
        </div>
    </div>
</section>
