<?php
declare(strict_types=1);

/*
 * Skrip uji FaceService ke Amazon Rekognition (STEPS.md 2.5).
 * Jalankan: php cron/test_face.php <event_id> <photo_id> <file_gambar>
 * Membuat/memastikan collection event lalu mengindeks satu foto.
 */

use App\Services\FaceService;
use App\Services\ImageService;

require __DIR__ . '/../app/bootstrap.php';

$args = $argv;
$eventId = (int) ($args[1] ?? 0);
$photoId = (int) ($args[2] ?? 0);
$path = (string) ($args[3] ?? '');
if ($eventId <= 0 || $photoId <= 0 || $path === '' || !is_file($path)) {
    fwrite(STDERR, "Pemakaian: php cron/test_face.php <event_id> <photo_id> <file_gambar>\n");
    exit(1);
}

$raw = (string) file_get_contents($path);
if ($raw === '') {
    fwrite(STDERR, "File gambar kosong atau tidak bisa dibaca.\n");
    exit(1);
}

$image = new ImageService();
$face = new FaceService();
$collectionId = $face->collectionId($eventId);

$jpeg = $image->resizeForIndex($raw);
echo "Collection: {$collectionId}\n";
echo "Gambar: " . strlen($raw) . " byte -> " . strlen($jpeg) . " byte JPEG\n";

$face->ensureCollection($collectionId);
echo "Collection siap.\n";

$faces = $face->indexPhoto($collectionId, $photoId, $jpeg);
echo "Wajah terindeks: " . count($faces) . "\n";
foreach ($faces as $i => $f) {
    $bbox = $f['bbox'];
    echo sprintf(
        "  #%d face_id=%s confidence=%.2f bbox=(%.1f%%, %.1f%%, %.1f%%, %.1f%%)\n",
        $i + 1,
        $f['face_id'],
        $f['confidence'],
        ((float) ($bbox['Left'] ?? 0)) * 100,
        ((float) ($bbox['Top'] ?? 0)) * 100,
        ((float) ($bbox['Width'] ?? 0)) * 100,
        ((float) ($bbox['Height'] ?? 0)) * 100
    );
}
echo "SELESAI\n";
