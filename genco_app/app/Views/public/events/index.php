<?php
/**
 * Daftar event wisuda (/event) — STEPS.md 3.1.
 * @var string $q
 * @var list<array<string,mixed>> $events
 */
$q = (string) ($data['q'] ?? '');
$events = is_array($data['events'] ?? null) ? $data['events'] : [];
?>
<section class="page-banner">
    <div class="container">
        <nav class="breadcrumb-nav" aria-label="Breadcrumb">
            <a href="<?= e(url('/')) ?>">Beranda</a> <span>/</span> <span>Cari Foto Wisuda</span>
        </nav>
        <h1>Pilih <span>Event Wisuda</span></h1>
        <p>Temukan event wisuda Anda, lalu upload selfie untuk mencari foto.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <form class="event-search-bar" action="<?= e(url('/event')) ?>" method="get" role="search">
            <label class="visually-hidden" for="eventSearchInput">Cari universitas atau event wisuda</label>
            <input class="form-control" id="eventSearchInput" type="search" name="q" value="<?= e($q) ?>" placeholder="Cari universitas / event wisuda" maxlength="100">
            <button class="btn-main" type="submit">Cari</button>
        </form>

        <?php if ($events === []): ?>
            <div class="card-soft empty-state">
                <?php if ($q !== ''): ?>
                    <p>Tidak ada event yang cocok dengan pencarian "<strong><?= e($q) ?></strong>".</p>
                    <p><a class="btn-outline" href="<?= e(url('/event')) ?>">Lihat Semua Event</a></p>
                <?php else: ?>
                    <p>Belum ada event yang dibuka untuk pencarian. Silakan hubungi kami lewat WhatsApp untuk informasi terbaru.</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="event-grid">
                <?php foreach ($events as $ev): ?>
                    <?php require __DIR__ . '/_card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
