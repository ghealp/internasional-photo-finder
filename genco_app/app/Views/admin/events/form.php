<?php
/**
 * Form tambah/ubah event.
 * @var array{event:array<string,mixed>|null, input:array<string,string>, errors:list<string>} $data
 */
$event = $data['event'];
$input = $data['input'];
$action = $event === null ? url('/admin/events') : url('/admin/events/' . (int) $event['id']);
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <h1 class="h3 mb-0"><?= $event === null ? 'Tambah Event' : 'Ubah Event' ?></h1>
    <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('/admin/events')) ?>">Kembali</a>
</div>

<?php if ($event !== null && isset($data['progress'])): ?>
    <?= \App\Core\View::capture('admin/events/progress', $data) ?>
<?php endif; ?>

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
                <div class="col-md-6">
                    <label class="form-label" for="university_name">Nama universitas</label>
                    <input class="form-control" id="university_name" name="university_name" type="text"
                           maxlength="150" required value="<?= e($input['university_name']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="name">Nama event</label>
                    <input class="form-control" id="name" name="name" type="text"
                           maxlength="150" required value="<?= e($input['name']) ?>">
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="event_date">Tanggal event</label>
                    <input class="form-control" id="event_date" name="event_date" type="date"
                           value="<?= e($input['event_date']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="price_single">Harga per foto (Rp)</label>
                    <input class="form-control" id="price_single" name="price_single" type="number"
                           min="0" step="1" required value="<?= e($input['price_single']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="price_all">Paket semua foto (Rp)</label>
                    <input class="form-control" id="price_all" name="price_all" type="number"
                           min="0" step="1" value="<?= e($input['price_all']) ?>">
                    <div class="form-text">Kosongkan bila paket semua foto tidak tersedia.</div>
                </div>

                <div class="col-md-8">
                    <label class="form-label" for="drive_folder_id">ID folder Google Drive</label>
                    <input class="form-control" id="drive_folder_id" name="drive_folder_id" type="text"
                           maxlength="100" value="<?= e($input['drive_folder_id']) ?>">
                    <div class="form-text">Hanya huruf, angka, garis bawah, dan tanda hubung. Contoh: 1AbC_dEf-123.</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="retention_until">Retensi data wajah sampai</label>
                    <input class="form-control" id="retention_until" name="retention_until" type="date"
                           value="<?= e($input['retention_until']) ?>">
                    <div class="form-text">Setelah tanggal ini data wajah dihapus.</div>
                </div>

                <?php if ($event !== null): ?>
                    <div class="col-12">
                        <div class="text-muted small">
                            Slug: <code><?= e((string) $event['slug']) ?></code>
                            &middot; Status: <strong><?= e((string) $event['status']) ?></strong>
                            &middot; Slug tidak berubah saat edit.
                        </div>
                    </div>
                <?php else: ?>
                    <div class="col-12">
                        <div class="text-muted small">Slug dibuat otomatis dari nama universitas dan nama event.</div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><?= $event === null ? 'Simpan Event' : 'Simpan Perubahan' ?></button>
                <a class="btn btn-outline-secondary" href="<?= e(url('/admin/events')) ?>">Batal</a>
            </div>
        </form>
    </div>
</div>
