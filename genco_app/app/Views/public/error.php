<?php
/**
 * Halaman error umum (404, 405, 500).
 * @var array{status:int, title:string, message:string} $data
 */
?>
<section class="container">
    <div class="error-page">
        <div class="error-code"><?= (int) $data['status'] ?></div>
        <h1><?= e($data['title']) ?></h1>
        <p><?= e($data['message']) ?></p>
        <p><a class="btn-main" href="<?= e(url('/')) ?>">Kembali ke Beranda</a></p>
    </div>
</section>
