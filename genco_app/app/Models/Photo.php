<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Akses database untuk tabel photos. */
final class Photo
{
    /**
     * Simpan daftar file Drive baru ke tabel photos. Duplikat (event + drive_file_id) diabaikan.
     * Semua foto baru berstatus 'pending'.
     *
     * @param iterable<array{id:string, name:string}> $images
     * @return int jumlah foto yang benar-benar ditambahkan
     */
    public static function insertIgnore(int $eventId, iterable $images): int
    {
        $inserted = 0;
        Database::transaction(static function () use ($eventId, $images, &$inserted): void {
            $stmt = Database::pdo()->prepare(
                'INSERT IGNORE INTO photos (event_id, drive_file_id, file_name) VALUES (?, ?, ?)'
            );
            foreach ($images as $image) {
                $name = mb_substr((string) $image['name'], 0, 255);
                $stmt->execute([$eventId, (string) $image['id'], $name]);
                $inserted += $stmt->rowCount();
            }
        });
        return $inserted;
    }
}
