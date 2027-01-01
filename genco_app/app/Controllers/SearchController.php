<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Env;
use App\Core\Logger;
use App\Core\RateLimiter;
use App\Core\View;
use App\Models\Consent;
use App\Models\Event;
use App\Models\Photo;
use App\Models\SearchSession;
use App\Models\Setting;
use App\Services\FaceService;
use App\Services\ImageService;
use App\Services\NoFaceInSelfieException;

/**
 * Pencarian selfie dan galeri hasil (STEPS.md 3.2–3.5).
 * Selfie hanya diproses di memori dan tidak pernah disimpan atau ditulis ke log.
 */
final class SearchController
{
    private const MAX_SELFIE_BYTES = 5 * 1024 * 1024;
    private const RATE_WINDOW_SECONDS = 600;
    private const EVENT_DAILY_SECONDS = 86400;

    /** POST /e/{slug}/search */
    public function search(string $slug): void
    {
        $event = Event::findActiveBySlug($slug);
        if ($event === null) {
            flash('error', 'Event tidak ditemukan atau belum aktif.');
            redirect('/event');
        }
        $eventId = (int) $event['id'];
        $back = '/e/' . rawurlencode((string) $event['slug']);

        if (($_POST['consent'] ?? '') !== '1') {
            flash('error', 'Centang persetujuan pemrosesan selfie terlebih dahulu.');
            redirect($back);
        }

        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        $ipHash = hash('sha256', $ip . Env::string('APP_KEY'));

        $ipLimit = max(1, Env::int('SEARCH_RATE_LIMIT', 5));
        if (RateLimiter::tooMany('selfie_search', $ip, $ipLimit, self::RATE_WINDOW_SECONDS)) {
            $wait = (int) ceil(RateLimiter::retryAfter('selfie_search', $ip, self::RATE_WINDOW_SECONDS) / 60);
            flash('error', 'Terlalu banyak pencarian. Coba lagi dalam ' . max(1, $wait) . ' menit.');
            redirect($back);
        }

        $eventLimit = max(1, Env::int('SEARCH_EVENT_DAILY_LIMIT', 1000));
        if (RateLimiter::tooMany('search_event_day', (string) $eventId, $eventLimit, self::EVENT_DAILY_SECONDS)) {
            flash('error', 'Batas pencarian untuk event ini hari ini sudah tercapai. Coba lagi besok.');
            redirect($back);
        }

        $selfieBytes = $this->readSelfie();
        if ($selfieBytes === null) {
            redirect($back);
        }

        $image = new ImageService();
        try {
            $jpeg = $image->prepareSelfie($selfieBytes);
        } catch (\Throwable $e) {
            Logger::warning('Selfie tidak bisa diproses', ['event_id' => $eventId]);
            flash('error', 'Foto selfie tidak bisa dibaca. Coba foto lain (JPEG, PNG, atau WebP).');
            redirect($back);
        }
        // Selfie tidak disimpan: variabel asli dibuang setelah versi JPEG siap.
        unset($selfieBytes);

        RateLimiter::hit('selfie_search', $ip, self::RATE_WINDOW_SECONDS);
        RateLimiter::hit('search_event_day', (string) $eventId, self::EVENT_DAILY_SECONDS);

        $consentId = Consent::create(
            $eventId,
            Setting::get('consent_version', '1.0'),
            $ipHash
        );

        $face = new FaceService();
        try {
            $found = $face->searchBySelfie($face->collectionId($eventId), $jpeg);
        } catch (NoFaceInSelfieException $e) {
            flash('error', 'Wajah tidak terdeteksi pada selfie. Coba foto lain dengan pencahayaan cukup.');
            redirect($back);
        } catch (\Throwable $e) {
            Logger::error('Pencarian selfie gagal', ['event_id' => $eventId, 'message' => $e->getMessage()]);
            flash('error', 'Terjadi kendala saat mencari foto. Silakan coba lagi beberapa saat lagi.');
            redirect($back);
        }
        unset($jpeg);

        $photos = Photo::doneByIds($eventId, array_map('intval', array_keys($found)));
        $matches = [];
        foreach ($found as $photoId => $similarity) {
            if (isset($photos[$photoId])) {
                $matches[] = ['photo_id' => (int) $photoId, 'similarity' => round($similarity, 2)];
            }
        }

        $session = SearchSession::create(
            $eventId,
            $consentId,
            $matches,
            $ipHash,
            max(1, Env::int('SEARCH_SESSION_HOURS', 24))
        );

        Logger::info('Pencarian selfie selesai', [
            'event_id' => $eventId,
            'match_count' => count($matches),
            'session_id' => $session['id'],
        ]);

        redirect('/r/' . $session['token']);
    }

