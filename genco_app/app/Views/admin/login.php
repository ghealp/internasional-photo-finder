<?php
/**
 * @var array{title:string, email:string, error:string} $data
 */
?>
<div class="row justify-content-center">
    <div class="col-12 col-sm-8 col-md-6 col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Masuk Admin</h1>

                <?php if ($data['error'] !== ''): ?>
                    <div class="alert alert-danger py-2" role="alert"><?= e($data['error']) ?></div>
                <?php endif; ?>

                <form method="post" action="<?= e(url('/admin/login')) ?>">
                    <?= \App\Core\Csrf::field() ?>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input id="email" name="email" type="email" class="form-control" required autocomplete="username" value="<?= e($data['email']) ?>">
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Kata sandi</label>
                        <input id="password" name="password" type="password" class="form-control" required autocomplete="current-password">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Masuk</button>
                </form>
            </div>
        </div>
    </div>
</div>
