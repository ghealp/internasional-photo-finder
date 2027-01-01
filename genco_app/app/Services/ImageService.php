<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Env;
use App\Models\Setting;

/**
 * Resize dan watermark gambar (STEPS.md 2.4).
 * Pakai Imagick bila tersedia, GD bila tidak. Satu gambar diproses per waktu lalu memori dibebaskan.
 */
final class ImageService
{
    private const INDEX_MAX_SIDE = 1600;
    private const INDEX_QUALITY = 85;
    private const PREVIEW_MAX_SIDE = 800;
    private const PREVIEW_QUALITY = 70;

    private string $publicDir;

    public function __construct(?string $publicDir = null)
    {
        $this->publicDir = rtrim($publicDir ?? self::defaultPublicDir(), '/\\');
    }

    /**
     * Perkecil gambar untuk Rekognition: sisi panjang maks 1600 px, JPEG kualitas 85.
     * Hasil selalu JPEG dan metadata lama dibuang.
     */
    public function resizeForIndex(string $bytes): string
    {
        if (extension_loaded('imagick')) {
            return $this->imagickResize($bytes, self::INDEX_MAX_SIDE, self::INDEX_QUALITY);
        }
        $out = $this->gdResize($bytes, self::INDEX_MAX_SIDE, self::INDEX_QUALITY);
        if ($out === '') {
            throw new \RuntimeException('Gambar tidak bisa dibaca.');
        }
        return $out;
    }

    /**
     * Siapkan selfie untuk dicari (STEPS.md 3.3): muat ulang gambar, buang metadata,
     * perkecil ke sisi panjang maks 1024 px sebagai JPEG. Hasil hanya di memori, tidak ditulis ke disk.
     */
    public function prepareSelfie(string $bytes): string
    {
        if (extension_loaded('imagick')) {
            return $this->imagickResize($bytes, 1024, 85);
        }
        $out = $this->gdResize($bytes, 1024, 85);
        if ($out === '') {
            throw new \RuntimeException('Gambar tidak bisa dibaca.');
        }
        return $out;
    }

