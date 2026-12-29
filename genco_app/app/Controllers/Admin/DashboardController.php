<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\View;

/** Dashboard admin. Masih kosong; ringkasan diisi di fase berikutnya. */
final class DashboardController
{
    public function index(): void
    {
        Auth::requireAdmin();

        View::render('admin/dashboard', [
            'title' => 'Dashboard Admin',
            'admin' => Auth::user(),
        ], 'admin/layout');
    }
}
