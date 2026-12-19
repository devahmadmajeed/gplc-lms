<?php

namespace App\Support;

use App\Models\Institute;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

final class OfferLetterLogo
{
    public const DEFAULT_PUBLIC_PATH = 'images/offer-letter/logo.png';

    public const DIRECTORY = 'institute-branding/offer-letter-logo';

    public static function storedPath(?Institute $institute = null): ?string
    {
        $institute ??= InstituteBranding::institute();

        if ($institute === null || ! self::hasLogoColumn()) {
            return null;
        }

        $path = $institute->brand_offer_letter_logo_path ?? null;

        return filled($path) ? (string) $path : null;
    }

    public static function publicUrl(?Institute $institute = null): string
    {
        $storedPath = self::storedPath($institute);
        if ($storedPath !== null && self::absoluteStoredPath($storedPath) !== null) {
            return StoredPublicPath::url($storedPath) ?? asset(self::DEFAULT_PUBLIC_PATH);
        }

        return asset(self::DEFAULT_PUBLIC_PATH);
    }

    public static function absolutePath(?Institute $institute = null): string
    {
        $storedPath = self::storedPath($institute);
        $absoluteStored = $storedPath !== null ? self::absoluteStoredPath($storedPath) : null;

        return $absoluteStored ?? public_path(self::DEFAULT_PUBLIC_PATH);
    }

    public static function src(bool $forPdf, ?Institute $institute = null): string
    {
        if (! $forPdf) {
            return self::publicUrl($institute);
        }

        return CollegeLogoForPdf::base64DataUrl(self::absolutePath($institute))
            ?: self::publicUrl($institute);
    }

    private static function absoluteStoredPath(string $storedPath): ?string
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

        return is_readable($absolute) ? $absolute : null;
    }

    private static function hasLogoColumn(): bool
    {
        try {
            return Schema::hasColumn('institutes', 'brand_offer_letter_logo_path');
        } catch (\Throwable) {
            return false;
        }
    }
}
