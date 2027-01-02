<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;
use Google\Client;
use Google\Service\Drive;
use Google\Service\Exception as GoogleException;
use Psr\Http\Message\StreamInterface;

/**
 * Akses Google Drive lewat service account (RULES.md 8.1).
 * Semua file dibaca read-only. Selfie dan kredensial tidak pernah dicatat.
 */
final class DriveService
{
    private const FOLDER_MIME = 'application/vnd.google-apps.folder';
    private const IMAGE_MIMES = ['image/jpeg', 'image/png'];

    private Drive $drive;

    /**
     * Path file kredensial: dari .env GOOGLE_SA_FILE, atau default credentials/google-service-account.json.
     */
    public static function credentialFile(): string
    {
        $fromEnv = trim(\App\Core\Env::string('GOOGLE_SA_FILE'));
        if ($fromEnv !== '') {
            return $fromEnv;
        }
        return dirname(__DIR__, 2) . '/credentials/google-service-account.json';
    }

    public function __construct(string $serviceAccountFile)
    {
        if (!is_file($serviceAccountFile) || !is_readable($serviceAccountFile)) {
            throw new \RuntimeException('File kredensial Google service account tidak ditemukan atau tidak bisa dibaca.');
        }

        $client = new Client();
        $client->setAuthConfig($serviceAccountFile);
        $client->setScopes([Drive::DRIVE_READONLY]);
        $this->drive = new Drive($client);
    }

    /**
     * Semua JPEG/PNG dalam folder, termasuk subfolder.
     * File lain (selain folder dan JPEG/PNG) dicatat sebagai dilewati lalu tidak di-yield.
     *
     * @return \Generator<int, array{id:string, name:string}>
     */
    public function listImages(string $folderId): \Generator
    {
        self::assertId($folderId);

        $queue = [$folderId];
        while ($queue !== []) {
            $current = array_shift($queue);
            $pageToken = null;
            do {
                $res = $this->withRetry(fn () => $this->drive->files->listFiles([
                    'q' => "'{$current}' in parents and trashed = false",
                    'fields' => 'nextPageToken, files(id,name,mimeType)',
                    'pageSize' => 200,
                    'pageToken' => $pageToken,
                    'supportsAllDrives' => true,
                    'includeItemsFromAllDrives' => true,
                ]));

                foreach ($res->getFiles() as $file) {
                    $mime = (string) $file->getMimeType();
                    if ($mime === self::FOLDER_MIME) {
                        $queue[] = (string) $file->getId();
                    } elseif (in_array($mime, self::IMAGE_MIMES, true)) {
                        yield ['id' => (string) $file->getId(), 'name' => (string) $file->getName()];
                    } else {
                        Logger::info('Drive: file dilewati (bukan JPEG/PNG)', [
                            'file_id' => (string) $file->getId(),
                            'mime' => $mime,
                        ]);
                    }
                }

                $pageToken = $res->getNextPageToken();
                // Jeda kecil antar halaman agar hemat kuota Drive API.
                if ($pageToken !== null) {
                    usleep(100000);
                }
            } while ($pageToken !== null);
        }
    }

    /** Unduh isi file ke memori (untuk indexing). */
    public function download(string $fileId): string
    {
        return (string) $this->stream($fileId);
    }

    /** Stream untuk download HD ke pembeli (file tidak pernah disimpan di public_html). */
    public function stream(string $fileId): StreamInterface
    {
        self::assertId($fileId);

        $res = $this->withRetry(fn () => $this->drive->files->get($fileId, [
            'alt' => 'media',
            'supportsAllDrives' => true,
        ]));

        return $res->getBody();
    }

    /** ID Drive hanya huruf, angka, garis bawah, tanda hubung (RULES.md 8.1). */
    private static function assertId(string $id): void
    {
        if (preg_match('/^[A-Za-z0-9_-]+$/', $id) !== 1) {
            throw new \InvalidArgumentException('ID Google Drive tidak valid.');
        }
    }

    /**
     * Coba ulang bertahap saat kena batas kuota (429/403) atau gangguan server.
     * @template T
     * @param callable():T $call
     * @return T
     */
    private function withRetry(callable $call): mixed
    {
        $delays = [1, 2, 4];
        foreach ($delays as $i => $seconds) {
            try {
                return $call();
            } catch (GoogleException $e) {
                $code = (int) $e->getCode();
                $retryable = in_array($code, [429, 403, 500, 503], true);
                if (!$retryable || $i === count($delays) - 1) {
                    throw $e;
                }
                Logger::warning('Drive API sibuk, coba ulang', ['code' => $code, 'attempt' => $i + 1]);
                sleep($seconds);
            }
        }
        // Tidak tercapai: loop selalu return atau throw.
        throw new \RuntimeException('Drive API gagal.');
    }
}
