<?php
/** Halaman Kontak Kami (DESIGN.md bagian 6 dan 8.1). */
$waLink = 'https://api.whatsapp.com/send/?phone=6287790001888&text=Halo%2C+Saya+mau+tanya..';
$mapsLink = 'https://www.google.com/maps/search/?api=1&query=Jalan+Pasar+Minggu+Raya+KM17+No.5H+Pancoran+Jakarta+Selatan+12510';
$socials = [
    ['label' => 'Facebook', 'href' => 'https://www.facebook.com/internasionalphoto/'],
    ['label' => 'Instagram', 'href' => 'https://www.instagram.com/internasionalphoto/'],
    ['label' => 'Line', 'href' => 'https://line.me/R/ti/p/%40cnq9662y'],
    ['label' => 'WhatsApp', 'href' => $waLink],
];
$iconPin = '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.5 7-11a7 7 0 1 0-14 0c0 5.5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5" fill="none" stroke="currentColor" stroke-width="2"/></svg>';
$iconMail = '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="m4 7 8 6 8-6"/></svg>';
$iconPhone = '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M5 4h3l2 5-2 1a11 11 0 0 0 6 6l1-2 5 2v3a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/></svg>';
$iconClock = '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M12 7v5l3 2"/></svg>';
?>
<section class="page-banner">
    <div class="container">
        <nav class="breadcrumb-nav" aria-label="Breadcrumb">
            <a href="<?= e(url('/')) ?>">Beranda</a> <span>/</span>
            <span>Kontak Kami</span>
        </nav>
        <h1>Kontak <span>Kami</span></h1>
        <p>Hubungi kami bila ada pertanyaan tentang foto wisuda atau pesanan Anda.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="contact-grid">
            <article class="card-soft contact-card">
                <h5>Informasi Kontak</h5>
                <ul class="contact-list">
                    <li>
                        <span class="info-icon"><?= $iconPin ?></span>
                        <span>
                            <strong>Alamat</strong><br>
                            Jalan Pasar Minggu Raya KM17 No.5H, Pancoran, Jakarta Selatan 12510, Indonesia
                        </span>
                    </li>
                    <li>
                        <span class="info-icon"><?= $iconMail ?></span>
                        <span>
                            <strong>Email</strong><br>
                            <a href="mailto:info@internasional.co.id">info@internasional.co.id</a>
                        </span>
                    </li>
                    <li>
                        <span class="info-icon"><?= $iconPhone ?></span>
                        <span>
                            <strong>Telepon / WhatsApp</strong><br>
                            <a href="tel:+6287790001888">+62-877-9000-1888</a>
                        </span>
                    </li>
                    <li>
                        <span class="info-icon"><?= $iconClock ?></span>
                        <span>
                            <strong>Jam Operasional</strong><br>
                            Senin &ndash; Sabtu, 08.00&ndash;17.00 WIB
                        </span>
                    </li>
                </ul>
            </article>

            <article class="card-soft contact-card">
                <h5>Hubungi Kami</h5>
                <p>Kami siap membantu Anda. Kirim pesan lewat WhatsApp atau kunjungi kantor kami.</p>
                <div class="contact-actions">
                    <a class="btn-main" href="<?= e($waLink) ?>" target="_blank" rel="noopener">Chat WhatsApp</a>
                    <a class="btn-outline" href="<?= e($mapsLink) ?>" target="_blank" rel="noopener">Buka Google Maps</a>
                </div>
                <h5 class="contact-social-title">Media Sosial</h5>
                <ul class="contact-list contact-socials">
                    <?php foreach ($socials as $s): ?>
                        <li><a href="<?= e($s['href']) ?>" target="_blank" rel="noopener"><?= e($s['label']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </article>
        </div>
    </div>
</section>
