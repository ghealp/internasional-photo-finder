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

    /**
     * Daftar pesanan untuk admin dengan filter (STEPS.md 5.5).
     * Filter: status, fulfillment, event_id, date_from, date_to, q.
     *
     * @param array<string,mixed> $filters
     * @return list<array<string,mixed>>
     */
    public static function adminList(array $filters, int $limit = 30, int $offset = 0): array
    {
        [$where, $params] = self::buildFilterSql($filters);
        $sql = 'SELECT o.id, o.order_code, o.event_id, o.buyer_name, o.buyer_email, o.buyer_phone,
                       o.status, o.fulfillment_status, o.grand_total, o.needs_shipping,
                       o.created_at, o.paid_at, o.tracking_number,
                       e.name AS event_name, e.university_name
                FROM orders o
                LEFT JOIN events e ON e.id = o.event_id'
            . ($where !== '' ? ' WHERE ' . $where : '')
            . ' ORDER BY o.id DESC';

        $stmt = Database::pdo()->prepare($sql . ' LIMIT ? OFFSET ?');
        $i = 1;
        foreach ($params as $p) {
            $stmt->bindValue($i++, $p);
        }
        $stmt->bindValue($i++, max(1, $limit), \PDO::PARAM_INT);
        $stmt->bindValue($i, max(0, $offset), \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** @param array<string,mixed> $filters */
    public static function adminCount(array $filters): int
    {
        [$where, $params] = self::buildFilterSql($filters);
        $sql = 'SELECT COUNT(*) FROM orders o' . ($where !== '' ? ' WHERE ' . $where : '');
        return (int) Database::query($sql, $params)->fetchColumn();
    }

    /** @return array<string,mixed>|null data lengkap satu pesanan untuk admin */
    public static function adminFind(int $id): ?array
    {
        $row = Database::query(
            'SELECT o.*, e.name AS event_name, e.university_name, e.slug AS event_slug
             FROM orders o
             LEFT JOIN events e ON e.id = o.event_id
             WHERE o.id = ? LIMIT 1',
            [$id]
        )->fetch();
        return $row === false ? null : $row;
    }

    /** @return list<array<string,mixed>> foto yang dibeli dalam satu pesanan */
    public static function orderPhotos(int $orderId): array
    {
        return Database::query(
            'SELECT op.photo_id, p.thumb_path, p.file_name
             FROM order_photos op
             LEFT JOIN photos p ON p.id = op.photo_id
             WHERE op.order_id = ?
             ORDER BY op.photo_id',
            [$orderId]
        )->fetchAll();
    }

    /** @return list<array<string,mixed>> riwayat notifikasi pembayaran */
    public static function payments(int $orderId): array
    {
        return Database::query(
            'SELECT id, midtrans_transaction_id, payment_type, transaction_status, fraud_status,
                    gross_amount, signature_valid, created_at
             FROM payments WHERE order_id = ? ORDER BY id DESC',
            [$orderId]
        )->fetchAll();
    }

    /** Simpan status proses, nomor resi, dan catatan admin. */
    public static function updateFulfillment(int $id, string $status, ?string $tracking, ?string $note): void
    {
        Database::query(
            'UPDATE orders SET fulfillment_status = ?, tracking_number = ?, admin_note = ? WHERE id = ?',
            [$status, $tracking, $note, $id]
        );
    }

    /**
     * @param array<string,mixed> $filters
     * @return array{0:string, 1:list<mixed>}
     */
    private static function buildFilterSql(array $filters): array
    {
        $where = [];
        $params = [];

        $status = (string) ($filters['status'] ?? '');
        if (in_array($status, ['pending_payment', 'paid', 'expired', 'cancelled', 'failed', 'refunded'], true)) {
            $where[] = 'o.status = ?';
            $params[] = $status;
        }
        $fulfillment = (string) ($filters['fulfillment'] ?? '');
        if (in_array($fulfillment, ['new', 'processing', 'shipped', 'done', 'cancelled'], true)) {
            $where[] = 'o.fulfillment_status = ?';
            $params[] = $fulfillment;
        }
        $eventId = (int) ($filters['event_id'] ?? 0);
        if ($eventId > 0) {
            $where[] = 'o.event_id = ?';
            $params[] = $eventId;
        }
        $dateFrom = self::validDate((string) ($filters['date_from'] ?? ''));
        if ($dateFrom !== null) {
            $where[] = 'o.created_at >= ?';
            $params[] = $dateFrom . ' 00:00:00';
        }
        $dateTo = self::validDate((string) ($filters['date_to'] ?? ''));
        if ($dateTo !== null) {
            $next = date('Y-m-d', strtotime($dateTo . ' +1 day'));
            $where[] = 'o.created_at < ?';
            $params[] = $next . ' 00:00:00';
        }
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_substr($q, 0, 100)) . '%';
            $where[] = '(o.order_code LIKE ? OR o.buyer_name LIKE ? OR o.buyer_email LIKE ?)';
            array_push($params, $like, $like, $like);
        }

        return [implode(' AND ', $where), $params];
    }

    private static function validDate(string $value): ?string
    {
        if ($value === '') {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            return null;
        }
        return $value;
    }
}
