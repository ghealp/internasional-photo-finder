<?php
declare(strict_types=1);

/*
 * Front controller tunggal untuk web.
 * Semua request masuk lewat file ini (lihat .htaccess).
 */

use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\DashboardController;
use App\Core\Csrf;
use App\Core\Router;

require __DIR__ . '/../genco_app/app/bootstrap.php';

$router = new Router();

// CSRF untuk semua POST, kecuali webhook (RULES.md 5.1).
$requestPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?? '/');
$isWebhook = preg_match('#/webhook/midtrans$#', rtrim($requestPath, '/')) === 1;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !$isWebhook) {
    Csrf::requireValid();
}

// Admin
$router->get('/admin/login', [AuthController::class, 'showLogin']);
$router->post('/admin/login', [AuthController::class, 'login']);
$router->post('/admin/logout', [AuthController::class, 'logout']);
$router->get('/admin', [DashboardController::class, 'index']);

$router->dispatch();
