<?php
/**
 * Halaman bayar /pay/{order_code} (STEPS.md 4.5): memuat snap.js Midtrans.
 * @var string $orderCode
 * @var int $grandTotal
 * @var string $snapToken
 * @var string $clientKey
 * @var string $snapJsUrl
 * @var string $finishUrl
 */
$orderCode = (string) $data['orderCode'];
$grandTotal = (int) $data['grandTotal'];
$snapToken = (string) $data['snapToken'];
$clientKey = (string) $data['clientKey'];
$snapJsUrl = (string) $data['snapJsUrl'];
$finishUrl = (string) $data['finishUrl'];
$jsonFlags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT;
?>
<section class="page-banner">
    <div class="container">
        <nav class="breadcrumb-nav" aria-label="Breadcrumb">
            <a href="<?= e(url('/')) ?>">Beranda</a> <span>/</span>
            <span>Pembayaran</span>
        </nav>
        <h1>Selesaikan <span>Pembayaran</span></h1>
        <p>Pesanan <strong><?= e($orderCode) ?></strong> &middot; Total <strong><?= e(rupiah($grandTotal)) ?></strong></p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="card-soft pay-card">
            <h3>Pembayaran online lewat Midtrans</h3>
            <p>Jendela pembayaran akan terbuka otomatis. Pilih metode yang tersedia: VA, QRIS, e-wallet, atau kartu.</p>
            <p>Bila jendela tidak muncul, klik tombol di bawah.</p>
            <button type="button" class="btn-main" id="payButton">Bayar Sekarang</button>
            <p class="form-hint">Setelah pembayaran selesai, Anda diarahkan ke halaman status pesanan.</p>
            <noscript>
                <p>JavaScript nonaktif. Aktifkan JavaScript untuk membuka jendela pembayaran Midtrans.</p>
            </noscript>
        </div>
    </div>
</section>

<script src="<?= e($snapJsUrl) ?>" data-client-key="<?= e($clientKey) ?>"></script>
<script>
(function () {
  'use strict';
  var snapToken = <?= json_encode($snapToken, $jsonFlags) ?>;
  var finishUrl = <?= json_encode($finishUrl, $jsonFlags) ?>;
  var button = document.getElementById('payButton');
  if (!button) return;

  function go() {
    window.location.href = finishUrl;
  }

  function start() {
    if (!window.snap) {
      return;
    }
    window.snap.pay(snapToken, {
      onSuccess: go,
      onPending: go,
      onError: go,
      onClose: function () { /* Pembeli menutup jendela: tetap di halaman ini. */ }
    });
  }

  button.addEventListener('click', start);
  if (document.readyState === 'complete') {
    start();
  } else {
    window.addEventListener('load', start);
  }
})();
</script>
