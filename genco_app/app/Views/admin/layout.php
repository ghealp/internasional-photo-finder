<?php
/**
 * Layout admin: Bootstrap 5 standar dengan logo dan warna primer (DESIGN.md bagian 7).
 * @var array{title:string, content:string, admin?:array<string,mixed>|null} $data
 */
$title = (string) ($data['title'] ?? 'Admin');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> - Admin Internasional Photo Finder</title>
    <link rel="icon" type="image/png" href="<?= e(url('/assets/img/favicon.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('/assets/css/tokens.css')) ?>">
    <style>
        body { font-family: var(--font-main); font-size: 15px; background: var(--c-bg-soft); }
        .admin-navbar { background: var(--c-white); border-bottom: 1px solid var(--c-border); }
        .admin-navbar img { height: 36px; width: auto; }
        .admin-navbar .navbar-brand { font-weight: 600; color: var(--c-heading); }
        .admin-navbar .nav-link { color: var(--c-link); font-weight: 500; }
        .admin-navbar .nav-link:hover, .admin-navbar .nav-link.active { color: var(--c-primary-text); }
        .btn-primary { background: var(--c-primary); border-color: var(--c-primary); color: var(--c-bg-dark); font-weight: 500; }
        .btn-primary:hover, .btn-primary:focus { background: var(--c-amber); border-color: var(--c-amber); color: var(--c-bg-dark); }
        .btn-outline-primary { border-color: var(--c-primary); color: var(--c-primary-text); }
        .btn-outline-primary:hover { background: var(--c-primary); border-color: var(--c-primary); color: var(--c-bg-dark); }
        .form-control:focus { border-color: var(--c-primary); box-shadow: 0 0 0 .2rem rgba(248, 128, 0, .2); }
        .card { border-color: var(--c-border); border-radius: var(--radius-card); }
        .admin-main { padding: 28px 0 48px; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand admin-navbar">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="<?= e(url('/admin')) ?>">
                <img src="<?= e(url('/assets/img/logo@2x.png')) ?>" alt="Logo Internasional" width="600" height="84">
                <span class="d-none d-sm-inline">Admin</span>
            </a>
            <?php if (!empty($data['admin'])): ?>
                <div class="d-flex align-items-center gap-3">
                    <a class="nav-link d-none d-md-inline<?= ($data['active'] ?? '') === 'dashboard' || !isset($data['active']) ? ' active' : '' ?>" href="<?= e(url('/admin')) ?>">Dashboard</a>
                    <a class="nav-link d-none d-md-inline<?= ($data['active'] ?? '') === 'events' ? ' active' : '' ?>" href="<?= e(url('/admin/events')) ?>">Event</a>
                    <a class="nav-link d-none d-md-inline<?= ($data['active'] ?? '') === 'orders' ? ' active' : '' ?>" href="<?= e(url('/admin/orders')) ?>">Pesanan</a>
                    <a class="nav-link d-none d-md-inline<?= ($data['active'] ?? '') === 'products' ? ' active' : '' ?>" href="<?= e(url('/admin/products')) ?>">Add-on</a>
                    <span class="text-muted d-none d-lg-inline"><?= e((string) ($data['admin']['name'] ?? '')) ?></span>
                    <form method="post" action="<?= e(url('/admin/logout')) ?>" class="m-0">
                        <?= \App\Core\Csrf::field() ?>
                        <button type="submit" class="btn btn-sm btn-outline-secondary">Keluar</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </nav>

    <main class="admin-main">
        <div class="container">
            <?php foreach (flash() as $type => $messages): ?>
                <?php foreach ($messages as $message): ?>
                    <div class="alert alert-<?= e($type === 'success' ? 'success' : 'danger') ?> py-2" role="alert"><?= e($message) ?></div>
                <?php endforeach; ?>
            <?php endforeach; ?>
            <?= $data['content'] ?>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
</body>
</html>
