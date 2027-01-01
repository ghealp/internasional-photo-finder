<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Env;
use App\Core\Logger;
use Aws\Rekognition\Exception\RekognitionException;
use Aws\Rekognition\RekognitionClient;

/**
 * Integrasi Amazon Rekognition untuk indexing wajah (STEPS.md 2.5).
 * Satu collection per event: genco-event-{id}. Key AWS hanya di server (RULES.md 8.2).
 */
final class FaceService
{
    private const MAX_FACES = 50;
    private const MAX_RETRY = 3;

    private RekognitionClient $rek;

    public function __construct()
    {
        $this->rek = new RekognitionClient([
            'version' => 'latest',
            'region' => Env::required('AWS_REGION'),
            'credentials' => [
                'key' => Env::required('AWS_KEY'),
                'secret' => Env::required('AWS_SECRET'),
            ],
        ]);
    }

    /** Nama collection untuk satu event (RULES.md 8.2). */
    public function collectionId(int $eventId): string
    {
        return 'genco-event-' . $eventId;
    }

    /** Pastikan collection ada; buat bila belum ada. */
    public function ensureCollection(string $collectionId): void
    {
        try {
            $this->rek->describeCollection(['CollectionId' => $collectionId]);
        } catch (RekognitionException $e) {
            if ($e->getAwsErrorCode() !== 'ResourceNotFoundException') {
                throw $e;
            }
            $this->rek->createCollection(['CollectionId' => $collectionId]);
        }
    }

    /**
     * Kirim satu foto (JPEG sudah diperkecil) ke collection.
     * Wajah ditandai dengan ExternalImageId photo-{id} agar hasil pencarian bisa dipetakan ke foto.
     *
     * @return array<int,array{face_id:string,confidence:float,bbox:array<string,mixed>}>
     */
    public function indexPhoto(string $collectionId, int $photoId, string $jpegBytes): array
    {
        $res = $this->callWithRetry(function () use ($collectionId, $photoId, $jpegBytes): array {
            return $this->rek->indexFaces([
                'CollectionId' => $collectionId,
                'Image' => ['Bytes' => $jpegBytes],
                'ExternalImageId' => 'photo-' . $photoId,
                'MaxFaces' => self::MAX_FACES,
                'QualityFilter' => 'AUTO',
                'DetectionAttributes' => [],
            ])->toArray();
        });

        $out = [];
        foreach ($res['FaceRecords'] ?? [] as $rec) {
            $out[] = [
                'face_id' => (string) $rec['Face']['FaceId'],
                'confidence' => (float) $rec['Face']['Confidence'],
                'bbox' => (array) $rec['Face']['BoundingBox'],
            ];
        }
        return $out;
    }

    /**
     * Cari foto yang cocok dengan satu selfie (STEPS.md 3.4).
     * Satu foto dengan banyak wajah cocok tetap dihitung satu foto (similarity tertinggi).
     *
     * @return array<int,float> photo_id => similarity tertinggi, urut dari paling cocok
     */
    public function searchBySelfie(string $collectionId, string $selfieBytes): array
    {
        $threshold = Env::float('FACE_MATCH_THRESHOLD', 90.0);
        $maxFaces = max(1, Env::int('FACE_SEARCH_MAX', 500));

        try {
            $res = $this->callWithRetry(function () use ($collectionId, $selfieBytes, $threshold, $maxFaces): array {
                return $this->rek->searchFacesByImage([
                    'CollectionId' => $collectionId,
                    'Image' => ['Bytes' => $selfieBytes],
                    'FaceMatchThreshold' => $threshold,
                    'MaxFaces' => $maxFaces,
                    'QualityFilter' => 'AUTO',
                ])->toArray();
            });
        } catch (RekognitionException $e) {
            $code = (string) $e->getAwsErrorCode();
            if ($code === 'InvalidParameterException') {
                throw new NoFaceInSelfieException('Wajah tidak terdeteksi pada selfie.');
            }
            throw $e;
        }

        $photos = [];
        foreach ($res['FaceMatches'] ?? [] as $match) {
            $external = (string) ($match['Face']['ExternalImageId'] ?? '');
            if (preg_match('/^photo-(\d+)$/', $external, $m) === 1) {
                $photoId = (int) $m[1];
                $similarity = (float) ($match['Similarity'] ?? 0.0);
                $photos[$photoId] = max($photos[$photoId] ?? 0.0, $similarity);
            }
        }
        arsort($photos);
        return $photos;
    }

    /**
     * Ulangi panggilan saat Rekognition membatasi laju (throttling), jeda bertahap 1/2/4 detik.
     * Error lain langsung dilempar ke pemanggil.
     *
     * @template T
     * @param callable():T $fn
     * @return T
     */
    private function callWithRetry(callable $fn): mixed
    {
        $attempt = 0;
        while (true) {
            try {
                return $fn();
            } catch (RekognitionException $e) {
                $code = (string) $e->getAwsErrorCode();
                $throttled = in_array($code, ['ThrottlingException', 'ProvisionedThroughputExceededException'], true);
                $attempt++;
                if (!$throttled || $attempt >= self::MAX_RETRY) {
                    throw $e;
                }
                Logger::warning('Rekognition throttling, coba ulang', ['attempt' => $attempt, 'code' => $code]);
                sleep(2 ** ($attempt - 1));
            }
        }
    }
}
