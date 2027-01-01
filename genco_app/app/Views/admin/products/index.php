<?php
/**
 * Daftar add-on (STEPS.md 4.1).
 * @var array{products:list<array<string,mixed>>} $data
 */
$products = $data['products'];
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <h1 class="h3 mb-0">Add-on</h1>
    <a class="btn btn-primary" href="<?= e(url('/admin/products/new')) ?>">Tambah Add-on</a>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <?php if ($products === []): ?>
            <div class="p-4 text-center text-muted">
                Belum ada add-on. Klik <strong>Tambah Add-on</strong> untuk membuat produk pertama.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>SKU</th>
                            <th>Nama</th>
                            <th>Harga</th>
                            <th>Berat</th>
                            <th>Ukuran (cm)</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td><code><?= e((string) $product['sku']) ?></code></td>
                            <td>
                                <div class="fw-semibold"><?= e((string) $product['name']) ?></div>
                                <?php if (!empty($product['description'])): ?>
                                    <div class="text-muted small"><?= e((string) $product['description']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap">Rp<?= number_format((int) $product['price'], 0, ',', '.') ?></td>
                            <td class="text-nowrap"><?= (int) $product['weight_gram'] ?> g</td>
                            <td class="text-nowrap">
                                <?= (int) $product['length_cm'] ?> &times; <?= (int) $product['width_cm'] ?> &times; <?= (int) $product['height_cm'] ?>
                            </td>
                            <td>
                                <span class="badge text-bg-<?= (int) $product['is_active'] === 1 ? 'success' : 'secondary' ?>">
                                    <?= (int) $product['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-sm btn-outline-primary" href="<?= e(url('/admin/products/' . (int) $product['id'])) ?>">Ubah</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
