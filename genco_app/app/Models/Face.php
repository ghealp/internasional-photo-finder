<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Akses database untuk tabel faces dan jumlah wajah di photos.faces_count. */
final class Face
{
    /**
     * Ganti semua wajah satu foto lalu perbarui photos.faces_count.
     * Daftar kosong tetap valid: foto tanpa wajah jadi faces_count = 0 (STEPS.md 2.5).
     *
     * @param array<int,array{face_id:string,confidence:float,bbox:array<string,mixed>}> $faces
     * @return int jumlah wajah yang disimpan
     */
    public static function saveForPhoto(int $photoId, int $eventId, array $faces): int
    {
        return Database::transaction(static function () use ($photoId, $eventId, $faces): int {
            Database::query('DELETE FROM faces WHERE photo_id = ?', [$photoId]);

            $stmt = Database::pdo()->prepare(
                'INSERT INTO faces (photo_id, event_id, rekognition_face_id, confidence, bbox_json)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $count = 0;
            foreach ($faces as $face) {
                $bbox = json_encode($face['bbox'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $stmt->execute([
                    $photoId,
                    $eventId,
                    (string) $face['face_id'],
                    round((float) $face['confidence'], 2),
                    $bbox === false ? null : mb_substr($bbox, 0, 255),
                ]);
                $count++;
            }

            Database::query('UPDATE photos SET faces_count = ? WHERE id = ?', [$count, $photoId]);
            return $count;
        });
    }
}
