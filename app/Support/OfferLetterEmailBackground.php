<?php

namespace App\Support;

use App\Models\Institute;
use Illuminate\Support\Facades\Storage;

final class OfferLetterEmailBackground
{
    public const OPACITY_PERCENT = 12;

    public const DIRECTORY = 'institute-branding/offer-letter-email';

    public static function publicUrl(?Institute $institute): ?string
    {
        $fadedPath = self::fadedStoredPath($institute);

        return $fadedPath !== null ? StoredPublicPath::url($fadedPath) : null;
    }

    public static function sourceStoredPath(?Institute $institute): ?string
    {
        if ($institute === null) {
            return null;
        }

        if (filled($institute->brand_offer_letter_email_background_path)) {
            return (string) $institute->brand_offer_letter_email_background_path;
        }

        if (filled($institute->brand_landing_background_path)) {
            return (string) $institute->brand_landing_background_path;
        }

        return null;
    }

    public static function fadedStoredPath(?Institute $institute): ?string
    {
        $sourcePath = self::sourceStoredPath($institute);
        $absoluteSource = self::absolutePath($sourcePath);
        if ($sourcePath === null || $absoluteSource === null) {
            return null;
        }

        $hash = sha1($sourcePath.'|'.(string) filemtime($absoluteSource).'|'.(string) filesize($absoluteSource).'|'.self::OPACITY_PERCENT);
        $relative = self::DIRECTORY.'/faded-'.$hash.'.png';
        $disk = Storage::disk('public');

        if (! $disk->exists($relative) && ! self::writeFadedPng($absoluteSource, $disk->path($relative))) {
            return $sourcePath;
        }

        return StoredPublicPath::forDatabase($relative);
    }

    private static function absolutePath(?string $storedPath): ?string
    {
        $relative = StoredPublicPath::diskRelative($storedPath);
        if ($relative === null || $relative === '' || preg_match('#^https?://#i', $relative)) {
            return null;
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($relative)) {
            return null;
        }

        $absolute = $disk->path($relative);

        return is_file($absolute) ? $absolute : null;
    }

    private static function writeFadedPng(string $sourcePath, string $destinationPath): bool
    {
        $source = self::readImage($sourcePath);
        if ($source === false) {
            return false;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $maxWidth = 1400;

        if ($width > $maxWidth) {
            $resizedHeight = max(1, (int) round($height * ($maxWidth / $width)));
            $resized = imagecreatetruecolor($maxWidth, $resizedHeight);
            if ($resized === false) {
                imagedestroy($source);

                return false;
            }

            imagecopyresampled($resized, $source, 0, 0, 0, 0, $maxWidth, $resizedHeight, $width, $height);
            imagedestroy($source);
            $source = $resized;
            $width = $maxWidth;
            $height = $resizedHeight;
        }

        $normalized = imagecreatetruecolor($width, $height);
        $canvas = imagecreatetruecolor($width, $height);
        if ($normalized === false || $canvas === false) {
            imagedestroy($source);
            if ($normalized !== false) {
                imagedestroy($normalized);
            }
            if ($canvas !== false) {
                imagedestroy($canvas);
            }

            return false;
        }

        $white = imagecolorallocate($normalized, 255, 255, 255);
        imagefilledrectangle($normalized, 0, 0, $width, $height, $white);
        imagealphablending($normalized, true);
        imagecopy($normalized, $source, 0, 0, 0, 0, $width, $height);

        $canvasWhite = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, $width, $height, $canvasWhite);
        imagecopymerge($canvas, $normalized, 0, 0, 0, 0, $width, $height, self::OPACITY_PERCENT);
        imagedestroy($normalized);

        $directory = dirname($destinationPath);
        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            imagedestroy($source);
            imagedestroy($canvas);

            return false;
        }

        $written = imagepng($canvas, $destinationPath, 6);
        imagedestroy($source);
        imagedestroy($canvas);

        return $written && is_file($destinationPath);
    }

    private static function readImage(string $sourcePath): \GdImage|false
    {
        $binary = @file_get_contents($sourcePath);
        if ($binary !== false) {
            $image = @imagecreatefromstring($binary);
            if ($image !== false) {
                return $image;
            }
        }

        if (function_exists('imagecreatefromjpeg')) {
            $jpeg = @imagecreatefromjpeg($sourcePath);
            if ($jpeg !== false) {
                return $jpeg;
            }
        }

        if (function_exists('imagecreatefromwebp')) {
            $webp = @imagecreatefromwebp($sourcePath);
            if ($webp !== false) {
                return $webp;
            }
        }

        return false;
    }
}
