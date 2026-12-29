<?php
declare(strict_types=1);

use Dotenv\Dotenv;

/*
 * Bootstrap aplikasi.
 * Dipanggil oleh public_html/index.php (web) dan cron/*.php (CLI).
 * Tugas: muat autoload, muat .env, atur zona waktu, error, dan sesi.
 */

$appDir = dirname(__DIR__);

// 1. Autoload Composer
$autoload = $appDir . '/vendor/autoload.php';
if (!is_file($autoload)) {
    http_response_code(500);
    exit('Dependensi belum terpasang. Jalankan composer install di folder genco_app.');
}
require $autoload;

// 2. Muat .env (tanpa menimpa variabel lingkungan yang sudah ada)
$envFile = $appDir . '/.env';
if (is_file($envFile)) {
    Dotenv::createImmutable($appDir)->safeLoad();
}

// 3. Zona waktu konsisten (lihat RULES.md bagian 4.5)
date_default_timezone_set('Asia/Jakarta');

// 4. Error: jangan tampilkan di production, selalu tulis ke log
$appDebug = filter_var($_ENV['APP_DEBUG'] ?? 'false', FILTER_VALIDATE_BOOLEAN);
ini_set('display_errors', $appDebug ? '1' : '0');
ini_set('display_startup_errors', $appDebug ? '1' : '0');
ini_set('log_errors', '0');
error_reporting(E_ALL);

$logDir = $appDir . '/storage/logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0755, true);
}

/** Tulis satu baris error ke log harian. Rahasia tidak boleh masuk ke sini. */
$writeLog = static function (string $level, string $message, string $file = '', int $line = 0) use ($logDir): void {
    $logFile = $logDir . '/app-' . date('Y-m-d') . '.log';
    $where = $file !== '' ? ' di ' . $file . ':' . $line : '';
    $lineText = '[' . date('Y-m-d H:i:s') . '] ' . $level . ': ' . $message . $where . PHP_EOL;
    @file_put_contents($logFile, $lineText, FILE_APPEND | LOCK_EX);
};

// Ubah warning/notice menjadi ErrorException agar tertangani konsisten.
// Operator @ tetap diabaikan.
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

// Exception yang tidak tertangani: catat, lalu tampilkan halaman umum.
set_exception_handler(static function (Throwable $e) use ($appDebug, $writeLog): void {
    $writeLog('ERROR', $e->getMessage() . ' (' . get_class($e) . ')', $e->getFile(), $e->getLine());

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
        exit(1);
    }

    http_response_code(500);
    header('Content-Type: text/html; charset=UTF-8');
    if ($appDebug) {
        echo '<pre>' . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') . '</pre>';
    } else {
        try {
            \App\Core\View::render('public/error', [
                'title' => 'Terjadi Kesalahan',
                'status' => 500,
                'message' => 'Terjadi kendala. Silakan coba lagi beberapa saat lagi.',
            ], 'layout');
        } catch (Throwable $inner) {
            echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Terjadi Kesalahan</title></head>'
                . '<body><h1>Terjadi kesalahan</h1><p>Silakan coba lagi beberapa saat lagi.</p></body></html>';
        }
    }
    exit;
});

// 5. Sesi aman untuk web (CLI/cron tidak memakai sesi)
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'secure' => $isHttps,
        'samesite' => 'Lax',
    ]);
    session_start();
}
