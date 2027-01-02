<?php
/**
 * Halaman status pesanan /order/{order_code}?t=... (STEPS.md 4.5, 4.9).
 * Status selalu dibaca dari database; link download memakai token acak.
 * @var array<string,mixed> $order
 * @var list<array<string,mixed>> $items
 * @var list<array<string,mixed>> $downloads
 * @var array<string,mixed>|null $event
 * @var string $statusLabel
 * @var string $fulfillmentLabel
 * @var string $statusUrl
 */
$order = $data['order'];
$items = $data['items'];
$downloads = $data['downloads'];
$event = $data['event'];
$statusLabel = (string) $data['statusLabel'];
$fulfillmentLabel = (string) $data['fulfillmentLabel'];
$statusUrl = (string) $data['statusUrl'];
$status = (string) $order['status'];
$needsShipping = !empty($order['needs_shipping']);
$badge = $status === 'paid' ? 'success' : ($status === 'pending_payment' ? 'warning' : 'secondary');
$typeLabels = ['photo' => 'Foto', 'package_all' => 'Paket semua foto', 'addon' => 'Add-on', 'shipping' => 'Ongkir'];
?>
<section class="page-banner">
    <div class="container">
        <nav class="breadcrumb-nav" aria-label="Breadcrumb">
            <a href="<?= e(url('/')) ?>">Beranda</a> <span>/</span>
            <span>Status Pesanan</span>
        </nav>
        <h1>Status <span>Pesanan</span></h1>
        <p>Kode pesanan <strong><?= e((string) $order['order_code']) ?></strong></p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="card-soft order-card">
            <div class="order-head">
                <div>
                    <span class="text-small">Status pembayaran</span>
                    <h3 class="mb-0"><span class="badge text-bg-<?= e($badge) ?>"><?= e($statusLabel) ?></span></h3>
                    <?php if ($status === 'paid'): ?>
                        <span class="text-small">Status proses: <strong><?= e($fulfillmentLabel) ?></strong></span>
                    <?php endif; ?>
                </div>
                <div class="order-total">
                    <span class="text-small">Total</span>
                    <strong><?= e(rupiah((int) $order['grand_total'])) ?></strong>
                </div>
            </div>

            <?php if ($status === 'paid' && $needsShipping): ?>
                <h4>Info Pengiriman</h4>
                <dl class="order-ship">
                    <div><dt>Penerima</dt><dd><?= e((string) ($order['ship_recipient'] ?? '')) ?> &middot; <?= e((string) ($order['ship_phone'] ?? '')) ?></dd></div>
                    <div><dt>Alamat</dt><dd><?= e((string) ($order['ship_address'] ?? '')) ?>, <?= e((string) ($order['ship_area_label'] ?? '')) ?> <?= e((string) ($order['ship_postal'] ?? '')) ?></dd></div>
                    <div><dt>Kurir</dt><dd><?= e((string) ($order['courier_code'] ?? '')) ?> <?= e((string) ($order['courier_service'] ?? '')) ?></dd></div>
                    <div><dt>No. Resi</dt><dd><?= e(((string) ($order['tracking_number'] ?? '')) !== '' ? (string) $order['tracking_number'] : 'Belum tersedia') ?></dd></div>
                </dl>
            <?php endif; ?>

            <h4>Rincian</h4>
            <ul class="order-items">
                <?php foreach ($items as $item): ?>
                    <li>
                        <span>
                            <?= e($typeLabels[(string) $item['item_type']] ?? (string) $item['item_type']) ?>:
                            <?= e((string) $item['name']) ?>
                            <?php if ((int) $item['qty'] > 1): ?> &times; <?= (int) $item['qty'] ?><?php endif; ?>
                        </span>
                        <strong><?= e(rupiah((int) $item['line_total'])) ?></strong>
                    </li>
                <?php endforeach; ?>
            </ul>

            <dl class="checkout-lines">
                <div><dt>Subtotal</dt><dd><?= e(rupiah((int) $order['subtotal'])) ?></dd></div>
                <div><dt>Add-on</dt><dd><?= e(rupiah((int) $order['addon_total'])) ?></dd></div>
                <div><dt>Ongkir</dt><dd><?= e(rupiah((int) $order['shipping_cost'])) ?></dd></div>
                <div class="checkout-total"><dt>Total</dt><dd><?= e(rupiah((int) $order['grand_total'])) ?></dd></div>
            </dl>

            <?php if ($status === 'paid'): ?>
                <h4>Foto HD Anda</h4>
                <?php if ($downloads === []): ?>
                    <p class="text-small">Foto Anda belum siap diunduh. Muat ulang halaman ini beberapa saat lagi, atau hubungi kami lewat WhatsApp.</p>
                <?php else: ?>
                    <div class="order-photos">
                        <?php foreach ($downloads as $dl): ?>
                            <?php
                            $usable = (int) $dl['usable'] === 1;
                            $remaining = max(0, (int) $dl['max_downloads'] - (int) $dl['download_count']);
                            ?>
                            <div class="order-photo">
                                <?php if ((string) ($dl['thumb_path'] ?? '') !== ''): ?>
                                    <img src="<?= e(url('/thumbs/' . rawurlencode((string) $dl['thumb_path']))) ?>"
                                         alt="Foto wisuda <?= (int) $dl['photo_id'] ?>" loading="lazy">
                                <?php endif; ?>
                                <?php if ($usable): ?>
                                    <a class="btn-main btn-block" href="<?= e(url('/download/' . rawurlencode((string) $dl['token']))) ?>">Unduh HD</a>
                                    <span class="text-small">Sisa kuota unduh: <?= $remaining ?> kali &middot; berlaku s.d. <?= e(tanggal_id((string) $dl['expires_at'])) ?></span>
                                <?php else: ?>
                                    <span class="order-photo-off">Link kedaluwarsa / kuota habis</span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="form-hint">File HD diunduh dari Google Drive lewat server kami. Simpan file Anda; tautan punya masa berlaku dan kuota unduh.</p>
                <?php endif; ?>
            <?php endif; ?>

            <p class="text-small">
                <?php if ($status === 'pending_payment'): ?>
                    Selesaikan pembayaran Anda. Halaman ini akan memperbarui status setelah Midtrans mengirim notifikasi.
                    <br><a href="<?= e($statusUrl) ?>">Muat ulang halaman</a>
                <?php elseif ($status === 'paid'): ?>
                    Pembayaran diterima. Terima kasih sudah berbelanja di Internasional.
                <?php else: ?>
                    Pesanan ini berstatus <strong><?= e($statusLabel) ?></strong>. Hubungi kami lewat WhatsApp bila perlu bantuan.
                <?php endif; ?>
            </p>
            <?php if ($event !== null): ?>
                <p class="text-small"><a href="<?= e(url('/e/' . rawurlencode((string) $event['slug']))) ?>">Kembali ke halaman event</a></p>
            <?php endif; ?>
        </div>
    </div>
</section>
