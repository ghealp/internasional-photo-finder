<?php
/**
 * Form tambah/ubah add-on (STEPS.md 4.1).
 * @var array{product:array<string,mixed>|null, input:array<string,string>, errors:list<string>} $data
 */
$product = $data['product'];
$input = $data['input'];
$action = $product === null ? url('/admin/products') : url('/admin/products/' . (int) $product['id']);
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <h1 class="h3 mb-0"><?= $product === null ? 'Tambah Add-on' : 'Ubah Add-on' ?></h1>
    <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('/admin/products')) ?>">Kembali</a>
</div>

<?php if ($data['errors'] !== []): ?>
    <div class="alert alert-danger py-2" role="alert">
        <ul class="mb-0 ps-3">
            <?php foreach ($data['errors'] as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body p-4">
        <form method="post" action="<?= e($action) ?>" novalidate>
            <?= \App\Core\Csrf::field() ?>

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="sku">SKU</label>
                    <input class="form-control" id="sku" name="sku" type="text" maxlength="40"
                           required value="<?= e($input['sku']) ?>">
                    <div class="form-text">Kode unik, mis. BINGKAI-A4.</div>
                </div>
                <div class="col-md-8">
                    <label class="form-label" for="name">Nama add-on</label>
                    <input class="form-control" id="name" name="name" type="text" maxlength="150"
                           required value="<?= e($input['name']) ?>">
                </div>

                <div class="col-12">
                    <label class="form-label" for="description">Deskripsi</label>
                    <textarea class="form-control" id="description" name="description" rows="2"
                              maxlength="500"><?= e($input['description']) ?></textarea>
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="price">Harga (Rp)</label>
                    <input class="form-control" id="price" name="price" type="number"
                           min="0" step="1" required value="<?= e($input['price']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="weight_gram">Berat (gram)</label>
                    <input class="form-control" id="weight_gram" name="weight_gram" type="number"
                           min="1" step="1" required value="<?= e($input['weight_gram']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="sort_order">Urutan tampil</label>
                    <input class="form-control" id="sort_order" name="sort_order" type="number"
                           step="1" value="<?= e($input['sort_order']) ?>">
                </div>

                <div class="col-md-3">
                    <label class="form-label" for="length_cm">Panjang (cm)</label>
                    <input class="form-control" id="length_cm" name="length_cm" type="number"
                           min="1" step="1" required value="<?= e($input['length_cm']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="width_cm">Lebar (cm)</label>
                    <input class="form-control" id="width_cm" name="width_cm" type="number"
                           min="1" step="1" required value="<?= e($input['width_cm']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="height_cm">Tinggi (cm)</label>
                    <input class="form-control" id="height_cm" name="height_cm" type="number"
                           min="1" step="1" required value="<?= e($input['height_cm']) ?>">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <div class="form-check mb-2">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" id="is_active" name="is_active" type="checkbox" value="1"
                               <?= $input['is_active'] === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_active">Aktif</label>
                    </div>
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><?= $product === null ? 'Simpan Add-on' : 'Simpan Perubahan' ?></button>
                <a class="btn btn-outline-secondary" href="<?= e(url('/admin/products')) ?>">Batal</a>
            </div>
        </form>
    </div>
</div>
