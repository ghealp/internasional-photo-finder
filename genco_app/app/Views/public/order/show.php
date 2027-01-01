<?php
/**
 * Halaman status pesanan /order/{order_code}?t=... (STEPS.md 4.5, 4.9 versi dasar).
 * Status selalu dibaca dari database.
 * @var array<string,mixed> $order
 * @var list<array<string,mixed>> $items
 * @var array<string,mixed>|null $event
 * @var string $statusLabel
 */
$order = $data['order'];
$items = $data['items'];
$event = $data['event'];
$statusLabel = (string) $data['statusLabel'];
$status = (string) $order['status'];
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
                </div>
                <div class="order-total">
                    <span class="text-small">Total</span>
                    <strong><?= e(rupiah((int) $order['grand_total'])) ?></strong>
                </div>
            </div>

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

            <p class="text-small">
                <?php if ($status === 'pending_payment'): ?>
                    Selesaikan pembayaran Anda. Halaman ini akan memperbarui status setelah Midtrans mengirim notifikasi.
                <?php elseif ($status === 'paid'): ?>
                    Pembayaran diterima. Link download foto akan tersedia di halaman ini setelah fitur download aktif.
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
