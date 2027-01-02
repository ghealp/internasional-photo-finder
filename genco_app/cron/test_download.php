<?php
declare(strict_types=1);

/*
 * Uji token download dan template email (STEPS.md 4.7–4.9).
 * Hanya CLI. Jalankan dari folder genco_app:
 *   php cron/test_download.php unit [event_id]
 *   php cron/test_download.php setup [event_id]   -> cetak ORDER_CODE, PUBLIC_TOKEN, TOKEN
 *   php cron/test_download.php cleanup ORDER_CODE -> hapus data uji
 * Data uji selalu dihapus setelah selesai (kecuali aksi setup).
 */

use App\Core\Database;
use App\Core\View;
use App\Models\DownloadToken;
use App\Models\Order;
use App\Services\MailService;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../app/bootstrap.php';

/** @return array{id:int,event_id:int} */
function pickPhoto(?int $eventId): array
{
    $sql = "SELECT id, event_id FROM photos
            WHERE index_status = 'done' AND thumb_path IS NOT NULL AND thumb_path <> ''";
    $params = [];
    if ($eventId !== null && $eventId > 0) {
        $sql .= ' AND event_id = ?';
        $params[] = $eventId;
    }
    $row = Database::query($sql . ' ORDER BY id LIMIT 1', $params)->fetch();
    if ($row === false) {
        fwrite(STDERR, "Tidak ada foto done untuk diuji.\n");
        exit(1);
    }
    return ['id' => (int) $row['id'], 'event_id' => (int) $row['event_id']];
}

/** @param array{id:int,event_id:int} $photo */
function makeTestOrder(array $photo): array
{
    return Order::create([
        'event_id' => $photo['event_id'],
        'search_session_id' => null,
        'buyer_name' => 'Uji Download',
        'buyer_email' => 'uji-download@example.com',
        'buyer_phone' => '081234567890',
        'subtotal' => 10000,
        'addon_total' => 0,
        'shipping_cost' => 0,
        'grand_total' => 10000,
        'needs_shipping' => false,
    ], [[
        'item_type' => 'photo',
        'product_id' => null,
        'name' => 'Foto uji',
        'unit_price' => 10000,
        'qty' => 1,
        'line_total' => 10000,
    ]], [$photo['id']]);
}

function deleteOrder(string $orderCode): void
{
    $row = Database::query('SELECT id FROM orders WHERE order_code = ? LIMIT 1', [$orderCode])->fetch();
    if ($row === false) {
        return;
    }
    $orderId = (int) $row['id'];
    Database::query('DELETE FROM download_tokens WHERE order_id = ?', [$orderId]);
    Database::query('DELETE FROM order_photos WHERE order_id = ?', [$orderId]);
    Database::query('DELETE FROM order_items WHERE order_id = ?', [$orderId]);
    Database::query('DELETE FROM orders WHERE id = ?', [$orderId]);
}

$action = (string) ($argv[1] ?? 'unit');

if ($action === 'cleanup') {
    $code = (string) ($argv[2] ?? '');
    if (preg_match('/^GPF-\d{6}-[A-Z0-9]{8}$/', $code) !== 1) {
        fwrite(STDERR, "Format ORDER_CODE tidak valid.\n");
        exit(1);
    }
    deleteOrder($code);
    echo "CLEANED {$code}\n";
    exit(0);
}

$photo = pickPhoto(isset($argv[2]) ? (int) $argv[2] : null);

if ($action === 'setup') {
    $order = makeTestOrder($photo);
    Order::setStatus($order['id'], 'paid');
    if (($argv[3] ?? '') === 'ship') {
        Database::query(
            "UPDATE orders SET needs_shipping = 1, ship_recipient = 'Uji Penerima', ship_phone = '081234567890',
                ship_address = 'Jl. Uji No. 1', ship_postal = '12510',
                ship_area_label = 'Pancoran, Jakarta Selatan, DKI Jakarta',
                courier_code = 'jne', courier_service = 'REG', shipping_cost = 15000,
                grand_total = 25000, fulfillment_status = 'processing', tracking_number = 'TESTRESI123'
             WHERE id = ?",
            [$order['id']]
        );
    }
    DownloadToken::ensureForOrder($order['id'], [$photo['id']]);
    $tokens = DownloadToken::forOrder($order['id']);
    if ($tokens === []) {
        fwrite(STDERR, "Token gagal dibuat.\n");
        exit(1);
    }
    echo 'ORDER_CODE=' . $order['order_code'] . "\n";
    echo 'PUBLIC_TOKEN=' . $order['public_token'] . "\n";
    echo 'TOKEN=' . (string) $tokens[0]['token'] . "\n";
    echo 'PHOTO_ID=' . $photo['id'] . "\n";
    exit(0);
}

