<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Env;

/** Akses database untuk tabel download_tokens (STEPS.md 4.7). */
final class DownloadToken
{
    /**
     * Buat token download untuk semua foto pesanan. Idempotent: foto yang sudah punya
     * token pada pesanan ini dilewati, jadi aman dipanggil ulang.
     *
     * @param list<int> $photoIds
     * @return int jumlah token baru
     */
    public static function ensureForOrder(int $orderId, array $photoIds): int
    {
        $days = max(1, Env::int('DOWNLOAD_TOKEN_DAYS', 7));
        $maxDownloads = max(1, Env::int('DOWNLOAD_MAX_PER_ITEM', 5));
        $expiresAt = date('Y-m-d H:i:s', time() + $days * 86400);
        $created = 0;

        Database::transaction(static function () use ($orderId, $photoIds, $expiresAt, $maxDownloads, &$created): void {
            $exists = Database::pdo()->prepare(
                'SELECT id FROM download_tokens WHERE order_id = ? AND photo_id = ? LIMIT 1'
            );
            $insert = Database::pdo()->prepare(
                'INSERT INTO download_tokens (order_id, photo_id, token, expires_at, max_downloads)
                 VALUES (?, ?, ?, ?, ?)'
            );
            foreach (array_unique(array_map('intval', $photoIds)) as $photoId) {
                if ($photoId < 1) {
                    continue;
                }
                $exists->execute([$orderId, $photoId]);
                if ($exists->fetch() !== false) {
                    continue;
                }
                $insert->execute([$orderId, $photoId, bin2hex(random_bytes(32)), $expiresAt, $maxDownloads]);
                $created++;
            }
        });

        return $created;
    }

    /**
     * Klaim satu kuota unduh secara atomik lalu kembalikan data foto.
     * Null bila token salah, kedaluwarsa, kuota habis, atau pesanan belum/tidak lagi paid.
     *
     * @return array<string,mixed>|null
     */
    public static function claim(string $token): ?array
    {
        $stmt = Database::pdo()->prepare(
            "UPDATE download_tokens dt
             JOIN orders o ON o.id = dt.order_id
             SET dt.download_count = dt.download_count + 1
             WHERE dt.token = ? AND dt.expires_at > NOW()
               AND dt.download_count < dt.max_downloads
               AND o.status = 'paid'"
        );
        $stmt->execute([$token]);
        if ($stmt->rowCount() !== 1) {
            return null;
        }

        $row = Database::query(
            'SELECT dt.order_id, dt.photo_id, p.event_id, p.drive_file_id, p.file_name
             FROM download_tokens dt
             JOIN photos p ON p.id = dt.photo_id
             WHERE dt.token = ? LIMIT 1',
            [$token]
        )->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Semua token download untuk satu pesanan, beserta info foto dan status bisa unduh.
     *
     * @return list<array<string,mixed>>
     */
    public static function forOrder(int $orderId): array
    {
        return Database::query(
            'SELECT dt.id, dt.photo_id, dt.token, dt.expires_at, dt.max_downloads, dt.download_count,
                    p.thumb_path, p.file_name,
                    (dt.expires_at > NOW() AND dt.download_count < dt.max_downloads) AS usable
             FROM download_tokens dt
             JOIN photos p ON p.id = dt.photo_id
             WHERE dt.order_id = ?
             ORDER BY dt.id',
            [$orderId]
        )->fetchAll();
    }
}
