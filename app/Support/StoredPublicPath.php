<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Files live on disk at storage/app/public/{path}.
 * Database stores: app/public/{path}
 */
final class StoredPublicPath
{
    public const DB_PREFIX = 'app/public/';

    public static function store(UploadedFile $file, string $directory): string
    {
        $directory = trim($directory, '/');
        $filename = self::safeOriginalFilename($file);
        $disk = Storage::disk('public');
        $relative = $directory.'/'.$filename;

        if ($disk->exists($relative)) {
            $filename = self::uniqueFilename($directory, $filename);
        }

        $stored = $file->storeAs($directory, $filename, 'public');
        if ($stored === false) {
            throw new \RuntimeException('Unable to store uploaded file.');
        }

        return self::forDatabase($stored);
    }

    private static function safeOriginalFilename(UploadedFile $file): string
    {
        $name = basename(str_replace('\\', '/', (string) $file->getClientOriginalName()));
        $name = trim($name);

        if ($name === '' || $name === '.' || $name === '..') {
            $extension = strtolower((string) $file->getClientOriginalExtension());

            return $extension !== '' ? 'upload.'.$extension : 'upload';
        }

        // Strip quote/apostrophe characters that commonly trip ModSecurity WAFs.
        $name = str_replace(
            ["'", "'", '`', '´', 'ʼ', 'ʹ', 'ʻ', '′', '″', '"', '"', '"', '‘', '’', '“', '”'],
            '',
            $name
        );
        $name = preg_replace('/[\x00-\x1f\x7f]/u', '', $name) ?? $name;
        $name = preg_replace('/[^\p{L}\p{N}\.\-\_\s\(\)]/u', '_', $name) ?? $name;
        $name = preg_replace('/\s+/u', ' ', $name) ?? $name;
        $name = trim($name, '. ');

        if ($name === '') {
            $extension = strtolower((string) $file->getClientOriginalExtension());

            return $extension !== '' ? 'upload.'.$extension : 'upload';
        }

        if (mb_strlen($name) > 200) {
            $extension = pathinfo($name, PATHINFO_EXTENSION);
            $base = pathinfo($name, PATHINFO_FILENAME);
            $maxBase = 200 - ($extension !== '' ? mb_strlen($extension) + 1 : 0);
            $name = $extension !== '' ? mb_substr($base, 0, max(1, $maxBase)).'.'.$extension : mb_substr($base, 0, 200);
        }

        return $name;
    }

    private static function uniqueFilename(string $directory, string $filename): string
    {
        $disk = Storage::disk('public');
        $base = pathinfo($filename, PATHINFO_FILENAME);
        $extension = pathinfo($filename, PATHINFO_EXTENSION);
        $suffix = 2;

        do {
            $candidate = $base.'-'.$suffix.($extension !== '' ? '.'.$extension : '');
            $relative = $directory.'/'.$candidate;
            $suffix++;
        } while ($disk->exists($relative) && $suffix < 1000);

        return $candidate;
    }

    public static function forDatabase(string $diskRelativePath): string
    {
        $path = ltrim(self::normalizeSlashes($diskRelativePath), '/');

        if (str_starts_with($path, self::DB_PREFIX)) {
            return $path;
        }

        if (str_starts_with($path, 'storage/app/public/')) {
            return substr($path, strlen('storage/'));
        }

        if (str_starts_with($path, 'storage/')) {
            $path = preg_replace('#^storage/(?:app/public/)?#', '', $path) ?? $path;
        }

        return self::DB_PREFIX.ltrim($path, '/');
    }

    /** Path relative to the public disk root (for Storage::disk('public')). */
    public static function diskRelative(?string $storedPath): ?string
    {
        if ($storedPath === null || $storedPath === '') {
            return null;
        }

        $path = ltrim(self::normalizeSlashes(trim($storedPath)), '/');

        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        if (str_starts_with($path, self::DB_PREFIX)) {
            return substr($path, strlen(self::DB_PREFIX));
        }

        if (str_starts_with($path, 'storage/app/public/')) {
            return substr($path, strlen('storage/app/public/'));
        }

        if (str_starts_with($path, 'storage/')) {
            return preg_replace('#^storage/(?:app/public/)?#', '', $path) ?? $path;
        }

        return $path;
    }

    public static function duplicate(?string $storedPath, string $directory): ?string
    {
        $relative = self::diskRelative($storedPath);
        if ($relative === null || $relative === '' || preg_match('#^https?://#i', $relative)) {
            return $storedPath;
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($relative)) {
            return $storedPath;
        }

        $extension = pathinfo($relative, PATHINFO_EXTENSION);
        $newRelative = trim($directory, '/').'/'.uniqid('copy_', true).($extension !== '' ? '.'.$extension : '');

        $disk->copy($relative, $newRelative);

        return self::forDatabase($newRelative);
    }

    public static function delete(?string $storedPath): void
    {
        $relative = self::diskRelative($storedPath);
        if ($relative === null || $relative === '' || preg_match('#^https?://#i', $relative)) {
            return;
        }

        Storage::disk('public')->delete($relative);
    }

    /**
     * Public URL segment under the site root (no leading/trailing slashes).
     * Hostinger: files are served at /storage/app/public/… not /storage/…
     * Local with artisan storage:link: set LMS_PUBLIC_STORAGE_URL_PREFIX=storage in .env
     */
    public static function publicUrlPrefix(): string
    {
        return trim((string) config('lms.public_storage_url_prefix', 'storage/app/public'), '/');
    }

    public static function url(?string $storedPath): ?string
    {
        $relative = self::diskRelative($storedPath);
        if ($relative === null || $relative === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $relative)) {
            return $relative;
        }

        return asset(self::publicUrlPrefix().'/'.ltrim($relative, '/'));
    }

    public static function absolutePath(?string $storedPath): ?string
    {
        $relative = self::diskRelative($storedPath);
        if ($relative === null || $relative === '' || preg_match('#^https?://#i', $relative)) {
            return null;
        }

        return storage_path('app/public/'.$relative);
    }

    private static function normalizeSlashes(string $path): string
    {
        return str_replace('\\', '/', $path);
    }
}
