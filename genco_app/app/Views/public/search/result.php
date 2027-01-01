<?php
/**
 * Galeri hasil pencarian (/r/{token}) — STEPS.md 3.5.
 * @var array<string,mixed> $event
 * @var string $token
 * @var list<array{photo_id:int, similarity:float, thumb_url:string}> $items
 * @var string $expiresAt
 * @var int $priceSingle
 * @var int|null $priceAll
 */
$event = $data['event'];
$token = (string) $data['token'];
$items = is_array($data['items'] ?? null) ? $data['items'] : [];
$priceSingle = (int) $data['priceSingle'];
$priceAll = $data['priceAll'];
$expiresAt = strtotime((string) $data['expiresAt']);
$backUrl = url('/e/' . rawurlencode((string) $event['slug']));
?>
<section class="page-banner">
    <div class="container">
        <nav class="breadcrumb-nav" aria-label="Breadcrumb">
            <a href="<?= e(url('/')) ?>">Beranda</a> <span>/</span>
            <a href="<?= e(url('/event')) ?>">Cari Foto Wisuda</a> <span>/</span>
            <span>Hasil Pencarian</span>
        </nav>
        <h1>Foto <span>Ditemukan</span></h1>
        <p><?= e((string) $event['name']) ?> &middot; <?= count($items) ?> foto cocok</p>
    </div>
</section>

<section class="section gallery-section">
    <div class="container">
        <?php if ($items === []): ?>
            <div class="card-soft empty-state">
                <h3>Foto belum ditemukan</h3>
                <p>Kami tidak menemukan foto yang cocok dengan selfie Anda. Coba lagi dengan saran berikut:</p>
                <ul class="tips-list">
                    <li>Gunakan selfie satu wajah dengan pencahayaan cukup.</li>
                    <li>Pastikan wajah terlihat jelas, tanpa kacamata gelap atau masker.</li>
                    <li>Coba foto lain yang diambil dari sudut mirip foto wisuda.</li>
                </ul>
                <p><a class="btn-main" href="<?= e($backUrl) ?>">Cari Lagi</a></p>
            </div>
        <?php else: ?>
            <div class="gallery-info">
                <p>Centang foto yang Anda inginkan. Semua foto di bawah adalah preview ber-watermark.</p>
                <?php if ($expiresAt !== false): ?>
                    <p class="text-small">Hasil ini berlaku sampai <?= e(date('j-m-Y H:i', $expiresAt)) ?> WIB.</p>
                <?php endif; ?>
            </div>

            <div class="gallery-grid" data-gallery data-price-single="<?= $priceSingle ?>" data-price-all="<?= $priceAll ?? '' ?>">
                <?php foreach ($items as $i => $item): ?>
                    <figure class="gallery-item">
                        <button type="button" class="gallery-select" data-photo-id="<?= (int) $item['photo_id'] ?>" aria-pressed="false" aria-label="Pilih foto ini">
                            <img src="<?= e((string) $item['thumb_url']) ?>" alt="Foto wisuda <?= e((string) $event['name']) ?> nomor <?= $i + 1 ?>" loading="lazy">
                            <span class="gallery-check" aria-hidden="true"></span>
                        </button>
                        <figcaption class="gallery-caption">
                            <span>Foto <?= $i + 1 ?></span>
                            <span class="text-accent"><?= e(rupiah($priceSingle)) ?></span>
                        </figcaption>
                    </figure>
                <?php endforeach; ?>
            </div>

            <div class="gallery-bar" data-gallery-bar>
                <div class="gallery-bar-info">
                    <strong data-selected-count>0</strong> foto dipilih
                    <span class="gallery-bar-total" data-selected-total><?= e(rupiah(0)) ?></span>
                </div>
                <div class="gallery-bar-actions">
                    <button type="button" class="btn-outline" data-select-all>Pilih Semua</button>
                    <a class="btn-main" href="<?= e(url('/checkout/' . $token)) ?>" data-checkout-link data-checkout-base="<?= e(url('/checkout/' . $token)) ?>">Lanjut</a>
                </div>
            </div>

            <script>
            (function () {
              'use strict';
              var gallery = document.querySelector('[data-gallery]');
              var bar = document.querySelector('[data-gallery-bar]');
              if (!gallery || !bar) return;
              var priceSingle = parseInt(gallery.getAttribute('data-price-single') || '0', 10);
              var priceAllAttr = gallery.getAttribute('data-price-all');
              var priceAll = priceAllAttr !== '' ? parseInt(priceAllAttr, 10) : null;
              var buttons = Array.prototype.slice.call(gallery.querySelectorAll('.gallery-select'));
              var countEl = bar.querySelector('[data-selected-count]');
              var totalEl = bar.querySelector('[data-selected-total]');
              var selectAllBtn = bar.querySelector('[data-select-all]');
              var checkoutLink = bar.querySelector('[data-checkout-link]');

              function rupiah(n) {
                return 'Rp' + String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
              }

              function update() {
                var selected = buttons.filter(function (b) { return b.getAttribute('aria-pressed') === 'true'; });
                var total = selected.length * priceSingle;
                if (priceAll !== null && selected.length > 0 && selected.length === buttons.length && priceAll < total) {
                  total = priceAll;
                }
                countEl.textContent = String(selected.length);
                totalEl.textContent = rupiah(total);
                var base = checkoutLink.getAttribute('data-checkout-base') || checkoutLink.getAttribute('href');
                if (selected.length > 0) {
                  var ids = selected.map(function (b) { return b.getAttribute('data-photo-id'); }).join(',');
                  checkoutLink.setAttribute('href', base + '?p=' + encodeURIComponent(ids));
                } else {
                  checkoutLink.setAttribute('href', base);
                }
                checkoutLink.classList.toggle('is-disabled', selected.length === 0);
                if (selected.length === 0) {
                  checkoutLink.setAttribute('aria-disabled', 'true');
                } else {
                  checkoutLink.removeAttribute('aria-disabled');
                }
              }

              buttons.forEach(function (btn) {
                btn.addEventListener('click', function () {
                  var on = btn.getAttribute('aria-pressed') !== 'true';
                  btn.setAttribute('aria-pressed', on ? 'true' : 'false');
                  btn.classList.toggle('is-selected', on);
                  update();
                });
              });

              if (selectAllBtn) {
                selectAllBtn.addEventListener('click', function () {
                  var allOn = buttons.every(function (b) { return b.getAttribute('aria-pressed') === 'true'; });
                  buttons.forEach(function (b) {
                    b.setAttribute('aria-pressed', allOn ? 'false' : 'true');
                    b.classList.toggle('is-selected', !allOn);
                  });
                  update();
                });
              }

              checkoutLink.addEventListener('click', function (e) {
                if (checkoutLink.getAttribute('aria-disabled') === 'true') {
                  e.preventDefault();
                }
              });

              update();
            })();
            </script>
        <?php endif; ?>
    </div>
</section>
