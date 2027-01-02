<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Akses database untuk tabel orders, order_items, dan order_photos (STEPS.md 4.4). */
final class Order
{
    /** Kode pesanan: GPF-ymd-8 karakter acak huruf besar/angka. */
    public static function generateCode(): string
    {
        for ($i = 0; $i < 5; $i++) {
            $code = 'GPF-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
            if (self::findByCode($code) === null) {
                return $code;
            }
        }
        throw new \RuntimeException('Kode pesanan tidak bisa dibuat.');
    }

    /**
     * Buat pesanan beserta item dan foto dalam satu transaksi.
     *
     * @param array{event_id:int,search_session_id:?int,buyer_name:string,buyer_email:string,buyer_phone:string,subtotal:int,addon_total:int,shipping_cost:int,grand_total:int,needs_shipping?:bool} $data
     * @param list<array{item_type:string,product_id:?int,name:string,unit_price:int,qty:int,line_total:int}> $items
     * @param list<int> $photoIds
     * @return array{id:int, order_code:string, public_token:string}
     */
    public static function create(array $data, array $items, array $photoIds): array
    {
        return Database::transaction(static function () use ($data, $items, $photoIds): array {
            $pdo = Database::pdo();
            $orderCode = self::generateCode();
            $publicToken = bin2hex(random_bytes(16));

            $pdo->prepare(
                'INSERT INTO orders
                    (order_code, public_token, event_id, search_session_id,
                     buyer_name, buyer_email, buyer_phone, status,
                     subtotal, addon_total, shipping_cost, grand_total, needs_shipping)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $orderCode,
                $publicToken,
                (int) $data['event_id'],
                $data['search_session_id'],
                $data['buyer_name'],
                $data['buyer_email'],
                $data['buyer_phone'],
                'pending_payment',
                (int) $data['subtotal'],
                (int) $data['addon_total'],
                (int) $data['shipping_cost'],
                (int) $data['grand_total'],
                !empty($data['needs_shipping']) ? 1 : 0,
            ]);
            $orderId = (int) $pdo->lastInsertId();

            $itemStmt = $pdo->prepare(
                'INSERT INTO order_items (order_id, item_type, product_id, name, unit_price, qty, line_total)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($items as $item) {
                $itemStmt->execute([
                    $orderId,
                    (string) $item['item_type'],
                    $item['product_id'] === null ? null : (int) $item['product_id'],
                    mb_substr((string) $item['name'], 0, 200),
                    (int) $item['unit_price'],
                    (int) $item['qty'],
                    (int) $item['line_total'],
                ]);
            }

            $photoStmt = $pdo->prepare('INSERT INTO order_photos (order_id, photo_id) VALUES (?, ?)');
            foreach ($photoIds as $photoId) {
                $photoStmt->execute([$orderId, (int) $photoId]);
            }

            return ['id' => $orderId, 'order_code' => $orderCode, 'public_token' => $publicToken];
        });
    }

    /** @return array<string,mixed>|null */
    public static function findByCode(string $orderCode): ?array
    {
        $row = Database::query(
            'SELECT id, order_code, public_token, event_id, search_session_id,
                    buyer_name, buyer_email, buyer_phone, status,
                    subtotal, addon_total, shipping_cost, grand_total, needs_shipping,
                    ship_recipient, ship_phone, ship_address, ship_postal, ship_district_id, ship_area_label,
                    courier_code, courier_service, fulfillment_status, tracking_number,
                    snap_token, paid_at, created_at
             FROM orders WHERE order_code = ? LIMIT 1',
            [$orderCode]
        )->fetch();

        return $row === false ? null : $row;
    }

    public static function setSnapToken(int $orderId, string $snapToken): void
    {
        Database::query('UPDATE orders SET snap_token = ? WHERE id = ?', [$snapToken, $orderId]);
    }

    public static function setStatus(int $orderId, string $status): void
    {
        Database::query('UPDATE orders SET status = ? WHERE id = ?', [$status, $orderId]);
    }

    /** @return list<array<string,mixed>> item pesanan urut id */
    public static function items(int $orderId): array
    {
        return Database::query(
            'SELECT id, item_type, product_id, name, unit_price, qty, line_total
             FROM order_items WHERE order_id = ? ORDER BY id',
            [$orderId]
        )->fetchAll();
    }
}
