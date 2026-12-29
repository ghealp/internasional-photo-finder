<?php
declare(strict_types=1);

/*
 * Worker cron (STEPS.md 2.3 & 2.6).
 * Jalankan tiap menit: php -d memory_limit=512M cron/worker.php
 * Pakai file lock agar dua worker tidak berjalan bersamaan (RULES.md 7).
 */

use App\Core\Env;
use App\Core\Logger;
use App\Models\Event;
use App\Services\DriveService;
use App\Services\PhotoSyncService;

require __DIR__ . '/../app/bootstrap.php';

$lock = fopen(__DIR__ . '/../storage/worker.lock', 'c');
if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
    exit(0);
}

$deadline = time() + 50;
$drive = null;
$syncService = new PhotoSyncService();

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
        if ($drive === null) {
            $saFile = Env::string('GOOGLE_SA_FILE', dirname(__DIR__) . '/credentials/google-service-account.json');
            $drive = new DriveService($saFile);
        }
        $added = $syncService->sync($eventId, $drive->listImages($folderId));
        Logger::info('Sinkron selesai', ['event_id' => $eventId, 'added' => $added]);
    } catch (\Throwable $e) {
        Logger::error('Sinkron gagal: ' . $e->getMessage(), ['event_id' => $eventId]);
        Event::failSync($eventId);
    }
}

// (2) Proses foto pending diisi pada STEPS.md 2.6.

flock($lock, LOCK_UN);
fclose($lock);
