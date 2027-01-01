<?php
/**
 * Add-on per event: aktif/nonaktif dan harga khusus (STEPS.md 4.1).
 * @var array{event:array<string,mixed>, products:list<array<string,mixed>>} $data
 */
$event = $data['event'];
$products = $data['products'];
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h3 mb-0">Add-on Event</h1>
        <div class="text-muted small"><?= e((string) $event['name']) ?> &middot; <?= e((string) $event['university_name']) ?></div>
    </div>
    <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('/admin/events')) ?>">Kembali</a>
</div>

<?php if ($products === []): ?>
    <div class="card shadow-sm">
        <div class="card-body p-4 text-center text-muted">
            Belum ada add-on di katalog.
            <a href="<?= e(url('/admin/products/new')) ?>">Tambah add-on</a> dulu.
        </div>
    </div>
<?php else: ?>
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <form method="post" action="<?= e(url('/admin/events/' . (int) $event['id'] . '/products')) ?>">
                <?= \App\Core\Csrf::field() ?>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Aktif</th>
                                <th>Add-on</th>
                                <th>Harga katalog</th>
                                <th style="width: 220px;">Harga khusus event (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($products as $product): ?>
                            <?php
                            $pid = (int) $product['id'];
                            $eventActive = (int) $product['event_active'] === 1;
                            $override = $product['price_override'];
                            ?>
                            <tr>
                                <td>
                                    <input type="hidden" name="active[<?= $pid ?>]" value="0">
                                    <input class="form-check-input" type="checkbox" id="active_<?= $pid ?>"
                                           name="active[<?= $pid ?>]" value="1" <?= $eventActive ? 'checked' : '' ?>
                                           <?= (int) $product['is_active'] !== 1 ? 'disabled' : '' ?>>
                                </td>
                                <td>
                                    <label class="fw-semibold" for="active_<?= $pid ?>"><?= e((string) $product['name']) ?></label>
                                    <div class="text-muted small">
                                        <code><?= e((string) $product['sku']) ?></code>
                                        <?php if ((int) $product['is_active'] !== 1): ?>
                                            &middot; nonaktif di katalog
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="text-nowrap">Rp<?= number_format((int) $product['price'], 0, ',', '.') ?></td>
                                <td>
                                    <input class="form-control form-control-sm" type="number" min="0" step="1"
                                           name="price_override[<?= $pid ?>]"
                                           value="<?= $override === null ? '' : e((string) $override) ?>"
                                           placeholder="Kosong = harga katalog">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
                    <a class="btn btn-outline-secondary" href="<?= e(url('/admin/events')) ?>">Batal</a>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>
