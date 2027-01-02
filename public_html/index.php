<?php
declare(strict_types=1);

/*
 * Front controller tunggal untuk web.
 * Semua request masuk lewat file ini (lihat .htaccess).
 */

use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\EventController;
use App\Controllers\Admin\OrderController;
use App\Controllers\Admin\ProductController;
use App\Controllers\CheckoutController;
use App\Controllers\DownloadController;
use App\Controllers\PublicController;
use App\Controllers\SearchController;
use App\Core\Csrf;
use App\Core\Router;

define('GENCO_PUBLIC_DIR', __DIR__);
require __DIR__ . '/../genco_app/app/bootstrap.php';

$router = new Router();

// CSRF untuk semua POST, kecuali webhook (RULES.md 5.1).
$requestPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?? '/');
$isWebhook = preg_match('#/webhook/midtrans$#', rtrim($requestPath, '/')) === 1;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !$isWebhook) {
    Csrf::requireValid();
}

// Publik (Fase 3)
$router->get('/', [PublicController::class, 'home']);
$router->get('/event', [PublicController::class, 'events']);
$router->get('/e/{slug}', [PublicController::class, 'event']);
$router->post('/e/{slug}/search', [SearchController::class, 'search']);
$router->get('/r/{token}', [SearchController::class, 'result']);
$router->get('/privasi', [PublicController::class, 'privacy']);
$router->get('/syarat', [PublicController::class, 'terms']);
$router->get('/terms', [PublicController::class, 'terms']);
$router->get('/refund', [PublicController::class, 'refund']);
$router->get('/tentang-kami', [PublicController::class, 'about']);
$router->get('/cara-pemesanan', [PublicController::class, 'howTo']);
$router->get('/klien-kami', [PublicController::class, 'clients']);
$router->get('/produk', [PublicController::class, 'products']);
$router->get('/faq', [PublicController::class, 'faq']);
$router->get('/kontak', [PublicController::class, 'contact']);

// Checkout dan pembayaran (Fase 4)
$router->get('/checkout/{token}', [CheckoutController::class, 'show']);
$router->post('/checkout/{token}', [CheckoutController::class, 'submit']);
$router->get('/pay/{order_code}', [CheckoutController::class, 'pay']);
$router->get('/order/{order_code}', [CheckoutController::class, 'status']);
$router->get('/download/{token}', [DownloadController::class, 'download']);

// Admin
$router->get('/admin/login', [AuthController::class, 'showLogin']);
$router->post('/admin/login', [AuthController::class, 'login']);
$router->post('/admin/logout', [AuthController::class, 'logout']);
$router->get('/admin', [DashboardController::class, 'index']);

// Admin: event
$router->get('/admin/events', [EventController::class, 'index']);
$router->get('/admin/events/new', [EventController::class, 'create']);
$router->post('/admin/events', [EventController::class, 'store']);
$router->get('/admin/events/{id}', [EventController::class, 'edit']);
$router->post('/admin/events/{id}', [EventController::class, 'update']);
$router->post('/admin/events/{id}/sync', [EventController::class, 'sync']);
$router->get('/admin/events/{id}/progress', [EventController::class, 'progress']);
$router->post('/admin/events/{id}/retry-failed', [EventController::class, 'retryFailed']);
$router->get('/admin/events/{id}/products', [EventController::class, 'products']);
$router->post('/admin/events/{id}/products', [EventController::class, 'saveProducts']);

// Admin: pesanan (Fase 5.5)
$router->get('/admin/orders', [OrderController::class, 'index']);
$router->get('/admin/orders/export.csv', [OrderController::class, 'export']);
$router->get('/admin/orders/{id}', [OrderController::class, 'show']);
$router->post('/admin/orders/{id}', [OrderController::class, 'update']);

// Admin: katalog add-on (Fase 4.1)
$router->get('/admin/products', [ProductController::class, 'index']);
$router->get('/admin/products/new', [ProductController::class, 'create']);
$router->post('/admin/products', [ProductController::class, 'store']);
$router->get('/admin/products/{id}', [ProductController::class, 'edit']);
$router->post('/admin/products/{id}', [ProductController::class, 'update']);

$router->dispatch();
