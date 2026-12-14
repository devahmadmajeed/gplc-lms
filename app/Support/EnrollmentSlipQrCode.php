<?php

namespace App\Support;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;

/** Generates enrollment-slip QR images from a URL with an optional center icon. */
final class EnrollmentSlipQrCode
{
    public static function dataUrlFromLink(?string $url, ?string $centerIconAbsolutePath = null, int $size = 420): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }

        $logoPath = null;
        $logoWidth = null;
        $tempLogoPath = null;

        if ($centerIconAbsolutePath !== null && is_readable($centerIconAbsolutePath)) {
            $logoWidth = max(36, (int) round($size * 0.22));
            $tempLogoPath = self::logoPathWithWhiteBackground($centerIconAbsolutePath, $logoWidth);
            $logoPath = $tempLogoPath;
        }

        try {
            $builder = new Builder(
                writer: new PngWriter,
                data: $url,
                encoding: new Encoding('UTF-8'),
                errorCorrectionLevel: ErrorCorrectionLevel::High,
                size: $size,
                margin: 8,
                roundBlockSizeMode: RoundBlockSizeMode::Margin,
                logoPath: $logoPath ?? '',
                logoResizeToWidth: $logoWidth,
                logoPunchoutBackground: $logoPath !== null,
            );

            return $builder->build()->getDataUri();
        } finally {
            if ($tempLogoPath !== null && is_file($tempLogoPath)) {
                @unlink($tempLogoPath);
            }
        }
    }

    /** Composite icon onto a white square so the QR center reads cleanly when scanned. */
    private static function logoPathWithWhiteBackground(string $iconPath, int $outerWidth): string
    {
        $raw = @file_get_contents($iconPath);
        if ($raw === false) {
            throw new \RuntimeException('Unable to read QR center icon.');
        }

        $source = @imagecreatefromstring($raw);
        if ($source === false) {
            throw new \RuntimeException('Unable to decode QR center icon.');
        }

        $padding = max(6, (int) round($outerWidth * 0.16));
        $canvasSize = $outerWidth;
        $innerSize = max(1, $canvasSize - ($padding * 2));

        $canvas = imagecreatetruecolor($canvasSize, $canvasSize);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, $canvasSize, $canvasSize, $white);

        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        imagecopyresampled(
            $canvas,
            $source,
            $padding,
            $padding,
            0,
            0,
            $innerSize,
            $innerSize,
            $sourceWidth,
            $sourceHeight,
        );

        imagedestroy($source);

        $tempBase = tempnam(sys_get_temp_dir(), 'lms-qr-icon-');
        if ($tempBase === false) {
            imagedestroy($canvas);
            throw new \RuntimeException('Unable to create temporary QR icon file.');
        }

        $tempPath = $tempBase.'.png';
        @unlink($tempBase);
        imagepng($canvas, $tempPath);
        imagedestroy($canvas);

        return $tempPath;
    }
}
