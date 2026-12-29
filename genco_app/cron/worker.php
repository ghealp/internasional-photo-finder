<?php
declare(strict_types=1);

/*
 * Worker cron (STEPS.md 2.3 & 2.6).
 * Jalankan tiap menit: php -d memory_limit=512M cron/worker.php
 * Urutan: (1) sinkron Drive event, (2) indexing foto pending, (3) selesai.
 * Pakai file lock agar dua worker tidak berjalan bersamaan (RULES.md 7).
 */

use App\Core\Env;
use App\Core\Logger;
use App\Models\Event;
use App\Models\Face;
use App\Models\Photo;
use App\Services\DriveService;
use App\Services\FaceService;
use App\Services\ImageService;
use App\Services\PhotoSyncService;

require __DIR__ . '/../app/bootstrap.php';

$lock = fopen(__DIR__ . '/../storage/worker.lock', 'c');
if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
    exit(0);
}

$deadline = time() + 50;
$drive = null;
$syncService = new PhotoSyncService();

/** Buat DriveService sekali saat dibutuhkan (kredensial bisa belum ada). */
$getDrive = static function () use (&$drive): DriveService {
    if ($drive === null) {
        $saFile = Env::string('GOOGLE_SA_FILE', dirname(__DIR__) . '/credentials/google-service-account.json');
        $drive = new DriveService($saFile);
    }
    return $drive;
};

// (1) Proses event dengan sync_requested = 1.
foreach (Event::pendingSync() as $event) {
    if (time() >= $deadline) {
        break;
    }
    $eventId = (int) $event['id'];
    $folderId = (string) ($event['drive_folder_id'] ?? '');
    if ($folderId === '' || preg_match('/^[A-Za-z0-9_-]+$/', $folderId) !== 1) {
        Logger::error('Sinkron gagal: ID folder Drive tidak valid', ['event_id' => $eventId]);
        Event::failSync($eventId);
        continue;
    }

    try {
        $added = $syncService->sync($eventId, $getDrive()->listImages($folderId));
        Logger::info('Sinkron selesai', ['event_id' => $eventId, 'added' => $added]);
    } catch (\Throwable $e) {
        Logger::error('Sinkron gagal: ' . $e->getMessage(), ['event_id' => $eventId]);
        Event::failSync($eventId);
    }
}

// (2) Indexing foto pending satu per satu sampai waktu habis (STEPS.md 2.6).
Photo::resetStuck();

$faceService = null;
$collectionsReady = [];
$imageService = new ImageService();

while (time() < $deadline) {
    $photo = Photo::claimNextPending();
    if ($photo === null) {
        break;
    }
    $photoId = (int) $photo['id'];
    $eventId = (int) $photo['event_id'];
    $bytes = '';

    try {
        if ($faceService === null) {
            $faceService = new FaceService();
        }
        $bytes = $getDrive()->download($photo['drive_file_id']);
        if ($bytes === '') {
            throw new \RuntimeException('File Drive kosong atau tidak bisa diunduh.');
        }
        $size = @getimagesizefromstring($bytes);
        $width = $size === false ? null : (int) $size[0];
        $height = $size === false ? null : (int) $size[1];

        $indexJpeg = $imageService->resizeForIndex($bytes);
        $collectionId = $faceService->collectionId($eventId);
        if (!isset($collectionsReady[$collectionId])) {
            $faceService->ensureCollection($collectionId);
            $collectionsReady[$collectionId] = true;
        }
        $faces = $faceService->indexPhoto($collectionId, $photoId, $indexJpeg);
        unset($indexJpeg);
        Face::saveForPhoto($photoId, $eventId, $faces);

        // Thumbnail ber-watermark: public_html/thumbs/{event_id}/{hmac}.jpg
        $thumbRel = $imageService->thumbRelativePath($eventId, $photoId);
        $imageService->makeWatermarkedPreview($bytes, $imageService->thumbFullPath($thumbRel));
        unset($bytes);

        Photo::markDone($photoId, $width, $height, $thumbRel);
        Logger::info('Foto selesai diindeks', [
            'photo_id' => $photoId,
            'event_id' => $eventId,
            'faces' => count($faces),
        ]);
    } catch (\Throwable $e) {
        unset($bytes);
        Photo::markError($photoId, $e->getMessage());
        Logger::error('Indexing foto gagal: ' . $e->getMessage(), [
            'photo_id' => $photoId,
            'event_id' => $eventId,
        ]);
    }

    Event::activateIfDone($eventId);
}

// (3) Event indexing yang semua fotonya sudah selesai dipindah ke active.
foreach (Event::indexingIds() as $eventId) {
    Event::activateIfDone($eventId);
}

flock($lock, LOCK_UN);
fclose($lock);
