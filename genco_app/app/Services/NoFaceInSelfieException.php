<?php
declare(strict_types=1);

namespace App\Services;

/** Selfie tidak memuat wajah yang bisa dibaca Rekognition (STEPS.md 3.4). */
final class NoFaceInSelfieException extends \RuntimeException
{
}
