<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Event;
use App\Models\Photo;

/** Sinkron daftar file Drive ke tabel photos (STEPS.md 2.3). */
final class PhotoSyncService
{
    /**
     * Tambahkan foto baru ke tabel photos, lalu catat waktu sinkron.
     * Generator bisa melempar error di tengah jalan; transaksi di Photo::insertIgnore membatalkan semua sisanya.
     *
     * @param iterable<array{id:string, name:string}> $images hasil DriveService::listImages()
     * @return int jumlah foto baru
     */
    public function sync(int $eventId, iterable $images): int
    {
        $inserted = Photo::insertIgnore($eventId, $images);
        Event::markSynced($eventId);
        return $inserted;
    }
}
