<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Env;
use App\Core\Logger;
use App\Core\View;
use App\Models\DownloadToken;
use App\Models\Event;
use App\Models\Order;
use App\Models\Photo;
use App\Models\SearchSession;
use App\Services\PricingService;

/**
 * Checkout, pembuatan pesanan, Snap Midtrans, halaman bayar, dan status pesanan
 * (STEPS.md 4.3–4.5, 4.9 versi dasar).
 */
final class CheckoutController
{
    /** GET /checkout/{token} */
    public function show(string $token): void
    {
        $ctx = $this->context($token);
        if ($ctx === null) {
            return;
        }
        [$session, $event, $matchedIds, $photos, $sessionId] = $ctx;

        $pricing = new PricingService();
        $selectedIds = $this->selectedFromQuery($matchedIds);

        $this->renderForm($token, $event, $photos, $pricing->addons((int) $event['id']), [
            'mode' => 'single',
            'selected' => $selectedIds,
            'addons' => [],
            'buyer_name' => '',
            'buyer_email' => '',
            'buyer_phone' => '',
        ], [], 200);
    }

    /** POST /checkout/{token}: buat pesanan lalu minta Snap token Midtrans. */
    public function submit(string $token): void
    {
        $ctx = $this->context($token);
        if ($ctx === null) {
            return;
        }
        [$session, $event, $matchedIds, $photos, $sessionId] = $ctx;

        $selectedPosted = is_array($_POST['p'] ?? null) ? $_POST['p'] : [];
        $selected = array_values(array_intersect($matchedIds, array_map('intval', $selectedPosted)));
        $input = [
            'mode' => ($_POST['mode'] ?? 'single') === 'package_all' ? 'package_all' : 'single',
            'selected' => $selected,
            'addons' => $this->addonsPosted(),
            'buyer_name' => trim((string) ($_POST['buyer_name'] ?? '')),
            'buyer_email' => strtolower(trim((string) ($_POST['buyer_email'] ?? ''))),
            'buyer_phone' => trim((string) ($_POST['buyer_phone'] ?? '')),
        ];

        $pricing = new PricingService();
        $addons = $pricing->addons((int) $event['id']);
        $errors = $this->validateBuyer($input);

        $quote = null;
        if ($errors === []) {
            try {
                $quote = $pricing->quote($event, $matchedIds, $input['selected'], $input['mode'], $input['addons']);
                if ((int) $quote['grand_total'] < 1) {
                    $errors[] = 'Total pesanan Rp0. Hubungi kami lewat WhatsApp untuk menyelesaikan pesanan.';
                    $quote = null;
                }
            } catch (\InvalidArgumentException $e) {
                $errors[] = $e->getMessage();
            }
        }

        if ($errors !== [] || $quote === null) {
            $this->renderForm($token, $event, $photos, $addons, $input, $errors, 422);
            return;
        }

        try {
            $order = Order::create([
                'event_id' => (int) $event['id'],
                'search_session_id' => $sessionId,
                'buyer_name' => $input['buyer_name'],
                'buyer_email' => $input['buyer_email'],
                'buyer_phone' => $input['buyer_phone'],
                'subtotal' => $quote['subtotal'],
                'addon_total' => $quote['addon_total'],
                'shipping_cost' => $quote['shipping_cost'],
                'grand_total' => $quote['grand_total'],
                'needs_shipping' => false,
            ], $quote['items'], $quote['photo_ids']);
        } catch (\Throwable $e) {
            Logger::error('Pesanan gagal dibuat', ['event_id' => (int) $event['id'], 'message' => $e->getMessage()]);
            flash('error', 'Pesanan gagal dibuat. Silakan coba lagi.');
            redirect('/checkout/' . $token);
        }

        try {
            $snapToken = $this->createSnapToken($order['order_code'], $quote, $input);
            Order::setSnapToken($order['id'], $snapToken);
        } catch (\Throwable $e) {
            Logger::error('Snap token gagal dibuat', [
                'order_code' => $order['order_code'],
                'message' => $e->getMessage(),
            ]);
            Order::setStatus($order['id'], 'failed');
            flash('error', 'Pembayaran belum bisa disiapkan. Silakan coba lagi beberapa saat lagi.');
            redirect('/checkout/' . $token);
        }

        Logger::info('Pesanan dibuat', [
            'order_code' => $order['order_code'],
            'event_id' => (int) $event['id'],
            'grand_total' => $quote['grand_total'],
        ]);

        redirect('/pay/' . $order['order_code']);
    }

