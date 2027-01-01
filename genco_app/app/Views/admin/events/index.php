<?php
/**
 * Daftar event.
 * @var array{events:list<array<string,mixed>>} $data
 */
$statusLabels = [
    'draft' => ['Draf', 'secondary'],
    'syncing' => ['Sinkron', 'info'],
    'indexing' => ['Indexing', 'info'],
    'active' => ['Aktif', 'success'],
    'closed' => ['Ditutup', 'warning'],
    'archived' => ['Arsip', 'dark'],
];
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <h1 class="h3 mb-0">Event</h1>
    <a class="btn btn-primary" href="<?= e(url('/admin/events/new')) ?>">Tambah Event</a>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <?php if ($data['events'] === []): ?>
            <div class="p-4 text-center text-muted">
                Belum ada event. Klik <strong>Tambah Event</strong> untuk membuat event pertama.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Universitas / Event</th>
                            <th>Tanggal</th>
                            <th>Harga</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($data['events'] as $event): ?>
                        <?php [$label, $color] = $statusLabels[(string) $event['status']] ?? ['-', 'secondary']; ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e((string) $event['name']) ?></div>
                                <div class="text-muted small"><?= e((string) $event['university_name']) ?></div>
                                <div class="text-muted small">/e/<?= e((string) $event['slug']) ?></div>
                            </td>
                            <td class="text-nowrap"><?= e((string) ($event['event_date'] ?? '-')) ?></td>
                            <td class="text-nowrap small">
                                <div>Satuan: Rp<?= number_format((int) $event['price_single'], 0, ',', '.') ?></div>
                                <div>Semua: <?= $event['price_all'] === null ? '-' : 'Rp' . number_format((int) $event['price_all'], 0, ',', '.') ?></div>
                            </td>
                            <td><span class="badge text-bg-<?= e($color) ?>"><?= e($label) ?></span></td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/admin/events/' . (int) $event['id'])) ?>">Ubah</a>
                                <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/admin/events/' . (int) $event['id'] . '/products')) ?>">Add-on</a>
                                <form method="post" action="<?= e(url('/admin/events/' . (int) $event['id'] . '/sync')) ?>" class="d-inline">
                                    <?= \App\Core\Csrf::field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-success"
                                        <?= empty($event['drive_folder_id']) || $event['status'] === 'archived' ? 'disabled title="Isi ID folder Google Drive dulu"' : '' ?>>Sinkron</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