// Aksi unit: uji logika token lalu bersihkan.
$fail = 0;
$check = static function (string $label, bool $ok) use (&$fail): void {
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n";
    if (!$ok) {
        $fail++;
    }
};

$order = makeTestOrder($photo);
$orderId = (int) $order['id'];
try {
    $check('token belum dibuat saat belum dipanggil', DownloadToken::forOrder($orderId) === []);

    $created = DownloadToken::ensureForOrder($orderId, [$photo['id'], $photo['id']]);
    $check('ensureForOrder membuat 1 token unik', $created === 1);
    $check('ensureForOrder idempotent (panggilan kedua = 0)', DownloadToken::ensureForOrder($orderId, [$photo['id']]) === 0);

    $tokens = DownloadToken::forOrder($orderId);
    $check('forOrder mengembalikan 1 token', count($tokens) === 1);
    $token = (string) ($tokens[0]['token'] ?? '');
    $check('token 64 hex', preg_match('/^[a-f0-9]{64}$/', $token) === 1);

    // Belum paid: klaim harus ditolak.
    Order::setStatus($orderId, 'pending_payment');
    $check('claim ditolak saat belum paid', DownloadToken::claim($token) === null);
    Order::setStatus($orderId, 'paid');

    $claimed = DownloadToken::claim($token);
    $check('claim berhasil saat paid', $claimed !== null && (int) $claimed['photo_id'] === $photo['id'] && (string) $claimed['drive_file_id'] !== '');

    // Kuota habis.
    $max = max(1, (int) \App\Core\Env::int('DOWNLOAD_MAX_PER_ITEM', 5));
    Database::query('UPDATE download_tokens SET download_count = max_downloads WHERE token = ?', [$token]);
    $check('claim ditolak saat kuota habis', DownloadToken::claim($token) === null);

    // Kedaluwarsa.
    Database::query('UPDATE download_tokens SET download_count = 0, expires_at = NOW() - INTERVAL 1 DAY WHERE token = ?', [$token]);
    $check('claim ditolak saat kedaluwarsa', DownloadToken::claim($token) === null);
    $rows = DownloadToken::forOrder($orderId);
    $check('forOrder menandai usable=0 saat kedaluwarsa', (int) ($rows[0]['usable'] ?? 1) === 0);

    // Token salah.
    $check('claim ditolak untuk token salah', DownloadToken::claim(str_repeat('b', 64)) === null);

    // Template email bisa dirender.
    $orderRow = Order::findByCode($order['order_code']);
    $items = Order::items($orderId);
    $htmlBuyer = View::capture('email/order_paid', [
        'order' => $orderRow ?? [],
        'items' => $items,
        'statusUrl' => 'https://staging.internasional.co.id/order/' . $order['order_code'] . '?t=' . $order['public_token'],
    ]);
    $check('template email pembeli dirender', str_contains($htmlBuyer, $order['order_code']) && str_contains($htmlBuyer, 'Buka Status Pesanan'));
    $htmlAdmin = View::capture('email/admin_new_order', ['order' => $orderRow ?? [], 'items' => $items]);
    $check('template email admin dirender', str_contains($htmlAdmin, $order['order_code']) && str_contains($htmlAdmin, 'Uji Download'));

    // MailService gagal kirim dengan alamat tidak valid: log, tidak melempar error dan tidak mengirim email.
    $mail = new MailService();
    $badOrder = array_merge($orderRow ?? [], ['buyer_email' => 'bukan-email']);
    $check('MailService mengembalikan false saat alamat tidak valid', $mail->sendOrderPaid($badOrder, $items, 'https://example.test') === false);
    echo 'INFO Download max per item: ' . $max . "\n";
} finally {
    deleteOrder($order['order_code']);
}

echo ($fail === 0 ? "SEMUA LULUS\n" : "GAGAL: {$fail}\n");
exit($fail === 0 ? 0 : 1);