    /**
     * Buat thumbnail ber-watermark: sisi panjang maks 800 px, JPEG kualitas 70, simpan ke $outPath.
     * Watermark dari settings.watermark_text, atau gambar public_html/assets/watermark.png bila ada.
     */
    public function makeWatermarkedPreview(string $bytes, string $outPath): void
    {
        $text = Setting::get('watermark_text', 'Internasional Garment & Graduation Photo');
        $watermarkImage = $this->publicDir . '/assets/watermark.png';
        if (!is_file($watermarkImage)) {
            $watermarkImage = '';
        }

        if (extension_loaded('imagick')) {
            $jpeg = $this->imagickResize($bytes, self::PREVIEW_MAX_SIDE, self::PREVIEW_QUALITY);
            $jpeg = $this->imagickWatermark($jpeg, $text, $watermarkImage);
        } else {
            $jpeg = $this->gdResize($bytes, self::PREVIEW_MAX_SIDE, self::PREVIEW_QUALITY);
            if ($jpeg !== '') {
                $jpeg = $this->gdWatermark($jpeg, $text, $watermarkImage);
            }
        }

        if ($jpeg === '') {
            throw new \RuntimeException('Gambar tidak bisa dibaca.');
        }

        $dir = dirname($outPath);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new \RuntimeException('Folder thumbnail tidak bisa dibuat.');
        }
        if (@file_put_contents($outPath, $jpeg, LOCK_EX) === false) {
            throw new \RuntimeException('Thumbnail tidak bisa ditulis.');
        }
    }

    /** Nama file thumbnail acak dan tetap untuk satu foto: thumbs/{event_id}/{hmac}.jpg */
    public function thumbRelativePath(int $eventId, int $photoId): string
    {
        $key = Env::string('APP_KEY');
        $name = substr(hash_hmac('sha256', (string) $photoId, $key), 0, 40) . '.jpg';
        return $eventId . '/' . $name;
    }

    /** Path lengkap file thumbnail dari path relatif (relatif terhadap public_html/thumbs). */
    public function thumbFullPath(string $relative): string
    {
        return $this->publicDir . '/thumbs/' . ltrim($relative, '/\\');
    }

    private static function defaultPublicDir(): string
    {
        if (defined('GENCO_PUBLIC_DIR')) {
            return (string) constant('GENCO_PUBLIC_DIR');
        }
        $fromEnv = Env::string('PUBLIC_DIR');
        if ($fromEnv !== '') {
            return $fromEnv;
        }
        // Struktur repo lokal: genco_app dan public_html bersebelahan.
        return dirname(__DIR__, 3) . '/public_html';
    }

    /* ---------------- GD ---------------- */

    private function gdResize(string $bytes, int $maxSide, int $quality): string
    {
        $source = @imagecreatefromstring($bytes);
        if ($source === false) {
            // Buat pemanggil tahu gambar tidak valid.
            return '';
        }
        if (!imageistruecolor($source)) {
            imagepalettetotruecolor($source);
        }
        $w = imagesx($source);
        $h = imagesy($source);
        $scale = min(1.0, $maxSide / max($w, $h));
        $newW = max(1, (int) round($w * $scale));
        $newH = max(1, (int) round($h * $scale));

        // Latar putih untuk PNG transparan yang diubah ke JPEG.
        $canvas = imagecreatetruecolor($newW, $newH);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newW, $newH, $w, $h);
        imagedestroy($source);
        // Simpan ulang sebagai JPEG membuang EXIF dan metadata lain.

        ob_start();
        imagejpeg($canvas, null, $quality);
        $out = (string) ob_get_clean();
        imagedestroy($canvas);
        return $out;
    }

    private function gdWatermark(string $jpegBytes, string $text, string $watermarkImage): string
    {
        $im = @imagecreatefromstring($jpegBytes);
        if ($im === false) {
            return $jpegBytes;
        }
        $canvasW = imagesx($im);
        $canvasH = imagesy($im);

        $overlay = null;
        if ($watermarkImage !== '' && is_readable($watermarkImage)) {
            $overlay = @imagecreatefromstring((string) file_get_contents($watermarkImage));
        }
        if ($overlay !== false && $overlay !== null) {
            $overlay = $this->gdShrinkOverlay($overlay, $canvasW);
        } else {
            $text = trim($text);
            $overlay = $text === '' ? null : $this->gdTextTile($text, $canvasW);
        }

        if ($overlay instanceof \GdImage) {
            imagealphablending($im, true);
            $tileW = imagesx($overlay);
            $tileH = imagesy($overlay);
            $stepX = $tileW + 70;
            $stepY = $tileH + 55;
            $row = 0;
            for ($y = 15; $y < $canvasH + $tileH; $y += $stepY, $row++) {
                $offset = ($row % 2 === 0) ? 0 : (int) floor($tileW / 2);
                for ($x = -$tileW / 2 - $offset; $x < $canvasW + $tileW; $x += $stepX) {
                    imagecopy($im, $overlay, (int) $x, (int) $y, 0, 0, $tileW, $tileH);
                }
            }
            imagedestroy($overlay);
        }

        ob_start();
        imagejpeg($im, null, self::PREVIEW_QUALITY);
        $out = (string) ob_get_clean();
        imagedestroy($im);
        return $out;
    }

    private function gdShrinkOverlay(\GdImage $overlay, int $canvasW): \GdImage
    {
        $w = imagesx($overlay);
        $h = imagesy($overlay);
        $target = max(40, (int) floor($canvasW * 0.22));
        if ($w <= $target) {
            return $overlay;
        }
        $newH = max(1, (int) round($h * $target / $w));
        $resized = imagecreatetruecolor($target, $newH);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagefill($resized, 0, 0, imagecolorallocatealpha($resized, 0, 0, 0, 127));
        imagecopyresampled($resized, $overlay, 0, 0, 0, 0, $target, $newH, $w, $h);
        imagedestroy($overlay);
        return $resized;
    }

    /** Buat satu ubin teks transparan lalu putar miring. */
    private function gdTextTile(string $text, int $canvasW): ?\GdImage
    {
        $font = $this->findFont();
        if ($font !== null) {
            $size = max(14, min(30, (int) round($canvasW / 30)));
            $box = imagettfbbox($size, 0, $font, $text);
            $tw = abs($box[2] - $box[0]) + 24;
            $th = abs($box[7] - $box[1]) + 24;
            $tile = imagecreatetruecolor($tw, $th);
            imagealphablending($tile, false);
            imagesavealpha($tile, true);
            imagefill($tile, 0, 0, imagecolorallocatealpha($tile, 0, 0, 0, 127));
            $light = imagecolorallocatealpha($tile, 255, 255, 255, 85);
            $dark = imagecolorallocatealpha($tile, 0, 0, 0, 105);
            imagettftext($tile, $size, 0, 13, 13 + abs($box[5]), $dark, $font, $text);
            imagettftext($tile, $size, 0, 11, 11 + abs($box[5]), $light, $font, $text);
        } else {
            // Tanpa font TTF: pakai font bawaan GD, diperbesar 2x agar tetap terbaca di preview.
            $fontW = imagefontwidth(5) * strlen($text);
            $fontH = imagefontheight(5);
            $small = imagecreatetruecolor($fontW + 8, $fontH + 8);
            imagealphablending($small, false);
            imagesavealpha($small, true);
            imagefill($small, 0, 0, imagecolorallocatealpha($small, 0, 0, 0, 127));
            imagestring($small, 5, 4, 4, $text, imagecolorallocatealpha($small, 255, 255, 255, 80));
            $tw = ($fontW + 8) * 2;
            $th = ($fontH + 8) * 2;
            $tile = imagecreatetruecolor($tw, $th);
            imagealphablending($tile, false);
            imagesavealpha($tile, true);
            imagefill($tile, 0, 0, imagecolorallocatealpha($tile, 0, 0, 0, 127));
            imagecopyresized($tile, $small, 0, 0, 0, 0, $tw, $th, $fontW + 8, $fontH + 8);
            imagedestroy($small);
        }

        $rotated = imagerotate($tile, -20, imagecolorallocatealpha($tile, 0, 0, 0, 127));
        imagedestroy($tile);
        if ($rotated === false) {
            return null;
        }
        imagealphablending($rotated, false);
        imagesavealpha($rotated, true);
        return $rotated;
    }

    /* ---------------- Imagick ---------------- */

    private function imagickResize(string $bytes, int $maxSide, int $quality): string
    {
        $im = new \Imagick();
        try {
            $im->readImageBlob($bytes);
            $im->setIteratorIndex(0);
            $im->autoOrient();
            $geo = $im->getImageGeometry();
            if (max((int) $geo['width'], (int) $geo['height']) > $maxSide) {
                $im->thumbnailImage($maxSide, $maxSide, true);
            }
            $im->stripImage();
            $im->setImageBackgroundColor('white');
            $im->setImageFormat('jpeg');
            $im->setImageCompression(\Imagick::COMPRESSION_JPEG);
            $im->setImageCompressionQuality($quality);
            return $im->getImageBlob();
        } finally {
            $im->clear();
            $im->destroy();
        }
    }

    private function imagickWatermark(string $jpegBytes, string $text, string $watermarkImage): string
    {
        $im = new \Imagick();
        $tile = null;
        $asset = null;
        try {
            $im->readImageBlob($jpegBytes);
            $im->setIteratorIndex(0);
            $canvasW = $im->getImageWidth();
            $canvasH = $im->getImageHeight();

            if ($watermarkImage !== '' && is_readable($watermarkImage)) {
                $asset = new \Imagick($watermarkImage);
                $target = max(40, (int) floor($canvasW * 0.22));
                $asset->thumbnailImage($target, 0);
                $asset->setImageOpacity(0.35);
                $tileW = $asset->getImageWidth();
                $tileH = $asset->getImageHeight();
                $overlay = $asset;
            } else {
                $text = trim($text);
                if ($text === '') {
                    return $im->getImageBlob();
                }
                $tile = $this->imagickTextTile($text, $canvasW);
                $tileW = $tile->getImageWidth();
                $tileH = $tile->getImageHeight();
                $overlay = $tile;
            }

            $stepX = $tileW + 70;
            $stepY = $tileH + 55;
            $row = 0;
            for ($y = 15; $y < $canvasH + $tileH; $y += $stepY, $row++) {
                $offset = ($row % 2 === 0) ? 0 : (int) floor($tileW / 2);
                for ($x = -$tileW / 2 - $offset; $x < $canvasW + $tileW; $x += $stepX) {
                    $im->compositeImage($overlay, \Imagick::COMPOSITE_OVER, (int) $x, (int) $y);
                }
            }

            $im->stripImage();
            $im->setImageFormat('jpeg');
            $im->setImageCompression(\Imagick::COMPRESSION_JPEG);
            $im->setImageCompressionQuality(self::PREVIEW_QUALITY);
            return $im->getImageBlob();
        } finally {
            if ($asset instanceof \Imagick) {
                $asset->clear();
                $asset->destroy();
            }
            if ($tile instanceof \Imagick) {
                $tile->clear();
                $tile->destroy();
            }
            $im->clear();
            $im->destroy();
        }
    }

    private function imagickTextTile(string $text, int $canvasW): \Imagick
    {
        $tile = new \Imagick();
        $draw = new \ImagickDraw();
        $font = $this->findFont();
        $size = max(14, min(30, (int) round($canvasW / 30)));
        $draw->setFillColor(new \ImagickPixel('rgba(255,255,255,0.55)'));
        $draw->setFontSize($size);
        if ($font !== null) {
            $draw->setFont($font);
            $metrics = $tile->queryFontMetrics($draw, $text);
            $tw = (int) ceil($metrics['textWidth']) + 30;
            $th = (int) ceil($metrics['textHeight']) + 30;
            $tile->newImage($tw, $th, 'none', 'png');
            $tile->annotateImage($draw, 15, (int) ceil($metrics['ascender']) + 15, 0, $text);
        } else {
            $tw = max(120, strlen($text) * 18);
            $th = 48;
            $tile->newImage($tw, $th, 'none', 'png');
            $tile->annotateImage($draw, 12, 32, 0, $text);
        }
        $tile->setImageFormat('png');
        $tile->rotateImage(new \ImagickPixel('none'), -20);

        return $tile;
    }

    /** Cari font TTF yang tersedia. Null bila tidak ada; pakai font bawaan GD/Imagick. */
    private function findFont(): ?string
    {
        $candidates = array_merge(
            glob($this->publicDir . '/assets/fonts/*.ttf') ?: [],
            [
                '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
                '/usr/share/fonts/dejavu/DejaVuSans-Bold.ttf',
                '/usr/share/fonts/google-poppins/Poppins-Bold.ttf',
            ]
        );
        foreach ($candidates as $file) {
            if (is_file($file) && is_readable($file)) {
                return $file;
            }
        }
        return null;
    }
}
