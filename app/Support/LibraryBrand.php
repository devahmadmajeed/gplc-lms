<?php

namespace App\Support;

use App\Models\Institute;

/**
 * Two physical/logical libraries within one institute campus.
 */
final class LibraryBrand
{
    public const PREMIER = 'premier';

    public const GLOBAL = 'global';

    /** @return list<string> */
    public static function all(): array
    {
        return [self::PREMIER, self::GLOBAL];
    }

    public static function isValid(?string $brand): bool
    {
        return in_array((string) $brand, self::all(), true);
    }

    public static function normalize(?string $brand): string
    {
        return self::isValid($brand) ? (string) $brand : self::PREMIER;
    }

    public static function label(string $brand): string
    {
        return match (self::normalize($brand)) {
            self::GLOBAL => 'Global Premier Law College',
            default => 'Premier Law College',
        };
    }

    public static function shortLabel(string $brand): string
    {
        return match (self::normalize($brand)) {
            self::GLOBAL => 'Global PLC',
            default => 'Premier LC',
        };
    }

    public static function logoPath(?Institute $institute, string $brand): ?string
    {
        if ($institute === null) {
            return null;
        }

        $path = match (self::normalize($brand)) {
            self::GLOBAL => $institute->brand_library_global_logo_path,
            default => $institute->brand_library_premier_logo_path,
        };

        return filled($path) ? (string) $path : null;
    }

    public static function logoUrl(?Institute $institute, string $brand): ?string
    {
        $path = self::logoPath($institute, $brand);
        if ($path !== null) {
            return StoredPublicPath::url($path);
        }

        // Fall back to institute header logo so tabs never look empty.
        if ($institute !== null && filled($institute->brand_header_logo_path)) {
            return StoredPublicPath::url($institute->brand_header_logo_path);
        }

        return InstituteBranding::headerLogoAssetUrl();
    }
}
