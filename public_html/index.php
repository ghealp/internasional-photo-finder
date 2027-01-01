<?php
declare(strict_types=1);

/*
 * Front controller tunggal untuk web.
 * Semua request masuk lewat file ini (lihat .htaccess).
 */

use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\EventController;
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

$router->dispatch();
