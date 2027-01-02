<?php
/**
 * Layout publik (DESIGN.md bagian 4).
 * Data: $data['title'], $data['meta_description'], $data['content'], $data['active'].
 * Layout ini tidak memakai database agar halaman 500 tetap bisa tampil.
 */
$siteName = 'Internasional Garment & Graduation Photo';
$title = (string) ($data['title'] ?? '');
$pageTitle = $title !== '' ? $title . ' - ' . $siteName : $siteName;
$metaDescription = (string) ($data['meta_description'] ?? 'Dapatkan Foto Wisudamu Tanpa Harus Keluar Rumah. Bersama Internasional abadikan momen spesialmu menjadi lebih berkesan dan tidak terlupakan!');
$active = (string) ($data['active'] ?? '');
$waLink = 'https://api.whatsapp.com/send/?phone=6287790001888&text=Halo%2C+Saya+mau+tanya..';

$menuItems = [
    ['key' => 'beranda', 'label' => 'Beranda', 'href' => url('/')],
    ['key' => 'event', 'label' => 'Cari Foto Wisuda', 'href' => url('/event')],
    ['key' => 'tentang', 'label' => 'Tentang Kami', 'href' => url('/tentang-kami')],
    ['key' => 'cara', 'label' => 'Cara Pemesanan', 'href' => url('/cara-pemesanan')],
    ['key' => 'klien', 'label' => 'Klien Kami', 'href' => url('/klien-kami')],
    ['key' => 'faq', 'label' => 'FAQ', 'href' => url('/faq')],
    ['key' => 'kontak', 'label' => 'Kontak Kami', 'href' => url('/kontak')],
];
$productLinks = [
    ['label' => 'Add-on Cetak & Bingkai', 'href' => url('/produk')],
    ['label' => 'Album & Bingkai Foto', 'href' => 'https://www.internasional.co.id/'],
    ['label' => 'Jas Almamater', 'href' => 'https://www.internasional.co.id/'],
    ['label' => 'Trophy & Medali', 'href' => 'https://www.internasional.co.id/'],
];

