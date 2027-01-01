<?php
/**
 * Halaman event (/e/{slug}): penjelasan, consent, upload selfie (STEPS.md 3.1–3.3).
 * @var array<string,mixed> $event
 * @var string $consentText
 * @var string $consentVersion
 * @var string $privacyUrl
 */
use App\Core\Csrf;

$event = $data['event'];
$consentText = (string) ($data['consentText'] ?? '');
$consentVersion = (string) ($data['consentVersion'] ?? '1.0');
$privacyUrl = (string) ($data['privacyUrl'] ?? '/privasi');
$evDate = tanggal_id($event['event_date'] === null ? null : (string) $event['event_date']);
$slug = (string) $event['slug'];
?>
<section class="page-banner">
    <div class="container">
        <nav class="breadcrumb-nav" aria-label="Breadcrumb">
            <a href="<?= e(url('/')) ?>">Beranda</a> <span>/</span>
            <a href="<?= e(url('/event')) ?>">Cari Foto Wisuda</a> <span>/</span>
            <span><?= e((string) $event['name']) ?></span>
        </nav>
        <h1><?= e((string) $event['name']) ?></h1>
        <p>
            <?= e((string) $event['university_name']) ?>
            <?php if ($evDate !== ''): ?> &middot; <?= e($evDate) ?><?php endif; ?>
            <?php if (!empty($event['venue'])): ?> &middot; <?= e((string) $event['venue']) ?><?php endif; ?>
        </p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="event-search-layout">
            <div class="card-soft event-form-card">
                <h3>Cari Foto Wisuda Anda</h3>
                <ol class="steps-list">
                    <li><strong>Centang persetujuan</strong> pemrosesan selfie.</li>
                    <li><strong>Upload selfie</strong> atau ambil foto langsung dari kamera.</li>
                    <li><strong>Lihat hasil</strong> foto Anda yang ber-watermark.</li>
                </ol>

                <form action="<?= e(url('/e/' . rawurlencode($slug) . '/search')) ?>" method="post" enctype="multipart/form-data" class="selfie-form">
                    <?= Csrf::field() ?>

                    <div class="consent-box">
                        <label class="consent-label" for="consentCheck">
                            <input type="checkbox" id="consentCheck" name="consent" value="1" required>
                            <span><?= e($consentText) ?></span>
                        </label>
                        <p class="text-small">Versi persetujuan <?= e($consentVersion) ?> &middot; <a href="<?= e(url($privacyUrl)) ?>">Kebijakan Privasi</a></p>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="selfieInput">Foto Selfie</label>
                        <input class="form-control" id="selfieInput" type="file" name="selfie" accept="image/jpeg,image/png,image/webp" capture="user" required>
                        <p class="form-hint">Satu wajah, pencahayaan cukup, wajah terlihat jelas. Maksimal 5 MB (JPEG, PNG, atau WebP). Selfie tidak disimpan.</p>
                    </div>

                    <button class="btn-main btn-block" type="submit">Cari Foto Saya</button>
                </form>
            </div>

            <aside class="card-soft event-info-card">
                <h5>Informasi Event</h5>
                <ul class="event-info-list">
                    <li><span>Universitas</span><strong><?= e((string) $event['university_name']) ?></strong></li>
                    <?php if ($evDate !== ''): ?><li><span>Tanggal</span><strong><?= e($evDate) ?></strong></li><?php endif; ?>
                    <?php if (!empty($event['venue'])): ?><li><span>Lokasi</span><strong><?= e((string) $event['venue']) ?></strong></li><?php endif; ?>
                    <li><span>Harga per foto</span><strong class="text-accent"><?= e(rupiah((int) $event['price_single'])) ?></strong></li>
                    <?php if ($event['price_all'] !== null): ?>
                        <li><span>Paket semua foto</span><strong class="text-accent"><?= e(rupiah((int) $event['price_all'])) ?></strong></li>
                    <?php endif; ?>
                </ul>
                <p class="text-small">Butuh bantuan? Hubungi kami lewat WhatsApp di pojok kanan bawah.</p>
            </aside>
        </div>
    </div>
</section>
