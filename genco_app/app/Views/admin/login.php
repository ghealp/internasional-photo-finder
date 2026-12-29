<?php
/**
 * @var array{title:string, email:string, error:string} $data
 */
?>
<div class="card">
    <h1>Masuk Admin</h1>

    <?php if ($data['error'] !== ''): ?>
        <div class="alert alert-error"><?= e($data['error']) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('/admin/login')) ?>">
        <?= \App\Core\Csrf::field() ?>
        <label for="email">Email</label>
        <input id="email" name="email" type="email" required autocomplete="username" value="<?= e($data['email']) ?>">

        <label for="password">Kata sandi</label>
        <input id="password" name="password" type="password" required autocomplete="current-password">

        <button type="submit" class="btn">Masuk</button>
    </form>
</div>
