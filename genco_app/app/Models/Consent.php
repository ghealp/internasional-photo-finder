<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Akses database untuk tabel consents (STEPS.md 3.2). */
final class Consent
{
    /** Simpan persetujuan pemrosesan selfie dan kembalikan ID barisnya. */
    public static function create(int $eventId, string $version, string $ipHash): int
    {
        Database::query(
            'INSERT INTO consents (event_id, consent_version, ip_hash) VALUES (?, ?, ?)',
            [$eventId, $version, $ipHash]
        );
        return (int) Database::pdo()->lastInsertId();
    }
}
