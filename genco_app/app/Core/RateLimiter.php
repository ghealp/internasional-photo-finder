<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Pembatas laju berbasis tabel rate_limits (bucket + hash kunci).
 * Dipakai untuk percobaan login admin dan (nanti) pencarian selfie.
 * Kunci mentah (mis. IP) tidak pernah disimpan; hanya hash dengan APP_KEY.
 */
final class RateLimiter
{
    /** Apakah kunci sudah mencapai batas dalam jendela waktu sekarang. */
    public static function tooMany(string $bucket, string $key, int $maxAttempts, int $windowSeconds): bool
    {
        $row = self::find($bucket, $key);
        if ($row === null) {
            return false;
        }
        if (self::isExpired((string) $row['window_start'], $windowSeconds)) {
            return false;
        }
        return (int) $row['hits'] >= $maxAttempts;
    }

    /** Sisa detik sampai boleh mencoba lagi (0 bila jendela sudah lewat). */
    public static function retryAfter(string $bucket, string $key, int $windowSeconds): int
    {
        $row = self::find($bucket, $key);
        if ($row === null) {
            return 0;
        }
        $end = (int) strtotime((string) $row['window_start']) + $windowSeconds;
        return max(0, $end - time());
    }

    /**
     * Catat satu percobaan. Jendela baru dimulai bila jendela lama sudah lewat.
     * Satu query agar aman dari balapan antar-request.
     */
    public static function hit(string $bucket, string $key, int $windowSeconds): void
    {
        $hash = self::hashKey($key);
        $cutoff = date('Y-m-d H:i:s', time() - $windowSeconds);

        Database::query(
            'INSERT INTO rate_limits (bucket, key_hash, hits, window_start) VALUES (?, ?, 1, NOW())
             ON DUPLICATE KEY UPDATE
               hits = IF(window_start < ?, 1, hits + 1),
               window_start = IF(window_start < ?, NOW(), window_start)',
            [$bucket, $hash, $cutoff, $cutoff]
        );
    }

    /** Hapus catatan kunci (mis. setelah login berhasil). */
    public static function clear(string $bucket, string $key): void
    {
        Database::query('DELETE FROM rate_limits WHERE bucket = ? AND key_hash = ?', [$bucket, self::hashKey($key)]);
    }

    /** @return array{hits:int|string, window_start:string}|null */
    private static function find(string $bucket, string $key): ?array
    {
        $row = Database::query(
            'SELECT hits, window_start FROM rate_limits WHERE bucket = ? AND key_hash = ? LIMIT 1',
            [$bucket, self::hashKey($key)]
        )->fetch();

        return $row === false ? null : $row;
    }

    private static function isExpired(string $windowStart, int $windowSeconds): bool
    {
        $start = strtotime($windowStart);
        return $start === false || ($start + $windowSeconds) <= time();
    }

    private static function hashKey(string $key): string
    {
        return hash_hmac('sha256', $key, Env::string('APP_KEY', 'genco-rate-limit'));
    }
}
