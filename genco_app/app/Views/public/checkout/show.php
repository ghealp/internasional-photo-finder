<?php
/**
 * Halaman checkout /checkout/{token} (STEPS.md 4.3).
 * @var array<string,mixed> $event
 * @var string $token
 * @var list<array{id:int,thumb_url:string}> $photos
 * @var list<array{id:int,sku:string,name:string,description:string,price:int,weight_gram:int}> $addons
 * @var int $priceSingle
 * @var int|null $priceAll
 * @var array{mode:string,selected:list<int>,addons:array<int,int>,buyer_name:string,buyer_email:string,buyer_phone:string} $input
 * @var list<string> $errors
 */
use App\Core\Csrf;

$event = $data['event'];
$token = (string) $data['token'];
$photos = $data['photos'];
$addons = $data['addons'];
$priceSingle = (int) $data['priceSingle'];
$priceAll = $data['priceAll'];
$input = $data['input'];
$errors = $data['errors'];
$selected = array_map('intval', $input['selected']);
$mode = (string) $input['mode'];
$backUrl = url('/r/' . $token);

$photoSubtotal = $mode === 'package_all' && $priceAll !== null ? $priceAll : $priceSingle * count($selected);
$addonSubtotal = 0;
foreach ($addons as $addon) {
    $qty = (int) ($input['addons'][$addon['id']] ?? 0);
    if ($qty > 0) {
        $addonSubtotal += $addon['price'] * $qty;
    }
}
$grandTotal = $photoSubtotal + $addonSubtotal;
?>
<section class="page-banner">
    <div class="container">
        <nav class="breadcrumb-nav" aria-label="Breadcrumb">
            <a href="<?= e(url('/')) ?>">Beranda</a> <span>/</span>
            <a href="<?= e(url('/event')) ?>">Cari Foto Wisuda</a> <span>/</span>
            <a href="<?= e($backUrl) ?>">Hasil Pencarian</a> <span>/</span>
            <span>Checkout</span>
        </nav>
        <h1>Checkout <span>Pesanan</span></h1>
        <p><?= e((string) $event['name']) ?> &middot; <?= e((string) $event['university_name']) ?></p>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if ($errors !== []): ?>
            <div class="card-soft checkout-errors" role="alert">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('/checkout/' . $token)) ?>" id="checkoutForm" class="checkout-layout" novalidate>
            <?= Csrf::field() ?>

            <div class="checkout-main">
                <div class="card-soft checkout-card">
                    <h3>1. Pilih Foto</h3>

                    <?php if ($priceAll !== null): ?>
                        <div class="checkout-modes">
                            <label class="checkout-mode">
                                <input type="radio" name="mode" value="single" <?= $mode === 'single' ? 'checked' : '' ?>>
                                <span>
                                    <strong>Beli foto terpilih</strong>
                                    <small><?= e(rupiah($priceSingle)) ?> per foto</small>
                                </span>
                            </label>
                            <label class="checkout-mode">
                                <input type="radio" name="mode" value="package_all" <?= $mode === 'package_all' ? 'checked' : '' ?>>
                                <span>
                                    <strong>Paket semua foto (<?= count($photos) ?> foto)</strong>
                                    <small><?= e(rupiah($priceAll)) ?> untuk semua foto hasil pencarian</small>
                                </span>
                            </label>
                        </div>
                    <?php else: ?>
                        <input type="hidden" name="mode" value="single">
                    <?php endif; ?>

                    <div class="checkout-photos" data-photo-picker>
                        <?php foreach ($photos as $i => $photo): ?>
                            <?php
                            $pid = (int) $photo['id'];
                            $checked = in_array($pid, $selected, true);
                            ?>
                            <label class="checkout-photo<?= $checked ? ' is-checked' : '' ?>">
                                <input type="checkbox" name="p[]" value="<?= $pid ?>" <?= $checked ? 'checked' : '' ?>>
                                <img src="<?= e((string) $photo['thumb_url']) ?>"
                                     alt="Foto wisuda <?= e((string) $event['name']) ?> nomor <?= $i + 1 ?>" loading="lazy">
                                <span class="checkout-photo-cap">
                                    <span>Foto <?= $i + 1 ?></span>
                                    <strong><?= e(rupiah($priceSingle)) ?></strong>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <p class="form-hint">Mode paket semua foto memakai seluruh <?= count($photos) ?> foto hasil pencarian, bukan hanya yang dicentang.</p>
                </div>

                <div class="card-soft checkout-card">
                    <h3>2. Add-on (opsional)</h3>
                    <?php if ($addons === []): ?>
                        <p class="text-small">Tidak ada add-on untuk event ini.</p>
                    <?php else: ?>
                        <div class="checkout-addons">
                            <?php foreach ($addons as $addon): ?>
                                <?php $qty = (int) ($input['addons'][$addon['id']] ?? 0); ?>
                                <div class="checkout-addon">
                                    <div>
                                        <strong><?= e((string) $addon['name']) ?></strong>
                                        <?php if ($addon['description'] !== ''): ?>
                                            <div class="text-small"><?= e((string) $addon['description']) ?></div>
                                        <?php endif; ?>
                                        <div class="text-accent"><?= e(rupiah((int) $addon['price'])) ?></div>
                                    </div>
                                    <label class="checkout-qty">
                                        <span class="visually-hidden">Jumlah <?= e((string) $addon['name']) ?></span>
                                        <input class="form-control" type="number" min="0" max="99" step="1"
                                               name="addon[<?= (int) $addon['id'] ?>]"
                                               value="<?= $qty ?>"
                                               data-addon-price="<?= (int) $addon['price'] ?>">
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="card-soft checkout-card">
                    <h3>3. Data Pembeli</h3>
                    <div class="form-group">
                        <label class="form-label" for="buyer_name">Nama lengkap</label>
                        <input class="form-control" id="buyer_name" name="buyer_name" type="text" maxlength="120"
                               required value="<?= e($input['buyer_name']) ?>" autocomplete="name">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="buyer_email">Email</label>
                        <input class="form-control" id="buyer_email" name="buyer_email" type="email" maxlength="150"
                               required value="<?= e($input['buyer_email']) ?>" autocomplete="email">
                        <p class="form-hint">Link foto dan kabar pesanan dikirim ke email ini.</p>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="buyer_phone">No. WhatsApp / telepon</label>
                        <input class="form-control" id="buyer_phone" name="buyer_phone" type="tel" maxlength="30"
                               required value="<?= e($input['buyer_phone']) ?>" autocomplete="tel">
                    </div>
                </div>
            </div>

            <aside class="card-soft checkout-summary">
                <h3>Ringkasan</h3>
                <dl class="checkout-lines">
                    <div><dt>Foto</dt><dd data-line-photos><?= e(rupiah($photoSubtotal)) ?></dd></div>
                    <div><dt>Add-on</dt><dd data-line-addons><?= e(rupiah($addonSubtotal)) ?></dd></div>
                    <div class="checkout-total"><dt>Total</dt><dd data-grand-total><?= e(rupiah($grandTotal)) ?></dd></div>
                </dl>
                <button type="submit" class="btn-main btn-block">Lanjut Bayar</button>
                <p class="form-hint">Pembayaran diproses oleh Midtrans (VA, QRIS, e-wallet, kartu). Total akhir dihitung server.</p>
                <p class="form-hint"><a href="<?= e($backUrl) ?>">Kembali ke galeri</a></p>
            </aside>
        </form>
    </div>
