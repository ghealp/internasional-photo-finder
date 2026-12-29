<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\RateLimiter;
use App\Core\View;

/**
 * Halaman login dan logout admin.
 * Percobaan login dibatasi per IP + email: 5 kali gagal dalam 10 menit.
 */
final class AuthController
{
    private const BUCKET = 'admin_login';
    private const MAX_ATTEMPTS = 5;
    private const WINDOW_SECONDS = 600;

    public function showLogin(): void
    {
        if (Auth::check()) {
            redirect('/admin');
        }
        $this->renderLogin('', '');
    }

    public function login(): void
    {
        if (Auth::check()) {
            redirect('/admin');
        }

        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $limitKey = $this->clientIp() . '|' . $email;

        if (RateLimiter::tooMany(self::BUCKET, $limitKey, self::MAX_ATTEMPTS, self::WINDOW_SECONDS)) {
            $minutes = (int) ceil(RateLimiter::retryAfter(self::BUCKET, $limitKey, self::WINDOW_SECONDS) / 60);
            $this->renderLogin($email, "Terlalu banyak percobaan masuk. Coba lagi dalam {$minutes} menit.", 429);
            return;
        }

        if ($email === '' || $password === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            RateLimiter::hit(self::BUCKET, $limitKey, self::WINDOW_SECONDS);
            $this->renderLogin($email, 'Email atau kata sandi salah.', 422);
            return;
        }

        if (!Auth::attempt($email, $password)) {
            RateLimiter::hit(self::BUCKET, $limitKey, self::WINDOW_SECONDS);
            $this->renderLogin($email, 'Email atau kata sandi salah.', 422);
            return;
        }

        RateLimiter::clear(self::BUCKET, $limitKey);
        redirect('/admin');
    }

    public function logout(): void
    {
        Auth::logout();
        flash('success', 'Anda sudah keluar.');
        redirect('/admin/login');
    }

    private function renderLogin(string $email, string $error, int $status = 200): void
    {
        http_response_code($status);
        View::render('admin/login', [
            'title' => 'Masuk Admin',
            'email' => $email,
            'error' => $error,
        ], 'admin/layout');
    }

    private function clientIp(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }
}
