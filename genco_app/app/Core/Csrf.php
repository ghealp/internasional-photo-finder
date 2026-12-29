<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Token CSRF per sesi untuk semua form POST (kecuali /webhook/midtrans).
 */
final class Csrf
{
    private const SESSION_KEY = '_csrf_token';
    public const FIELD_NAME = '_csrf';

    /** Ambil token sesi; buat bila belum ada. */
    public static function token(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new \RuntimeException('Sesi belum aktif. CSRF membutuhkan sesi.');
        }
        if (!isset($_SESSION[self::SESSION_KEY]) || !is_string($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::SESSION_KEY];
    }

    /** Input hidden siap cetak di dalam form. */
    public static function field(): string
    {
        return '<input type="hidden" name="' . self::FIELD_NAME . '" value="' . e(self::token()) . '">';
    }

    public static function validate(?string $token): bool
    {
        if ($token === null || $token === '' || session_status() !== PHP_SESSION_ACTIVE) {
            return false;
        }
        $expected = $_SESSION[self::SESSION_KEY] ?? null;
        return is_string($expected) && $expected !== '' && hash_equals($expected, $token);
    }

    /** Hentikan request dengan 403 bila token tidak cocok. */
    public static function requireValid(): void
    {
        $raw = $_POST[self::FIELD_NAME] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        if (!self::validate(is_string($raw) ? $raw : null)) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=UTF-8');
            exit('Sesi form tidak valid. Muat ulang halaman lalu coba lagi.');
        }
    }
}
