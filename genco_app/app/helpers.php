<?php
declare(strict_types=1);

use App\Core\Env;

/*
 * Helper global. Dimuat lewat autoload "files" di composer.json.
 */

/** Escape output HTML. Dipakai untuk semua data yang dicetak ke halaman. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** URL absolut berdasarkan APP_URL. url('/admin') atau url('') untuk beranda. */
function url(string $path = ''): string
{
    $base = rtrim(Env::string('APP_URL', ''), '/');
    $path = ltrim($path, '/');
    if ($path === '') {
        return $base === '' ? '/' : $base . '/';
    }
    return ($base === '' ? '' : $base) . '/' . $path;
}

/** Format angka rupiah, mis. 25000 -> Rp25.000. */
function rupiah(int $amount): string
{
    return 'Rp' . number_format($amount, 0, ',', '.');
}

/** Format tanggal Y-m-d menjadi "29 Desember 2026". String kosong bila tanggal tidak valid. */
function tanggal_id(?string $date): string
{
    if ($date === null || $date === '') {
        return '';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return '';
    }
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

/** Redirect lalu berhenti. */
function redirect(string $to, int $status = 302): never
{
    $location = preg_match('#^https?://#i', $to) === 1 ? $to : url($to);
    header('Location: ' . $location, true, $status);
    exit;
}

/** Kirim respons JSON lalu berhenti. */
function json(mixed $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Flash message di sesi.
 * - flash('success', 'Tersimpan') : simpan pesan.
 * - flash('success')              : ambil pesan untuk tipe itu lalu hapus.
 * - flash()                       : ambil semua pesan lalu hapus.
 *
 * @return ($type is null ? array<string,list<string>> : list<string>)
 */
function flash(?string $type = null, ?string $message = null): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return [];
    }

    if ($type !== null && $message !== null) {
        $_SESSION['_flash'][$type][] = $message;
        return [];
    }

    $all = $_SESSION['_flash'] ?? [];
    if (!is_array($all)) {
        $all = [];
    }

    if ($type === null) {
        unset($_SESSION['_flash']);
        return $all;
    }

    $messages = $all[$type] ?? [];
    unset($_SESSION['_flash'][$type]);
    if ($_SESSION['_flash'] === []) {
        unset($_SESSION['_flash']);
    }
    return is_array($messages) ? array_values($messages) : [];
}
