<?php
declare(strict_types=1);

/*
 * Skrip uji DriveService (STEPS.md 2.2).
 * Jalankan: php cron/test_drive.php <folder_id>
 * Menampilkan 10 nama file JPEG/PNG pertama dari folder contoh.
 */

use App\Core\Env;
use App\Services\DriveService;

require __DIR__ . '/../app/bootstrap.php';

$folderId = trim((string) ($argv[1] ?? ''));
if ($folderId === '') {
    fwrite(STDERR, "Pemakaian: php cron/test_drive.php <folder_id>\n");
    exit(1);
}

$saFile = Env::string('GOOGLE_SA_FILE', dirname(__DIR__) . '/credentials/google-service-account.json');
$drive = new DriveService($saFile);

$shown = 0;
foreach ($drive->listImages($folderId) as $image) {
    echo $image['name'] . " (" . $image['id'] . ")\n";
    $shown++;
    if ($shown >= 10) {
        break;
    }
}

echo "Selesai. Ditampilkan: {$shown} file.\n";
