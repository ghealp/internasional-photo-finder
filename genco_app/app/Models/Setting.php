<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Akses database untuk tabel settings (key/value). */
final class Setting
{
    public static function get(string $key, string $default = ''): string
    {
        $row = Database::query('SELECT `value` FROM settings WHERE `key` = ? LIMIT 1', [$key])->fetch();
        if ($row === false || $row['value'] === null) {
            return $default;
        }
        return (string) $row['value'];
    }
}