</section>

<script>
(function () {
  'use strict';
  var form = document.getElementById('checkoutForm');
  if (!form) return;
  var priceSingle = <?= (int) $priceSingle ?>;
  var priceAll = <?= $priceAll === null ? 'null' : (int) $priceAll ?>;
  var photoBoxes = Array.prototype.slice.call(form.querySelectorAll('input[name="p[]"]'));
  var addonInputs = Array.prototype.slice.call(form.querySelectorAll('input[data-addon-price]'));
  var photoLine = form.querySelector('[data-line-photos]');
  var addonLine = form.querySelector('[data-line-addons]');
  var totalEl = form.querySelector('[data-grand-total]');
  var picker = form.querySelector('[data-photo-picker]');

  function rupiah(n) {
    return 'Rp' + String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }
  function currentMode() {
    var m = form.querySelector('input[name="mode"]:checked');
    return m ? m.value : 'single';
  }
  function update() {
    var mode = currentMode();
    var photoTotal = 0;
    if (mode === 'package_all' && priceAll !== null) {
      photoTotal = priceAll;
    } else {
      var count = 0;
      photoBoxes.forEach(function (b) { if (b.checked) count++; });
      photoTotal = count * priceSingle;
    }
    var addonTotal = 0;
    addonInputs.forEach(function (inp) {
      var qty = parseInt(inp.value || '0', 10);
      if (!(qty > 0)) qty = 0;
      addonTotal += qty * parseInt(inp.getAttribute('data-addon-price') || '0', 10);
    });
    if (photoLine) photoLine.textContent = rupiah(photoTotal);
    if (addonLine) addonLine.textContent = rupiah(addonTotal);
    if (totalEl) totalEl.textContent = rupiah(photoTotal + addonTotal);
    if (picker) picker.classList.toggle('is-package', mode === 'package_all');
  }

  Array.prototype.slice.call(form.querySelectorAll('input[name="mode"]')).forEach(function (r) {
    r.addEventListener('change', update);
  });
  photoBoxes.forEach(function (b) {
    b.addEventListener('change', function () {
      var label = b.closest('.checkout-photo');
      if (label) label.classList.toggle('is-checked', b.checked);
      update();
    });
  });
  addonInputs.forEach(function (i) { i.addEventListener('input', update); });
  update();
})();
</script>
