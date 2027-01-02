<?php
/**
 * Daftar pesanan admin (STEPS.md 5.5).
 * @var list<array<string,mixed>> $data['orders']
 * @var array<string,mixed> $data['filters']
 * @var list<array<string,mixed>> $data['events']
 * @var array<string,string> $data['statusLabels']
 * @var array<string,string> $data['fulfillmentLabels']
 * @var int $data['total']
 * @var int $data['page']
 * @var int $data['pages']
 */
$orders = $data['orders'];
$filters = $data['filters'];
$events = $data['events'];
$statusLabels = $data['statusLabels'];
$fulfillmentLabels = $data['fulfillmentLabels'];
$total = (int) $data['total'];
$page = (int) $data['page'];
$pages = (int) $data['pages'];

$query = array_filter([
    'status' => $filters['status'],
    'fulfillment' => $filters['fulfillment'],
    'event_id' => $filters['event_id'] > 0 ? $filters['event_id'] : '',
    'date_from' => $filters['date_from'],
    'date_to' => $filters['date_to'],
    'q' => $filters['q'],
], static fn ($v): bool => $v !== '' && $v !== null && $v !== 0);
$exportUrl = url('/admin/orders/export.csv') . ($query !== [] ? '?' . http_build_query($query) : '');
$pageUrl = static function (int $n) use ($query): string {
    $q = $query;
    if ($n > 1) {
        $q['page'] = $n;
    }
    return url('/admin/orders') . ($q !== [] ? '?' . http_build_query($q) : '');
};
$statusBadge = static function (string $status): string {
    return match ($status) {
        'paid' => 'success',
        'pending_payment' => 'warning',
        'failed' => 'danger',
        default => 'secondary',
    };
};
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <h1 class="h3 mb-0">Pesanan <span class="text-muted fs-6 fw-normal">(<?= $total ?>)</span></h1>
    <a class="btn btn-outline-primary" href="<?= e($exportUrl) ?>">Export CSV (Sudah Dibayar)</a>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <form method="get" action="<?= e(url('/admin/orders')) ?>" class="row g-2 align-items-end">
            <div class="col-sm-6 col-lg-3">
                <label class="form-label small mb-1" for="q">Cari kode / nama / email</label>
                <input class="form-control form-control-sm" id="q" name="q" type="text" maxlength="100" value="<?= e((string) $filters['q']) ?>">
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label small mb-1" for="status">Status bayar</label>
                <select class="form-select form-select-sm" id="status" name="status">
                    <option value="">Semua</option>
                    <?php foreach ($statusLabels as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $filters['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label small mb-1" for="fulfillment">Status proses</label>
                <select class="form-select form-select-sm" id="fulfillment" name="fulfillment">
                    <option value="">Semua</option>
                    <?php foreach ($fulfillmentLabels as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $filters['fulfillment'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-lg-2">
                <label class="form-label small mb-1" for="event_id">Event</label>
                <select class="form-select form-select-sm" id="event_id" name="event_id">
                    <option value="">Semua</option>
                    <?php foreach ($events as $event): ?>
                        <option value="<?= (int) $event['id'] ?>" <?= (int) $filters['event_id'] === (int) $event['id'] ? 'selected' : '' ?>>
                            <?= e((string) $event['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label small mb-1" for="date_from">Tanggal dari</label>
                <input class="form-control form-control-sm" id="date_from" name="date_from" type="date" value="<?= e((string) $filters['date_from']) ?>">
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label small mb-1" for="date_to">Tanggal sampai</label>
                <input class="form-control form-control-sm" id="date_to" name="date_to" type="date" value="<?= e((string) $filters['date_to']) ?>">
            </div>
            <div class="col-12 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary">Terapkan Filter</button>
                <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/admin/orders')) ?>">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <?php if ($orders === []): ?>
            <div class="p-4 text-center text-muted">Belum ada pesanan yang cocok dengan filter.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Kode / Tanggal</th>
                            <th>Pembeli</th>
                            <th>Event</th>
                            <th>Total</th>
                            <th>Bayar</th>
                            <th>Proses</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($orders as $order): ?>
                        <?php $status = (string) $order['status']; ?>
                        <tr>
                            <td class="text-nowrap">
                                <div class="fw-semibold"><code><?= e((string) $order['order_code']) ?></code></div>
                                <div class="text-muted small"><?= e((string) $order['created_at']) ?></div>
                            </td>
                            <td>
                                <div><?= e((string) $order['buyer_name']) ?></div>
                                <div class="text-muted small"><?= e((string) $order['buyer_email']) ?></div>
                            </td>
                            <td>
                                <div class="small"><?= e((string) ($order['event_name'] ?? '-')) ?></div>
                                <div class="text-muted small"><?= e((string) ($order['university_name'] ?? '')) ?></div>
                            </td>
                            <td class="text-nowrap">Rp<?= number_format((int) $order['grand_total'], 0, ',', '.') ?></td>
                            <td><span class="badge text-bg-<?= e($statusBadge($status)) ?>"><?= e($statusLabels[$status] ?? $status) ?></span></td>
                            <td>
                                <span class="badge text-bg-light border"><?= e($fulfillmentLabels[(string) $order['fulfillment_status']] ?? '-') ?></span>
                                <?php if (!empty($order['needs_shipping'])): ?>
                                    <span class="badge text-bg-info">Kirim</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/admin/orders/' . (int) $order['id'])) ?>">Detail</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    <?php if ($pages > 1): ?>
        <div class="card-footer d-flex justify-content-between align-items-center">
            <span class="small text-muted">Halaman <?= $page ?> dari <?= $pages ?></span>
            <div class="d-flex gap-2">
                <?php if ($page > 1): ?>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= e($pageUrl($page - 1)) ?>">&laquo; Sebelumnya</a>
                <?php endif; ?>
                <?php if ($page < $pages): ?>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= e($pageUrl($page + 1)) ?>">Berikutnya &raquo;</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
