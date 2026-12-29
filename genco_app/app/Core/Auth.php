<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Autentikasi admin berbasis sesi.
 * Semua route /admin/* wajib memanggil requireAdmin() (RULES.md 5.2).
 */
final class Auth
{
    private const SESSION_KEY = 'admin_id';

    /** Coba login. Berhasil: ganti ID sesi, simpan admin_id, perbarui last_login_at. */
    public static function attempt(string $email, string $password): bool
    {
        $row = Database::query(
            'SELECT id, password_hash FROM admins WHERE email = ? LIMIT 1',
            [strtolower(trim($email))]
        )->fetch();

        if ($row === false || !password_verify($password, (string) $row['password_hash'])) {
            return false;
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new \RuntimeException('Sesi belum aktif. Auth membutuhkan sesi.');
        }

        // Cegah session fixation.
        session_regenerate_id(true);
        $_SESSION[self::SESSION_KEY] = (int) $row['id'];

        $newHash = password_hash($password, PASSWORD_DEFAULT);
        if (password_needs_rehash((string) $row['password_hash'], PASSWORD_DEFAULT)) {
            Database::query('UPDATE admins SET password_hash = ? WHERE id = ?', [$newHash, (int) $row['id']]);
        }

        Database::query('UPDATE admins SET last_login_at = NOW() WHERE id = ?', [(int) $row['id']]);

        return true;
    }

    /** Hapus status login dan ganti ID sesi. */
    public static function logout(): void
    {
        unset($_SESSION[self::SESSION_KEY]);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function check(): bool
    {
        return session_status() === PHP_SESSION_ACTIVE
            && isset($_SESSION[self::SESSION_KEY])
            && is_int($_SESSION[self::SESSION_KEY]);
    }

    public static function id(): ?int
    {
        return self::check() ? (int) $_SESSION[self::SESSION_KEY] : null;
    }

    /** Ambil data admin yang sedang login, atau null. */
    public static function user(): ?array
    {
        $id = self::id();
        if ($id === null) {
            return null;
        }
        $row = Database::query(
            'SELECT id, name, email, last_login_at FROM admins WHERE id = ? LIMIT 1',
            [$id]
        )->fetch();

        if ($row === false) {
            // Akun sudah dihapus: bersihkan sesi.
            self::logout();
            return null;
        }
        return $row;
    }

    /** Hentikan request bila belum login. */
    public static function requireAdmin(): void
    {
        if (!self::check() || self::user() === null) {
            flash('error', 'Silakan masuk sebagai admin terlebih dahulu.');
            redirect('/admin/login');
        }
    }
}