    /** GET /pay/{order_code}: muat halaman Snap. */
    public function pay(string $orderCode): void
    {
        $order = $this->findOrder($orderCode);
        if ($order === null) {
            $this->renderError(404, 'Pesanan tidak ditemukan', 'Pesanan dengan kode ini tidak ada.');
            return;
        }

        $statusUrl = url('/order/' . rawurlencode($orderCode) . '?t=' . rawurlencode((string) $order['public_token']));
        if ((string) ($order['snap_token'] ?? '') === '' || (string) $order['status'] !== 'pending_payment') {
            redirect('/order/' . rawurlencode($orderCode) . '?t=' . rawurlencode((string) $order['public_token']));
        }

        $clientKey = Env::string('MIDTRANS_CLIENT_KEY');
        if ($clientKey === '') {
            $this->renderError(500, 'Pembayaran belum siap', 'Kunci Midtrans belum diatur. Hubungi kami lewat WhatsApp.');
            return;
        }
        $isProduction = Env::string('MIDTRANS_ENV', 'sandbox') === 'production';

        View::render('public/pay/show', [
            'title' => 'Pembayaran',
            'active' => 'event',
            'orderCode' => $orderCode,
            'grandTotal' => (int) $order['grand_total'],
            'snapToken' => (string) $order['snap_token'],
            'clientKey' => $clientKey,
            'snapJsUrl' => $isProduction
                ? 'https://app.midtrans.com/snap/snap.js'
                : 'https://app.sandbox.midtrans.com/snap/snap.js',
            'finishUrl' => $statusUrl,
        ], 'layout');
    }

    /** GET /order/{order_code}?t=...: status pesanan dari database + link download (STEPS.md 4.9). */
    public function status(string $orderCode): void
    {
        $order = $this->findOrder($orderCode);
        $token = (string) ($_GET['t'] ?? '');
        if ($order === null || $token === '' || !hash_equals((string) $order['public_token'], $token)) {
            $this->renderError(404, 'Pesanan tidak ditemukan', 'Tautan status pesanan tidak valid.');
            return;
        }

        $statusLabels = [
            'pending_payment' => 'Menunggu Pembayaran',
            'paid' => 'Sudah Dibayar',
            'expired' => 'Kedaluwarsa',
            'cancelled' => 'Dibatalkan',
            'failed' => 'Gagal',
            'refunded' => 'Dikembalikan',
        ];
        $fulfillmentLabels = [
            'new' => 'Baru',
            'processing' => 'Diproses',
            'shipped' => 'Dikirim',
            'done' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];
        $orderId = (int) $order['id'];
        $isPaid = (string) $order['status'] === 'paid';

        View::render('public/order/show', [
            'title' => 'Status Pesanan',
            'active' => 'event',
            'order' => $order,
            'items' => Order::items($orderId),
            'downloads' => $isPaid ? DownloadToken::forOrder($orderId) : [],
            'event' => Event::find((int) $order['event_id']),
            'statusLabel' => $statusLabels[(string) $order['status']] ?? 'Tidak diketahui',
            'fulfillmentLabel' => $fulfillmentLabels[(string) $order['fulfillment_status']] ?? 'Baru',
            'statusUrl' => url('/order/' . rawurlencode($orderCode) . '?t=' . rawurlencode((string) $order['public_token'])),
        ], 'layout');
    }

    /**
     * Muat sesi pencarian, event, dan foto hasil yang masih valid.
     * Menampilkan halaman error/kedaluwarsa sendiri bila gagal.
     *
     * @return array{0:array<string,mixed>,1:array<string,mixed>,2:list<int>,3:list<array{id:int,thumb_url:string}>,4:int}|null
     */
    private function context(string $token): ?array
    {
        if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            $this->renderError(404, 'Hasil tidak ditemukan', 'Tautan hasil pencarian tidak valid.');
            return null;
        }
        $session = SearchSession::findByToken($token);
        if ($session === null) {
            $this->renderError(404, 'Hasil tidak ditemukan', 'Tautan hasil pencarian tidak ditemukan.');
            return null;
        }
        $event = Event::find((int) $session['event_id']);
        if ($event === null) {
            $this->renderError(404, 'Event tidak ditemukan', 'Event untuk sesi pencarian ini tidak ditemukan.');
            return null;
        }
        if ($session['is_expired']) {
            View::render('public/search/expired', [
                'title' => 'Sesi Berakhir',
                'active' => 'event',
                'event' => $event,
            ], 'layout');
            return null;
        }

        $decoded = json_decode((string) $session['matched_json'], true);
        $matches = is_array($decoded) ? $decoded : [];
        $ids = [];
        foreach ($matches as $m) {
            if (is_array($m) && isset($m['photo_id'])) {
                $ids[] = (int) $m['photo_id'];
            }
        }
        $photoRows = Photo::doneByIds((int) $event['id'], $ids);
        $matchedIds = [];
        $photos = [];
        foreach ($ids as $id) {
            if (isset($photoRows[$id])) {
                $matchedIds[] = $id;
                $photos[] = [
                    'id' => $id,
                    'thumb_url' => url('/thumbs/' . $photoRows[$id]['thumb_path']),
                ];
            }
        }
        if ($matchedIds === []) {
            $this->renderError(404, 'Foto tidak ditemukan', 'Hasil pencarian ini tidak memiliki foto yang bisa dibeli.');
            return null;
        }

