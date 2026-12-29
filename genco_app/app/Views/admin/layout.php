<?php
/**
 * Layout admin sementara untuk Fase 1.5.
 * Layout Bootstrap resmi dibuat di Fase 1.6.
 * @var array{title:string, content:string} $data
 */
$title = (string) ($data['title'] ?? 'Admin');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> - Internasional Photo Finder</title>
    <style>
        body { font-family: system-ui, -apple-system, "Segoe UI", Arial, sans-serif; margin: 0; background: #F5FCFF; color: #494949; }
        .bar { background: #262626; color: #fff; padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; }
        .bar a, .bar button { color: #fff; background: none; border: 0; font: inherit; cursor: pointer; text-decoration: none; }
        main { max-width: 960px; margin: 32px auto; padding: 0 16px; }
        .card { background: #fff; border: 1px solid #E3EEF4; border-radius: 12px; padding: 24px; max-width: 420px; }
        label { display: block; margin: 12px 0 4px; }
        input { width: 100%; box-sizing: border-box; padding: 10px; border: 1px solid #E3EEF4; border-radius: 8px; font: inherit; }
        .btn { margin-top: 16px; padding: 10px 18px; background: #F88000; color: #262626; border: 0; border-radius: 999px; font-weight: 600; cursor: pointer; }
        .alert { padding: 10px 12px; border-radius: 8px; margin-bottom: 12px; }
        .alert-error { background: #FDECEC; color: #8A1F1F; }
        .alert-success { background: #E8F7EC; color: #1E6B32; }
        h1 { color: #384048; }
    </style>
</head>
<body>
    <div class="bar">
        <strong>Internasional Photo Finder</strong>
        <?php if (!empty($data['admin'])): ?>
            <form method="post" action="<?= e(url('/admin/logout')) ?>">
                <?= \App\Core\Csrf::field() ?>
                <button type="submit">Keluar</button>
            </form>
        <?php endif; ?>
    </div>
    <main>
        <?php foreach (flash() as $type => $messages): ?>
            <?php foreach ($messages as $message): ?>
                <div class="alert alert-<?= e($type === 'success' ? 'success' : 'error') ?>"><?= e($message) ?></div>
            <?php endforeach; ?>
        <?php endforeach; ?>
        <?= $data['content'] ?>
    </main>
</body>
</html>
