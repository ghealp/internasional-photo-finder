<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Pembaca variabel lingkungan dari .env.
 * Nilai diambil dari $_ENV, $_SERVER, lalu getenv() (untuk CLI).
 */
final class Env
{
    /** Ambil nilai mentah. Kembalikan $default bila tidak ada. */
    public static function get(string $key, ?string $default = null): ?string
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? null;
        if ($value === null) {
            $fromEnv = getenv($key);
            $value = $fromEnv === false ? null : $fromEnv;
        }
        if ($value === null) {
            return $default;
        }
        return (string) $value;
    }

    public static function string(string $key, string $default = ''): string
    {
        return self::get($key, $default) ?? $default;
    }

    public static function int(string $key, int $default = 0): int
    {
        $value = self::get($key);
        if ($value === null || !is_numeric($value)) {
            return $default;
        }
        return (int) $value;
    }

    public static function float(string $key, float $default = 0.0): float
    {
        $value = self::get($key);
        if ($value === null || !is_numeric($value)) {
            return $default;
        }
        return (float) $value;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = self::get($key);
        if ($value === null) {
            return $default;
        }
        $parsed = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        return $parsed ?? $default;
    }

    /** Nilai wajib ada. Lempar error bila kosong agar salah konfigurasi cepat ketahuan. */
    public static function required(string $key): string
    {
        $value = self::get($key);
        if ($value === null || $value === '') {
            throw new \RuntimeException("Variabel .env wajib diisi: {$key}");
        }
        return $value;
    }
}
