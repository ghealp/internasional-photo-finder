<?php
/** Halaman Klien Kami (DESIGN.md bagian 6). Logo dari website lama. */
$clients = [
    ['file' => 'binus-logo.webp', 'name' => 'Binus'],
    ['file' => 'bsi-logo.webp', 'name' => 'BSI'],
    ['file' => 'gundar-logo.webp', 'name' => 'Gunadarma'],
    ['file' => 'jembo-logo.webp', 'name' => 'Jembo'],
    ['file' => 'kalista-logo.webp', 'name' => 'Kalista'],
    ['file' => 'penabur-logo.webp', 'name' => 'Penabur'],
    ['file' => 'playhouse-logo.webp', 'name' => 'Playhouse'],
    ['file' => 'raharja-logo.webp', 'name' => 'Raharja'],
    ['file' => 'stie-logo.webp', 'name' => 'STIE'],
    ['file' => 'unda-logo.webp', 'name' => 'Unda'],
    ['file' => 'unkris-logo.webp', 'name' => 'Unkris'],
    ['file' => 'unm-logo.webp', 'name' => 'UNM'],
    ['file' => 'unschool-logo.webp', 'name' => 'Unschool'],
    ['file' => 'yasporbi-logo.webp', 'name' => 'Yasporbi'],
];
?>
<section class="page-banner">
    <div class="container">
        <nav class="breadcrumb-nav" aria-label="Breadcrumb">
            <a href="<?= e(url('/')) ?>">Beranda</a> <span>/</span>
            <span>Klien Kami</span>
        </nav>
        <h1>Telah Dipercaya oleh <span>Banyak Klien</span></h1>
        <p>Universitas dan sekolah yang telah bekerja sama dengan Internasional.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="clients-grid">
            <?php foreach ($clients as $c): ?>
                <div class="client-logo">
                    <img src="<?= e(url('/assets/img/clients/' . $c['file'])) ?>" alt="Logo klien <?= e($c['name']) ?>" width="240" height="135" loading="lazy">
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
