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

    /**
     * Jumlah foto per status untuk satu event + persentase selesai diproses (STEPS.md 2.7).
     * Selesai diproses = done + failed; persentase dibulatkan ke bawah agar belum 100% saat masih ada pending.
     *
     * @return array{pending:int,processing:int,done:int,failed:int,total:int,percent:int}
     */
    public static function progressForEvent(int $eventId): array
    {
        $rows = Database::query(
            'SELECT index_status, COUNT(*) AS n FROM photos WHERE event_id = ? GROUP BY index_status',
            [$eventId]
        )->fetchAll();
        $counts = ['pending' => 0, 'processing' => 0, 'done' => 0, 'failed' => 0];
        foreach ($rows as $row) {
            $status = (string) $row['index_status'];
            if (isset($counts[$status])) {
                $counts[$status] = (int) $row['n'];
            }
        }
        $total = array_sum($counts);
        $processed = $counts['done'] + $counts['failed'];
        $counts['total'] = $total;
        $counts['percent'] = $total > 0 ? (int) floor($processed * 100 / $total) : 0;
        return $counts;
    }

    /**
     * Ambil foto selesai diindeks (punya thumbnail) berdasarkan daftar ID untuk satu event.
     * Dipakai galeri hasil pencarian (STEPS.md 3.5).
     *
     * @param list<int> $ids
     * @return array<int,array{id:int, thumb_path:string}> id foto => data
     */
    public static function doneByIds(int $eventId, array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $v): bool => $v > 0)));
        if ($ids === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $rows = Database::query(
            "SELECT id, thumb_path FROM photos
             WHERE event_id = ? AND index_status = 'done' AND thumb_path IS NOT NULL AND thumb_path <> ''
               AND id IN ({$placeholders})",
            array_merge([$eventId], $ids)
        )->fetchAll();

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row['id']] = ['id' => (int) $row['id'], 'thumb_path' => (string) $row['thumb_path']];
        }
        return $out;
    }

    /** Kembalikan foto failed ke pending dengan jatah percobaan baru (tombol coba ulang, STEPS.md 2.7). */
    public static function requeueFailed(int $eventId): int
    {
        $stmt = Database::query(
            "UPDATE photos SET index_status = 'pending', index_attempts = 0, error_message = NULL, processing_started_at = NULL
             WHERE event_id = ? AND index_status = 'failed'",
            [$eventId]
        );
        return $stmt->rowCount();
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
