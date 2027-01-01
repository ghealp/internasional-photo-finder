<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Akses database untuk tabel search_sessions (STEPS.md 3.5). */
final class SearchSession
{
    /**
     * Simpan sesi pencarian dengan token acak 64 hex.
     *
     * @param list<array{photo_id:int, similarity:float}> $matches
     * @return array{id:int, token:string}
     */
    public static function create(int $eventId, ?int $consentId, array $matches, string $ipHash, int $hours): array
    {
        $token = bin2hex(random_bytes(32));
        $json = json_encode($matches, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new \RuntimeException('Hasil pencarian tidak bisa disimpan.');
        }

        Database::query(
            'INSERT INTO search_sessions (token, event_id, consent_id, matched_json, match_count, ip_hash, expires_at)
             VALUES (?, ?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? HOUR))',
            [$token, $eventId, $consentId, $json, count($matches), $ipHash, max(1, $hours)]
        );

        return ['id' => (int) Database::pdo()->lastInsertId(), 'token' => $token];
    }

    /** @return array<string,mixed>|null */
    public static function findByToken(string $token): ?array
    {
        $row = Database::query(
            'SELECT id, token, event_id, consent_id, matched_json, match_count, expires_at, created_at,
                    (expires_at <= NOW()) AS is_expired
             FROM search_sessions WHERE token = ? LIMIT 1',
            [$token]
        )->fetch();

        return $row === false ? null : $row;
    }
}
