<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Akses database untuk katalog add-on (products dan event_products, STEPS.md 4.1). */
final class Product
{
    /** @return list<array<string,mixed>> semua produk, urut sort_order lalu id */
    public static function all(): array
    {
        return Database::query(
            'SELECT id, sku, name, description, price, weight_gram, length_cm, width_cm, height_cm, is_active, sort_order
             FROM products ORDER BY sort_order, id'
        )->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public static function find(int $id): ?array
    {
        $row = Database::query(
            'SELECT id, sku, name, description, price, weight_gram, length_cm, width_cm, height_cm, is_active, sort_order
             FROM products WHERE id = ? LIMIT 1',
            [$id]
        )->fetch();

        return $row === false ? null : $row;
    }

    /** Apakah SKU sudah dipakai produk lain. */
    public static function skuExists(string $sku, ?int $exceptId = null): bool
    {
        $sql = 'SELECT id FROM products WHERE sku = ?';
        $params = [$sku];
        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }
        return Database::query($sql . ' LIMIT 1', $params)->fetch() !== false;
    }

    /** @param array<string,mixed> $data */
    public static function create(array $data): int
    {
        Database::query(
            'INSERT INTO products
                (sku, name, description, price, weight_gram, length_cm, width_cm, height_cm, is_active, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $data['sku'],
                $data['name'],
                $data['description'],
                $data['price'],
                $data['weight_gram'],
                $data['length_cm'],
                $data['width_cm'],
                $data['height_cm'],
                $data['is_active'],
                $data['sort_order'],
            ]
        );
        return (int) Database::pdo()->lastInsertId();
    }

    /** @param array<string,mixed> $data */
    public static function update(int $id, array $data): void
    {
        Database::query(
            'UPDATE products SET
                sku = ?, name = ?, description = ?, price = ?, weight_gram = ?,
                length_cm = ?, width_cm = ?, height_cm = ?, is_active = ?, sort_order = ?
             WHERE id = ?',
            [
                $data['sku'],
                $data['name'],
                $data['description'],
                $data['price'],
                $data['weight_gram'],
                $data['length_cm'],
                $data['width_cm'],
                $data['height_cm'],
                $data['is_active'],
                $data['sort_order'],
                $id,
            ]
        );
    }

    /**
     * Add-on yang tersedia untuk satu event: produk aktif dan tidak dimatikan untuk event itu.
     * Harga memakai price_override bila diisi, selain itu harga katalog.
     *
     * @return list<array{id:int,sku:string,name:string,description:string,price:int,weight_gram:int}>
     */
    public static function addonsForEvent(int $eventId): array
    {
        $rows = Database::query(
            'SELECT p.id, p.sku, p.name, p.description,
                    COALESCE(ep.price_override, p.price) AS price,
                    p.weight_gram,
                    COALESCE(ep.is_active, 1) AS event_active
             FROM products p
             LEFT JOIN event_products ep ON ep.product_id = p.id AND ep.event_id = ?
             WHERE p.is_active = 1
             ORDER BY p.sort_order, p.id',
            [$eventId]
        )->fetchAll();

        $out = [];
        foreach ($rows as $row) {
            if ((int) $row['event_active'] !== 1) {
                continue;
            }
            $out[] = [
                'id' => (int) $row['id'],
                'sku' => (string) $row['sku'],
                'name' => (string) $row['name'],
                'description' => (string) ($row['description'] ?? ''),
                'price' => (int) $row['price'],
                'weight_gram' => (int) $row['weight_gram'],
            ];
        }
        return $out;
    }

    /**
     * Semua produk dengan status ketersediaan per event untuk halaman admin.
     *
     * @return list<array<string,mixed>>
     */
    public static function forEventAdmin(int $eventId): array
    {
        return Database::query(
            'SELECT p.id, p.sku, p.name, p.price, p.is_active,
                    ep.price_override,
                    COALESCE(ep.is_active, 1) AS event_active
             FROM products p
             LEFT JOIN event_products ep ON ep.product_id = p.id AND ep.event_id = ?
             ORDER BY p.sort_order, p.id',
            [$eventId]
        )->fetchAll();
    }

    /**
     * Simpan pengaturan add-on per event.
     *
     * @param array<int,array{active:bool, price_override:?int}> $settings product_id => pengaturan
     */
    public static function saveEventSettings(int $eventId, array $settings): void
    {
        Database::transaction(static function () use ($eventId, $settings): void {
            $stmt = Database::pdo()->prepare(
                'INSERT INTO event_products (event_id, product_id, price_override, is_active)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    price_override = VALUES(price_override),
                    is_active = VALUES(is_active)'
            );
            foreach ($settings as $productId => $setting) {
                $stmt->execute([
                    $eventId,
                    (int) $productId,
                    $setting['price_override'],
                    $setting['active'] ? 1 : 0,
                ]);
            }
        });
    }
}
