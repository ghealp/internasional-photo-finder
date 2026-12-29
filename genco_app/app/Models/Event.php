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
                    price_single, price_all, retention_until, created_at
             FROM events WHERE id = ? LIMIT 1',
            [$id]
        )->fetch();

        return $row === false ? null : $row;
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
