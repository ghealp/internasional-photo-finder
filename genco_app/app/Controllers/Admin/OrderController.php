<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\View;
use App\Models\Event;
use App\Models\Order;

/** Daftar dan detail pesanan untuk Mitra (STEPS.md 5.5). */
final class OrderController
{
    private const FULFILLMENT_LABELS = [
        'new' => 'Baru',
        'processing' => 'Diproses',
        'shipped' => 'Dikirim',
        'done' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

    private const STATUS_LABELS = [
        'pending_payment' => 'Menunggu Pembayaran',
        'paid' => 'Sudah Dibayar',
        'expired' => 'Kedaluwarsa',
        'cancelled' => 'Dibatalkan',
        'failed' => 'Gagal',
        'refunded' => 'Dikembalikan',
    ];

    /** GET /admin/orders */
    public function index(): void
    {
        Auth::requireAdmin();
        $filters = $this->filtersFromQuery();
        $perPage = 30;
        $total = Order::adminCount($filters);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));

        View::render('admin/orders/index', [
            'title' => 'Pesanan',
            'active' => 'orders',
            'admin' => Auth::user(),
            'orders' => Order::adminList($filters, $perPage, ($page - 1) * $perPage),
            'filters' => $filters,
            'events' => Event::all(),
            'statusLabels' => self::STATUS_LABELS,
            'fulfillmentLabels' => self::FULFILLMENT_LABELS,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ], 'admin/layout');
    }

    /** GET /admin/orders/{id} */
    public function show(string $id): void
    {
        Auth::requireAdmin();
        $order = ctype_digit($id) ? Order::adminFind((int) $id) : null;
        if ($order === null) {
            flash('error', 'Pesanan tidak ditemukan.');
            redirect('/admin/orders');
        }

        $orderId = (int) $order['id'];
        View::render('admin/orders/show', [
            'title' => 'Pesanan ' . (string) $order['order_code'],
            'active' => 'orders',
            'admin' => Auth::user(),
            'order' => $order,
            'items' => Order::items($orderId),
            'photos' => Order::orderPhotos($orderId),
            'payments' => Order::payments($orderId),
            'statusLabels' => self::STATUS_LABELS,
            'fulfillmentLabels' => self::FULFILLMENT_LABELS,
        ], 'admin/layout');
    }

    /** POST /admin/orders/{id}: ubah status proses, resi, catatan admin. */
    public function update(string $id): void
    {
        Auth::requireAdmin();
        $order = ctype_digit($id) ? Order::adminFind((int) $id) : null;
        if ($order === null) {
            flash('error', 'Pesanan tidak ditemukan.');
            redirect('/admin/orders');
        }
        $orderId = (int) $order['id'];

        $fulfillment = (string) ($_POST['fulfillment_status'] ?? '');
        $tracking = trim((string) ($_POST['tracking_number'] ?? ''));
        $note = trim((string) ($_POST['admin_note'] ?? ''));
        $errors = [];

        if (!isset(self::FULFILLMENT_LABELS[$fulfillment])) {
            $errors[] = 'Status proses tidak valid.';
        }
        if (mb_strlen($tracking) > 80) {
            $errors[] = 'Nomor resi maksimal 80 karakter.';
        }
        if (mb_strlen($note) > 2000) {
            $errors[] = 'Catatan admin maksimal 2000 karakter.';
        }
        if ($errors !== []) {
            foreach ($errors as $error) {
                flash('error', $error);
            }
            redirect('/admin/orders/' . $orderId);
        }

        Order::updateFulfillment($orderId, $fulfillment, $tracking === '' ? null : $tracking, $note === '' ? null : $note);
        flash('success', 'Pesanan berhasil diperbarui.');
        redirect('/admin/orders/' . $orderId);
    }

    /** GET /admin/orders/export.csv: pesanan berstatus paid sesuai filter. */
    public function export(): void
    {
        Auth::requireAdmin();
        $filters = $this->filtersFromQuery();
        $filters['status'] = 'paid';
        $orders = Order::adminList($filters, 100000, 0);

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="pesanan-paid-' . date('Ymd') . '.csv"');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');

        $out = fopen('php://output', 'w');
        if ($out === false) {
            return;
        }
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, [
            'kode', 'tanggal_bayar', 'tanggal_pesan', 'nama', 'email', 'telepon', 'item',
            'subtotal', 'addon', 'ongkir', 'total',
            'penerima', 'telepon_penerima', 'alamat', 'wilayah', 'kode_pos',
            'kurir', 'layanan', 'status_proses', 'no_resi', 'catatan_admin',
        ], ',', '"', '');

        foreach ($orders as $order) {
            $orderId = (int) $order['id'];
            $itemParts = [];
            foreach (Order::items($orderId) as $item) {
                $qty = (int) $item['qty'];
                $itemParts[] = (string) $item['name'] . ($qty > 1 ? ' x' . $qty : '');
            }
            // Ambil kolom uang & pengiriman lengkap dari satu pesanan.
            $full = Order::adminFind($orderId) ?? [];
            $row = [
                (string) $order['order_code'],
                (string) ($order['paid_at'] ?? ''),
                (string) $order['created_at'],
                (string) $order['buyer_name'],
                (string) $order['buyer_email'],
                (string) $order['buyer_phone'],
                implode('; ', $itemParts),
                (string) (int) ($full['subtotal'] ?? 0),
                (string) (int) ($full['addon_total'] ?? 0),
                (string) (int) ($full['shipping_cost'] ?? 0),
                (string) (int) ($full['grand_total'] ?? 0),
                (string) ($full['ship_recipient'] ?? ''),
                (string) ($full['ship_phone'] ?? ''),
                (string) ($full['ship_address'] ?? ''),
                (string) ($full['ship_area_label'] ?? ''),
                (string) ($full['ship_postal'] ?? ''),
                (string) ($full['courier_code'] ?? ''),
                (string) ($full['courier_service'] ?? ''),
                self::FULFILLMENT_LABELS[(string) $full['fulfillment_status']] ?? '',
                (string) ($full['tracking_number'] ?? ''),
                (string) ($full['admin_note'] ?? ''),
            ];
            fputcsv($out, array_map([self::class, 'csvSafe'], $row), ',', '"', '');
        }
        fclose($out);
    }

    /** Cegah teks dibaca sebagai rumus di Excel/Sheets. */
    private static function csvSafe(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }
        return $value;
    }

    /** @return array{status:string,fulfillment:string,event_id:int,date_from:string,date_to:string,q:string} */
    private function filtersFromQuery(): array
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        if (mb_strlen($q) > 100) {
            $q = mb_substr($q, 0, 100);
        }
        return [
            'status' => (string) ($_GET['status'] ?? ''),
            'fulfillment' => (string) ($_GET['fulfillment'] ?? ''),
            'event_id' => max(0, (int) ($_GET['event_id'] ?? 0)),
            'date_from' => (string) ($_GET['date_from'] ?? ''),
            'date_to' => (string) ($_GET['date_to'] ?? ''),
            'q' => $q,
        ];
    }
}