$socials = [
    ['label' => 'Facebook', 'href' => 'https://www.facebook.com/internasionalphoto/', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M13.5 21v-7h2.4l.4-3h-2.8V9.2c0-.9.3-1.5 1.6-1.5h1.3V5c-.2 0-1-.1-1.9-.1-1.9 0-3.3 1.2-3.3 3.4V11H8.5v3h2.7v7h2.3z"/></svg>'],
    ['label' => 'Instagram', 'href' => 'https://www.instagram.com/internasionalphoto/', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.2" cy="6.8" r="1.2" fill="currentColor"/></svg>'],
    ['label' => 'Line', 'href' => 'https://line.me/R/ti/p/%40cnq9662y', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 3C6.9 3 3 6.2 3 10.2c0 3.5 3.1 6.4 7.3 7l.2 2.3c0 .4.5.6.8.3l2.4-2.2c4.9-.4 7.3-3.6 7.3-7.4C21 6.2 17.1 3 12 3zm-4.8 10.2H6.5V8.8h1.4v3.7h-0.7zm1.9 0H7.7V8.8H9v3.7h0.1zm4 0h-1.4l-1.7-2.4v2.4H9.1V8.8h1.4l1.7 2.4V8.8h1.4v3.7h0.1zm3.4-2.3h-2v.7h2v1.4h-2v.7h2v1.4h-3.4V8.8h3.4v1.4z"/></svg>'],
    ['label' => 'WhatsApp', 'href' => $waLink, 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15l-1.3 4.7 4.8-1.3A10 10 0 1 0 12 2zm0 18a8 8 0 0 1-4.1-1.1l-.3-.2-2.9.8.8-2.8-.2-.3A8 8 0 1 1 12 20zm4.4-5.9c-.2-.1-1.4-.7-1.6-.8-.2-.1-.4-.1-.5.1-.2.2-.6.8-.7.9-.1.2-.3.2-.5.1a6.5 6.5 0 0 1-3.2-2.8c-.2-.3 0-.4.1-.6l.4-.5c.1-.2.1-.3 0-.5l-.7-1.6c-.2-.4-.4-.4-.5-.4h-.5a1 1 0 0 0-.7.3A3 3 0 0 0 7.8 10c0 1.5 1.1 3 1.3 3.2.1.2 2.1 3.3 5.2 4.5 2.6 1 3.1.8 3.7.8.6-.1 1.9-.8 2.1-1.5.3-.8.3-1.4.2-1.5-.1-.2-.3-.2-.5-.3z"/></svg>'],
];

$iconPhone = '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M5 4h3l2 5-2 1a11 11 0 0 0 6 6l1-2 5 2v3a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/></svg>';
$iconClock = '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M12 7v5l3 2"/></svg>';
$iconPin = '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.5 7-11a7 7 0 1 0-14 0c0 5.5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5" fill="none" stroke="currentColor" stroke-width="2"/></svg>';
$iconCaret = '<svg class="menu-caret" viewBox="0 0 24 24" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($metaDescription) ?>">
    <link rel="icon" type="image/png" href="<?= e(url('/assets/img/favicon.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('/assets/css/tokens.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('/assets/css/base.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('/assets/css/components.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('/assets/css/pages.css')) ?>">
</head>
<body>
<a class="skip-link" href="#main">Lewati ke konten</a>

<header class="site-header" id="siteHeader">
    <div class="container">
        <div class="header-top">
            <a class="header-logo" href="<?= e(url('/')) ?>" aria-label="Beranda Internasional Garment &amp; Graduation Photo">
                <img src="<?= e(url('/assets/img/logo@2x.png')) ?>" alt="Logo Internasional Garment &amp; Graduation Photo" width="600" height="84">
            </a>

            <div class="header-info">
                <a class="info-item" href="<?= e($waLink) ?>" target="_blank" rel="noopener">
                    <span class="info-icon"><?= $iconPhone ?></span>
                    <span>
                        <span class="info-label">Telepon / WhatsApp</span>
                        <span class="info-value">+62-877-9000-1888</span>
                    </span>
                </a>
                <div class="info-item">
                    <span class="info-icon"><?= $iconClock ?></span>
                    <span>
                        <span class="info-label">Jam Operasional</span>
                        <span class="info-value">Senin – Sabtu, 08.00–17.00 WIB</span>
                    </span>
                </div>
                <div class="info-item">
                    <span class="info-icon"><?= $iconPin ?></span>
                    <span>
                        <span class="info-label">Lokasi</span>
                        <span class="info-value">Jl. Pasar Minggu Raya KM17 No.5H, Pancoran, Jakarta Selatan 12510</span>
                    </span>
                </div>
            </div>

            <button type="button" class="menu-toggle" aria-label="Buka menu" aria-controls="mobileMenu" aria-expanded="false">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>

        <nav class="header-nav" aria-label="Menu utama">
            <ul class="menu">
                <?php foreach ($menuItems as $item): ?>
                    <?php if ($item['key'] === 'faq'): ?>
                    <li class="menu-dropdown-parent<?= $active === 'produk' ? ' is-active' : '' ?>">
                        <button type="button" class="menu-drop-toggle" aria-expanded="false">
                            Produk <span class="menu-caret-wrap"><?= $iconCaret ?></span>
                        </button>
                        <ul class="menu-dropdown">
                            <?php foreach ($productLinks as $pl): ?>
                                <li><a href="<?= e($pl['href']) ?>"><?= e($pl['label']) ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </li>
                    <?php endif; ?>
                    <li class="<?= $active === $item['key'] ? 'is-active' : '' ?>">
                        <a href="<?= e($item['href']) ?>"><?= e($item['label']) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="socials" aria-label="Media sosial">
                <?php foreach ($socials as $s): ?>
                    <a class="social-link" href="<?= e($s['href']) ?>" target="_blank" rel="noopener" aria-label="<?= e($s['label']) ?>" title="<?= e($s['label']) ?>"><?= $s['icon'] ?></a>
                <?php endforeach; ?>
            </div>
        </nav>
    </div>
</header>

<div class="mobile-backdrop" id="menuBackdrop"></div>
<aside class="mobile-menu" id="mobileMenu" aria-label="Menu mobile" aria-hidden="true">
    <div class="mobile-menu-head">
        <img src="<?= e(url('/assets/img/logo@2x.png')) ?>" alt="Logo Internasional Garment &amp; Graduation Photo" width="600" height="84">
        <button type="button" class="mobile-close" aria-label="Tutup menu">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
    </div>

    <ul class="mobile-nav">
        <?php foreach ($menuItems as $item): ?>
            <?php if ($item['key'] === 'faq'): ?>
            <li class="menu-dropdown-parent">
                <button type="button" class="menu-drop-toggle" aria-expanded="false">
                    Produk <?= $iconCaret ?>
                </button>
                <ul class="menu-dropdown">
                    <?php foreach ($productLinks as $pl): ?>
                        <li><a href="<?= e($pl['href']) ?>"><?= e($pl['label']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </li>
            <?php endif; ?>
            <li><a href="<?= e($item['href']) ?>"><?= e($item['label']) ?></a></li>
        <?php endforeach; ?>
    </ul>

    <div class="mobile-contact">
        <a class="info-item" href="<?= e($waLink) ?>" target="_blank" rel="noopener">
            <span class="info-icon"><?= $iconPhone ?></span>
            <span>
                <span class="info-label">Telepon / WhatsApp</span>
                <span class="info-value">+62-877-9000-1888</span>
            </span>
        </a>
        <div class="info-item">
            <span class="info-icon"><?= $iconClock ?></span>
            <span>
                <span class="info-label">Jam Operasional</span>
                <span class="info-value">Senin – Sabtu, 08.00–17.00 WIB</span>
            </span>
        </div>
        <div class="info-item">
            <span class="info-icon"><?= $iconPin ?></span>
            <span>
                <span class="info-label">Lokasi</span>
                <span class="info-value">Jl. Pasar Minggu Raya KM17 No.5H, Pancoran, Jakarta Selatan 12510</span>
            </span>
        </div>
    </div>

    <div class="socials">
        <?php foreach ($socials as $s): ?>
            <a class="social-link" href="<?= e($s['href']) ?>" target="_blank" rel="noopener" aria-label="<?= e($s['label']) ?>" title="<?= e($s['label']) ?>"><?= $s['icon'] ?></a>
        <?php endforeach; ?>
    </div>
</aside>

<?php $flashes = flash(); ?>
<?php if ($flashes !== []): ?>
<div class="container flash-list">
    <?php foreach ($flashes as $type => $messages): ?>
        <?php foreach ($messages as $message): ?>
            <div class="flash flash-<?= e($type === 'success' ? 'success' : 'error') ?>" role="alert"><?= e($message) ?></div>
        <?php endforeach; ?>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<main id="main">
    <?= $data['content'] ?>
</main>

<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <a class="footer-logo" href="<?= e(url('/')) ?>" aria-label="Beranda">
                    <img src="<?= e(url('/assets/img/logo@2x.png')) ?>" alt="Logo Internasional Garment &amp; Graduation Photo" width="600" height="84" loading="lazy">
                </a>
                <p class="footer-tagline">Bersama Internasional abadikan momen spesialmu menjadi lebih berkesan dan tidak terlupakan!</p>
                <div class="socials">
                    <?php foreach ($socials as $s): ?>
                        <a class="social-link" href="<?= e($s['href']) ?>" target="_blank" rel="noopener" aria-label="<?= e($s['label']) ?>" title="<?= e($s['label']) ?>"><?= $s['icon'] ?></a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="footer-contact">
                <h5 class="footer-title">Kontak</h5>
                <div class="info-item">
                    <span class="info-icon"><?= $iconPin ?></span>
                    <span class="info-value">Jalan Pasar Minggu Raya KM17 No.5H, Pancoran, Jakarta Selatan 12510, Indonesia</span>
                </div>
                <a class="info-item" href="mailto:info@internasional.co.id">
                    <span class="info-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="m4 7 8 6 8-6"/></svg></span>
                    <span class="info-value">info@internasional.co.id</span>
                </a>
                <a class="info-item" href="tel:+6287790001888">
                    <span class="info-icon"><?= $iconPhone ?></span>
                    <span class="info-value">+62-877-9000-1888</span>
                </a>
            </div>

            <div>
                <h5 class="footer-title">Navigasi</h5>
                <ul class="footer-list">
                    <li><a href="<?= e(url('/tentang-kami')) ?>">Tentang Kami</a></li>
                    <li><a href="<?= e(url('/cara-pemesanan')) ?>">Cara Pemesanan</a></li>
                    <li><a href="<?= e(url('/klien-kami')) ?>">Klien Kami</a></li>
                    <li><a href="<?= e(url('/kontak')) ?>">Kontak Kami</a></li>
                    <li><a href="http://internasionalphoto.blogspot.com/" target="_blank" rel="noopener">Berita</a></li>
                    <li><a href="<?= e(url('/faq')) ?>">FAQ</a></li>
                </ul>
            </div>

            <div>
                <h5 class="footer-title">Produk</h5>
                <ul class="footer-list">
                    <li><a href="<?= e(url('/produk')) ?>">Add-on Cetak &amp; Bingkai</a></li>
                    <li><a href="https://www.internasional.co.id/">Album &amp; Bingkai Foto</a></li>
                    <li><a href="https://www.internasional.co.id/">Dokumentasi Acara Penting</a></li>
                    <li><a href="https://www.internasional.co.id/">Jas Almamater</a></li>
                    <li><a href="https://www.internasional.co.id/">Trophy &amp; Medali</a></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> Internasional's. All rights reserved.</span>
            <div class="socials">
                <?php foreach ($socials as $s): ?>
                    <a class="social-link" href="<?= e($s['href']) ?>" target="_blank" rel="noopener" aria-label="<?= e($s['label']) ?>" title="<?= e($s['label']) ?>"><?= $s['icon'] ?></a>
                <?php endforeach; ?>
            </div>
            <div class="footer-bottom-links">
                <a href="<?= e(url('/terms')) ?>">Terms of Service</a>
                <a href="<?= e(url('/privasi')) ?>">Privacy</a>
                <a href="<?= e(url('/refund')) ?>">Refund Policy</a>
            </div>
        </div>
    </div>
</footer>

<a class="wa-float" href="<?= e($waLink) ?>" target="_blank" rel="noopener" aria-label="Hubungi kami lewat WhatsApp" title="Hubungi kami lewat WhatsApp">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15l-1.3 4.7 4.8-1.3A10 10 0 1 0 12 2zm0 18a8 8 0 0 1-4.1-1.1l-.3-.2-2.9.8.8-2.8-.2-.3A8 8 0 1 1 12 20zm4.4-5.9c-.2-.1-1.4-.7-1.6-.8-.2-.1-.4-.1-.5.1-.2.2-.6.8-.7.9-.1.2-.3.2-.5.1a6.5 6.5 0 0 1-3.2-2.8c-.2-.3 0-.4.1-.6l.4-.5c.1-.2.1-.3 0-.5l-.7-1.6c-.2-.4-.4-.4-.5-.4h-.5a1 1 0 0 0-.7.3A3 3 0 0 0 7.8 10c0 1.5 1.1 3 1.3 3.2.1.2 2.1 3.3 5.2 4.5 2.6 1 3.1.8 3.7.8.6-.1 1.9-.8 2.1-1.5.3-.8.3-1.4.2-1.5-.1-.2-.3-.2-.5-.3z"/></svg>
</a>

<script src="<?= e(url('/assets/js/main.js')) ?>" defer></script>
</body>
</html>
