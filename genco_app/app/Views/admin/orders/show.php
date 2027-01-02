<?php
/**
 * Detail pesanan admin (STEPS.md 5.5).
 * @var array<string,mixed> $data['order']
 * @var list<array<string,mixed>> $data['items']
 * @var list<array<string,mixed>> $data['photos']
 * @var list<array<string,mixed>> $data['payments']
 * @var array<string,string> $data['statusLabels']
 * @var array<string,string> $data['fulfillmentLabels']
 */
use App\Core\Csrf;

$order = $data['order'];
$items = $data['items'];
$photos = $data['photos'];
$payments = $data['payments'];
$statusLabels = $data['statusLabels'];
$fulfillmentLabels = $data['fulfillmentLabels'];
$status = (string) $order['status'];
$typeLabels = ['photo' => 'Foto', 'package_all' => 'Paket semua foto', 'addon' => 'Add-on', 'shipping' => 'Ongkir'];
$needsShipping = !empty($order['needs_shipping']);
$statusBadge = match ($status) {
    'paid' => 'success',
    'pending_payment' => 'warning',
    'failed' => 'danger',
    default => 'secondary',
};
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <a class="small" href="<?= e(url('/admin/orders')) ?>">&laquo; Kembali ke daftar pesanan</a>
        <h1 class="h3 mb-0">Pesanan <code><?= e((string) $order['order_code']) ?></code></h1>
        <div class="text-muted small">Dibuat <?= e((string) $order['created_at']) ?><?php if (!empty($order['paid_at'])): ?> &middot; Dibayar <?= e((string) $order['paid_at']) ?><?php endif; ?></div>
    </div>
    <div class="d-flex gap-2">
        <span class="badge text-bg-<?= e($statusBadge) ?> fs-6"><?= e($statusLabels[$status] ?? $status) ?></span>
        <span class="badge text-bg-light border fs-6"><?= e($fulfillmentLabels[(string) $order['fulfillment_status']] ?? '-') ?></span>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card shadow-sm mb-3">
            <div class="card-header fw-semibold">Pembeli dan Event</div>
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-sm-3">Nama</dt>
                    <dd class="col-sm-9"><?= e((string) $order['buyer_name']) ?></dd>
                    <dt class="col-sm-3">Email</dt>
                    <dd class="col-sm-9"><?= e((string) $order['buyer_email']) ?></dd>
                    <dt class="col-sm-3">Telepon</dt>
                    <dd class="col-sm-9"><?= e((string) $order['buyer_phone']) ?></dd>
                    <dt class="col-sm-3">Event</dt>
                    <dd class="col-sm-9">
                        <?= e((string) ($order['event_name'] ?? '-')) ?>
                        <?php if (!empty($order['university_name'])): ?>
                            <span class="text-muted">&middot; <?= e((string) $order['university_name']) ?></span>
                        <?php endif; ?>
                    </dd>
                </dl>
            </div>
        </div>

        <div class="card shadow-sm mb-3">
            <div class="card-header fw-semibold">Item dan Total</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm mb-0 align-middle">
                        <thead>
                            <tr>
                                <th class="ps-3">Jenis</th>
                                <th>Nama</th>
                                <th class="text-end">Harga</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end pe-3">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td class="ps-3"><?= e($typeLabels[(string) $item['item_type']] ?? (string) $item['item_type']) ?></td>
                                <td><?= e((string) $item['name']) ?></td>
                                <td class="text-end text-nowrap">Rp<?= number_format((int) $item['unit_price'], 0, ',', '.') ?></td>
                                <td class="text-center"><?= (int) $item['qty'] ?></td>
                                <td class="text-end pe-3 text-nowrap">Rp<?= number_format((int) $item['line_total'], 0, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="p-3 border-top small">
                    <div class="d-flex justify-content-between"><span>Subtotal foto</span><span>Rp<?= number_format((int) $order['subtotal'], 0, ',', '.') ?></span></div>
                    <div class="d-flex justify-content-between"><span>Add-on</span><span>Rp<?= number_format((int) $order['addon_total'], 0, ',', '.') ?></span></div>
                    <div class="d-flex justify-content-between"><span>Ongkir</span><span>Rp<?= number_format((int) $order['shipping_cost'], 0, ',', '.') ?></span></div>
                    <div class="d-flex justify-content-between fw-semibold fs-6 mt-1"><span>Total</span><span>Rp<?= number_format((int) $order['grand_total'], 0, ',', '.') ?></span></div>
                </div>
            </div>
        </div>

        <?php if ($photos !== []): ?>
            <div class="card shadow-sm mb-3">
                <div class="card-header fw-semibold">Foto yang Dibeli (<?= count($photos) ?>)</div>
                <div class="card-body">
                    <div class="row g-2">
                        <?php foreach ($photos as $photo): ?>
                            <div class="col-4 col-sm-3">
                                <?php if ((string) ($photo['thumb_path'] ?? '') !== ''): ?>
                                    <a href="<?= e(url('/thumbs/' . rawurlencode((string) $photo['thumb_path']))) ?>" target="_blank" rel="noopener">
                                        <img class="img-fluid rounded border" src="<?= e(url('/thumbs/' . rawurlencode((string) $photo['thumb_path']))) ?>"
                                             alt="Foto #<?= (int) $photo['photo_id'] ?>" loading="lazy">
                                    </a>
                                <?php endif; ?>
                                <div class="small text-muted text-center">#<?= (int) $photo['photo_id'] ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($needsShipping): ?>
            <div class="card shadow-sm mb-3">
                <div class="card-header fw-semibold">Pengiriman</div>
                <div class="card-body small">
                    <dl class="row mb-0">
                        <dt class="col-sm-3">Penerima</dt>
                        <dd class="col-sm-9"><?= e((string) ($order['ship_recipient'] ?? '')) ?> &middot; <?= e((string) ($order['ship_phone'] ?? '')) ?></dd>
                        <dt class="col-sm-3">Alamat</dt>
                        <dd class="col-sm-9"><?= e((string) ($order['ship_address'] ?? '')) ?></dd>
                        <dt class="col-sm-3">Wilayah</dt>
                        <dd class="col-sm-9"><?= e((string) ($order['ship_area_label'] ?? '')) ?> <?= e((string) ($order['ship_postal'] ?? '')) ?></dd>
                        <dt class="col-sm-3">Kurir</dt>
                        <dd class="col-sm-9"><?= e((string) ($order['courier_code'] ?? '')) ?> <?= e((string) ($order['courier_service'] ?? '')) ?></dd>
                    </dl>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm mb-3">
            <div class="card-header fw-semibold">Proses Pesanan</div>
            <div class="card-body">
                <form method="post" action="<?= e(url('/admin/orders/' . (int) $order['id'])) ?>">
                    <?= Csrf::field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="fulfillment_status">Status proses</label>
                        <select class="form-select" id="fulfillment_status" name="fulfillment_status" required>
                            <?php foreach ($fulfillmentLabels as $key => $label): ?>
                                <option value="<?= e($key) ?>" <?= (string) $order['fulfillment_status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="tracking_number">Nomor resi</label>
                        <input class="form-control" id="tracking_number" name="tracking_number" type="text" maxlength="80"
                               value="<?= e((string) ($order['tracking_number'] ?? '')) ?>" placeholder="Diisi manual oleh Mitra">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="admin_note">Catatan admin</label>
                        <textarea class="form-control" id="admin_note" name="admin_note" rows="3" maxlength="2000"><?= e((string) ($order['admin_note'] ?? '')) ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header fw-semibold">Riwayat Pembayaran</div>
            <div class="card-body p-0">
                <?php if ($payments === []): ?>
                    <div class="p-3 text-muted small">Belum ada notifikasi pembayaran.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th class="ps-3">Waktu</th>
                                    <th>Status</th>
                                    <th>Metode</th>
                                    <th class="text-end pe-3">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($payments as $payment): ?>
                                <tr>
                                    <td class="ps-3 small"><?= e((string) $payment['created_at']) ?></td>
                                    <td class="small">
                                        <?= e((string) $payment['transaction_status']) ?>
                                        <?php if (!empty($payment['fraud_status'])): ?>
                                            <span class="text-muted">(<?= e((string) $payment['fraud_status']) ?>)</span>
                                        <?php endif; ?>
                                        <?php if ((int) $payment['signature_valid'] !== 1): ?>
                                            <span class="badge text-bg-danger">Signature tidak valid</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small"><?= e((string) ($payment['payment_type'] ?? '-')) ?></td>
                                    <td class="text-end pe-3 small text-nowrap">Rp<?= number_format((float) $payment['gross_amount'], 0, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