        return [$session, $event, $matchedIds, $photos, (int) $session['id']];
    }

    /**
     * @param list<int> $matchedIds
     * @return list<int>
     */
    private function selectedFromQuery(array $matchedIds): array
    {
        $raw = (string) ($_GET['p'] ?? '');
        if (trim($raw) === '') {
            return $matchedIds;
        }
        $ids = array_map('intval', explode(',', $raw));
        $selected = array_values(array_intersect($matchedIds, $ids));
        return $selected === [] ? $matchedIds : $selected;
    }

    /** @return array<int,int> product_id => qty yang dikirim form (hanya > 0) */
    private function addonsPosted(): array
    {
        $out = [];
        $posted = $_POST['addon'] ?? null;
        if (!is_array($posted)) {
            return $out;
        }
        foreach ($posted as $productId => $qty) {
            $q = (int) $qty;
            if ($q > 0) {
                $out[(int) $productId] = $q;
            }
        }
        return $out;
    }

    /**
     * @param array<string,mixed> $input
     * @return list<string>
     */
    private function validateBuyer(array $input): array
    {
        $errors = [];
        $name = (string) $input['buyer_name'];
        $email = (string) $input['buyer_email'];
        $phone = (string) $input['buyer_phone'];

        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $errors[] = 'Nama pembeli wajib diisi, 2 sampai 120 karakter.';
        }
        if (strlen($email) > 150 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Alamat email tidak valid.';
        }
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (strlen($phone) > 30 || preg_match('/^[0-9+\-\s()]+$/', $phone) !== 1 || strlen($digits) < 8) {
            $errors[] = 'Nomor telepon/WhatsApp tidak valid.';
        }
        return $errors;
    }

    /**
     * Minta Snap token Midtrans (sandbox/production sesuai .env).
     *
     * @param array<string,mixed> $quote
     * @param array<string,mixed> $buyer
     */
    private function createSnapToken(string $orderCode, array $quote, array $buyer): string
    {
        $serverKey = Env::string('MIDTRANS_SERVER_KEY');
        if ($serverKey === '') {
            throw new \RuntimeException('MIDTRANS_SERVER_KEY belum diisi.');
        }

        \Midtrans\Config::$serverKey = $serverKey;
        \Midtrans\Config::$isProduction = Env::string('MIDTRANS_ENV', 'sandbox') === 'production';
        \Midtrans\Config::$isSanitized = true;
        \Midtrans\Config::$is3ds = true;

        $itemDetails = [];
        $n = 0;
        foreach ($quote['items'] as $item) {
            $n++;
            $itemDetails[] = [
                'id' => $item['product_id'] !== null ? 'addon-' . (int) $item['product_id'] : (string) $item['item_type'] . '-' . $n,
                'price' => (int) $item['unit_price'],
                'quantity' => (int) $item['qty'],
                'name' => mb_substr((string) $item['name'], 0, 50),
            ];
        }

        $params = [
            'transaction_details' => [
                'order_id' => $orderCode,
                'gross_amount' => (int) $quote['grand_total'],
            ],
            'item_details' => $itemDetails,
            'customer_details' => [
                'first_name' => mb_substr((string) $buyer['buyer_name'], 0, 50),
                'email' => (string) $buyer['buyer_email'],
                'phone' => (string) $buyer['buyer_phone'],
            ],
        ];

        return (string) \Midtrans\Snap::getSnapToken($params);
    }

    private function findOrder(string $orderCode): ?array
    {
        if (preg_match('/^GPF-\d{6}-[A-Z0-9]{8}$/', $orderCode) !== 1) {
            return null;
        }
        return Order::findByCode($orderCode);
    }

    /**
     * @param array<string,mixed> $event
     * @param list<array{id:int,thumb_url:string}> $photos
     * @param list<array{id:int,sku:string,name:string,description:string,price:int,weight_gram:int}> $addons
     * @param array{mode:string,selected:list<int>,addons:array<int,int>,buyer_name:string,buyer_email:string,buyer_phone:string} $input
     * @param list<string> $errors
     */
    private function renderForm(
        string $token,
        array $event,
        array $photos,
        array $addons,
        array $input,
        array $errors,
        int $status
    ): void {
        http_response_code($status);
        View::render('public/checkout/show', [
            'title' => 'Checkout',
            'active' => 'event',
            'event' => $event,
            'token' => $token,
            'photos' => $photos,
            'addons' => $addons,
            'priceSingle' => (int) $event['price_single'],
            'priceAll' => $event['price_all'] === null ? null : (int) $event['price_all'],
            'input' => $input,
            'errors' => $errors,
        ], 'layout');
    }

    private function renderError(int $status, string $title, string $message): void
    {
        http_response_code($status);
        View::render('public/error', [
            'title' => $title,
            'status' => $status,
            'message' => $message,
        ], 'layout');
    }
}