    /** GET /r/{token} */
    public function result(string $token): void
    {
        if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            $this->renderError(404, 'Hasil tidak ditemukan', 'Tautan hasil pencarian tidak valid.');
            return;
        }

        $session = SearchSession::findByToken($token);
        if ($session === null) {
            $this->renderError(404, 'Hasil tidak ditemukan', 'Tautan hasil pencarian tidak ditemukan.');
            return;
        }

        $event = Event::find((int) $session['event_id']);
        if ($session['is_expired'] || $event === null) {
            View::render('public/search/expired', [
                'title' => 'Sesi Berakhir',
                'active' => 'event',
                'event' => $event,
            ], 'layout');
            return;
        }

        $decoded = json_decode((string) $session['matched_json'], true);
        $matches = is_array($decoded) ? $decoded : [];
        $ids = [];
        foreach ($matches as $m) {
            if (is_array($m) && isset($m['photo_id'])) {
                $ids[] = (int) $m['photo_id'];
            }
        }

        $photos = Photo::doneByIds((int) $event['id'], $ids);
        $items = [];
        foreach ($matches as $m) {
            $pid = (int) ($m['photo_id'] ?? 0);
            if (!isset($photos[$pid])) {
                continue;
            }
            $items[] = [
                'photo_id' => $pid,
                'similarity' => (float) ($m['similarity'] ?? 0.0),
                'thumb_url' => url('/thumbs/' . $photos[$pid]['thumb_path']),
            ];
        }

        View::render('public/search/result', [
            'title' => 'Foto Ditemukan',
            'active' => 'event',
            'event' => $event,
            'token' => $token,
            'items' => $items,
            'expiresAt' => (string) $session['expires_at'],
            'priceSingle' => (int) $event['price_single'],
            'priceAll' => $event['price_all'] === null ? null : (int) $event['price_all'],
        ], 'layout');
    }

    /** Baca file selfie dari upload dan validasi ukuran serta tipe (finfo, atau getimagesize bila finfo tidak ada). Null bila tidak valid (flash sudah diisi). */
    private function readSelfie(): ?string
    {
        $file = $_FILES['selfie'] ?? null;
        if (!is_array($file) || !isset($file['error'], $file['tmp_name'], $file['size'])) {
            flash('error', 'Pilih file selfie terlebih dahulu.');
            return null;
        }
        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            flash('error', 'Upload selfie gagal. Coba lagi.');
            return null;
        }
        if ((int) $file['size'] <= 0 || (int) $file['size'] > self::MAX_SELFIE_BYTES) {
            flash('error', 'Ukuran selfie maksimal 5 MB.');
            return null;
        }
        $tmp = (string) $file['tmp_name'];
        if (!is_uploaded_file($tmp)) {
            flash('error', 'Upload selfie tidak valid.');
            return null;
        }

        if (class_exists(\finfo::class)) {
            $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        } else {
            $imageInfo = @getimagesize($tmp);
            $mime = is_array($imageInfo) ? (string) ($imageInfo['mime'] ?? '') : '';
        }
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            flash('error', 'Format selfie harus JPEG, PNG, atau WebP.');
            @unlink($tmp);
            return null;
        }

        $bytes = (string) file_get_contents($tmp);
        @unlink($tmp);
        if ($bytes === '') {
            flash('error', 'File selfie kosong.');
            return null;
        }
        return $bytes;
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
