<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/** Akses database untuk tabel events. */
final class Event
{
    /** @return list<array<string,mixed>> */
    public static function all(): array
    {
        return Database::query(
            'SELECT id, university_name, name, slug, event_date, drive_folder_id, status,
                    price_single, price_all, retention_until, created_at
             FROM events
             ORDER BY created_at DESC, id DESC'
        )->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public static function find(int $id): ?array
    {
        $row = Database::query(
            'SELECT id, university_name, name, slug, event_date, drive_folder_id, status,
                    sync_requested, last_synced_at, price_single, price_all, retention_until, created_at
             FROM events WHERE id = ? LIMIT 1',
            [$id]
        )->fetch();

        return $row === false ? null : $row;
    }

    /** @return array<string,mixed>|null event aktif berdasarkan slug (halaman publik). */
    public static function findActiveBySlug(string $slug): ?array
    {
        $row = Database::query(
            "SELECT id, university_name, name, slug, event_date, venue, cover_image,
                    price_single, price_all, status
             FROM events WHERE slug = ? AND status = 'active' LIMIT 1",
            [$slug]
        )->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Event aktif untuk beranda dan daftar event (STEPS.md 3.1).
     * Filter $q mencocokkan nama universitas atau nama event.
     *
     * @return list<array<string,mixed>>
     */
    public static function activeList(string $q = ''): array
    {
        $sql = "SELECT e.id, e.university_name, e.name, e.slug, e.event_date, e.venue, e.cover_image,
                       e.price_single, e.price_all,
                       (SELECT COUNT(*) FROM photos p WHERE p.event_id = e.id AND p.index_status = 'done') AS photo_count
                FROM events e
                WHERE e.status = 'active'";
        $params = [];
        if ($q !== '') {
            $sql .= ' AND (e.university_name LIKE ? OR e.name LIKE ?)';
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
            $params[] = $like;
            $params[] = $like;
        }
        $sql .= ' ORDER BY e.event_date DESC, e.id DESC';
        return Database::query($sql, $params)->fetchAll();
    }

    /** Apakah slug sudah dipakai event lain. */
    public static function slugExists(string $slug, ?int $exceptId = null): bool
    {
        $sql = 'SELECT id FROM events WHERE slug = ?';
        $params = [$slug];
        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }
        return Database::query($sql . ' LIMIT 1', $params)->fetch() !== false;
    }

    /** Buat slug unik dari teks (huruf kecil, tanda hubung, akhiran -2, -3, ...). */
    public static function uniqueSlug(string $base, ?int $exceptId = null): string
    {
        $slug = strtolower(trim($base));
        $slug = (string) preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');
        if ($slug === '') {
            $slug = 'event';
        }
        $slug = substr($slug, 0, 150);

        $candidate = $slug;
        $suffix = 2;
        while (self::slugExists($candidate, $exceptId)) {
            $candidate = $slug . '-' . $suffix;
            $suffix++;
        }
        return $candidate;
    }

    /** @param array<string,mixed> $data */
    public static function create(array $data): int
    {
        Database::query(
            'INSERT INTO events
                (university_name, name, slug, event_date, drive_folder_id,
                 price_single, price_all, retention_until)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $data['university_name'],
                $data['name'],
                $data['slug'],
                $data['event_date'],
                $data['drive_folder_id'],
                $data['price_single'],
                $data['price_all'],
                $data['retention_until'],
            ]
        );
        return (int) Database::pdo()->lastInsertId();
    }

    /** Minta worker menyinkronkan folder Drive event ini. */
    public static function requestSync(int $id): void
    {
        Database::query(
            "UPDATE events SET sync_requested = 1,
                status = IF(status = 'draft', 'syncing', status)
             WHERE id = ?",
            [$id]
        );
    }

    /** @return list<array<string,mixed>> event yang menunggu sinkron, urut id */
    public static function pendingSync(): array
    {
        return Database::query(
            'SELECT id, drive_folder_id, status FROM events WHERE sync_requested = 1 ORDER BY id'
        )->fetchAll();
    }

    /** Tandai sinkron selesai: reset permintaan, simpan waktu, pindah status syncing -> indexing. */
    public static function markSynced(int $id): void
    {
        Database::query(
            "UPDATE events SET sync_requested = 0, last_synced_at = NOW(),
                status = IF(status = 'syncing', 'indexing', status)
             WHERE id = ?",
            [$id]
        );
    }

    /** Sinkron gagal: reset permintaan dan kembalikan status syncing -> draft agar bisa dicoba lagi. */
    public static function failSync(int $id): void
    {
        Database::query(
            "UPDATE events SET sync_requested = 0,
                status = IF(status = 'syncing', 'draft', status)
             WHERE id = ?",
            [$id]
        );
    }

    /** @return list<int> ID event yang sedang indexing */
    public static function indexingIds(): array
    {
        $ids = Database::query("SELECT id FROM events WHERE status = 'indexing'")->fetchAll(PDO::FETCH_COLUMN);
        return array_map('intval', $ids);
    }

    /** Bila tidak ada foto pending/processing tersisa, event pindah ke active (STEPS.md 2.6). */
    public static function activateIfDone(int $id): void
    {
        $remaining = (int) Database::query(
            "SELECT COUNT(*) FROM photos WHERE event_id = ? AND index_status IN ('pending','processing')",
            [$id]
        )->fetchColumn();
        if ($remaining === 0) {
            Database::query(
                "UPDATE events SET status = 'active' WHERE id = ? AND status = 'indexing'",
                [$id]
            );
        }
    }

    /** Foto gagal dikembalikan ke antrean: event aktif kembali ke indexing agar worker memprosesnya (STEPS.md 2.7). */
    public static function resumeIndexing(int $id): void
    {
        Database::query(
            "UPDATE events SET status = 'indexing' WHERE id = ? AND status IN ('active','indexing')",
            [$id]
        );
    }

    /** @param array<string,mixed> $data */
    public static function update(int $id, array $data): void
    {
        Database::query(
            'UPDATE events SET
                university_name = ?, name = ?, event_date = ?, drive_folder_id = ?,
                price_single = ?, price_all = ?, retention_until = ?
             WHERE id = ?',
            [
                $data['university_name'],
                $data['name'],
                $data['event_date'],
                $data['drive_folder_id'],
                $data['price_single'],
                $data['price_all'],
                $data['retention_until'],
                $id,
            ]
        );
    }
}
