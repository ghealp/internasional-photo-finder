<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Env;
use App\Core\Logger;
use App\Core\View;
use App\Models\DownloadToken;
use App\Services\DriveService;

/** Stream foto HD dari Google Drive lewat token (STEPS.md 4.7, RULES.md 5.5). */
final class DownloadController
{
    /** GET /download/{token} */
    public function download(string $token): void
    {
        if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            $this->renderInvalid();
            return;
        }

        $row = DownloadToken::claim($token);
        if ($row === null) {
            $this->renderInvalid();
            return;
        }

        // Buka stream dulu sebelum mengirim header agar error Drive bisa ditampilkan rapi.
        try {
            $drive = new DriveService(Env::string('GOOGLE_SA_FILE'));
            $stream = $drive->stream((string) $row['drive_file_id']);
        } catch (\Throwable $e) {
            Logger::error('Download Header Drive gagal', [
                'photo_id' => (int) $row['photo_id'],
                'message' => $e->getMessage(),
            ]);
            $this->renderError('Foto belum bisa diunduh', 'Terjadi kendala saat menyiapkan foto. Silakan coba lagi beberapa saat lagi.');
            return;
        }

        $fileName = $this->safeFileName((string) $row['file_name'], (int) $row['photo_id']);
        $contentType = str_ends_with(strtolower($fileName), '.png') ? 'image/png' : 'image/jpeg';

        set_time_limit(0);
        header('Content-Type: ' . $contentType);
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('X-Content-Type-Options: nosniff');

        try {
            // File di-stream langsung ke browser; URL Drive tidak pernah tampil.
            while (!$stream->eof()) {
                $chunk = $stream->read(8192);
                if ($chunk === '') {
                    continue;
                }
                echo $chunk;
                flush();
            }
        } catch (\Throwable $e) {
            Logger::error('Download stream terputus', [
                'photo_id' => (int) $row['photo_id'],
                'message' => $e->getMessage(),
            ]);
        }
    }

    /** Nama file unduhan aman: foto-wisuda-{id}.{jpg|png}. */
    private function safeFileName(string $original, int $photoId): string
    {
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
            $ext = 'jpg';
        }
        return 'foto-wisuda-' . $photoId . '.' . $ext;
    }

    private function renderInvalid(): void
    {
        $this->renderError(
            'Tautan download tidak valid',
            'Link download tidak valid, sudah kedaluwarsa, atau kuota unduh sudah habis. Hubungi kami lewat WhatsApp bila perlu bantuan.',
            404
        );
    }

    private function renderError(string $title, string $message, int $status = 500): void
    {
        http_response_code($status);
        View::render('public/error', [
            'title' => $title,
            'status' => $status,
            'message' => $message,
        ], 'layout');
    }
}
