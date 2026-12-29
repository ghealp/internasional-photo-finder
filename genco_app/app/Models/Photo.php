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

    /**
     * Ambil satu foto pending lalu klaim sebagai processing (atomik, STEPS.md 2.6).
     * Dipanggil hanya oleh worker yang memegang file lock.
     *
     * @return array{id:int,event_id:int,drive_file_id:string}|null
     */
    public static function claimNextPending(): ?array
    {
        return Database::transaction(static function (): ?array {
            $row = Database::query(
                "SELECT id, event_id, drive_file_id FROM photos
                 WHERE index_status = 'pending' ORDER BY id LIMIT 1 FOR UPDATE"
            )->fetch();
            if ($row === false) {
                return null;
            }
            Database::query(
                "UPDATE photos SET index_status = 'processing', processing_started_at = NOW(), error_message = NULL
                 WHERE id = ? AND index_status = 'pending'",
                [(int) $row['id']]
            );
            return [
                'id' => (int) $row['id'],
                'event_id' => (int) $row['event_id'],
                'drive_file_id' => (string) $row['drive_file_id'],
            ];
        });
    }

    /** Tandai foto selesai diindeks beserta ukuran asli dan path thumbnail. */
    public static function markDone(int $photoId, ?int $width, ?int $height, string $thumbPath): void
    {
        Database::query(
            "UPDATE photos SET index_status = 'done', error_message = NULL,
                width = ?, height = ?, thumb_path = ?
             WHERE id = ?",
            [$width, $height, $thumbPath, $photoId]
        );
    }

    /** Catat error; kembali pending bila percobaan < 3, selain itu failed (STEPS.md 2.6). */
    public static function markError(int $photoId, string $message): void
    {
        Database::query(
            "UPDATE photos SET
                index_status = IF(index_attempts + 1 >= 3, 'failed', 'pending'),
                index_attempts = index_attempts + 1,
                error_message = ?
             WHERE id = ?",
            [mb_substr($message, 0, 255), $photoId]
        );
    }

    /** Foto yang tersangkut processing lebih dari 10 menit dikembalikan ke pending. */
    public static function resetStuck(): int
    {
        $stmt = Database::query(
            "UPDATE photos SET index_status = 'pending'
             WHERE index_status = 'processing'
               AND (processing_started_at IS NULL OR processing_started_at < NOW() - INTERVAL 10 MINUTE)"
        );
        return $stmt->rowCount();
    }
}
