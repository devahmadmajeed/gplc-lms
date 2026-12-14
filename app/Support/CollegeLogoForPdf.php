<?php

namespace App\Support;

/**
 * Resolves a college logo file on disk for PDF embedding (settings upload, receipt folder, or challan).
 */
final class CollegeLogoForPdf
{
    public static function absolutePath(): ?string
    {
        return InstituteBranding::receiptLogoAbsolutePath();
    }

    public static function base64DataUrl(?string $absolutePath): ?string
    {
        if ($absolutePath === null || ! is_readable($absolutePath)) {
            return null;
        }
        $mime = @mime_content_type($absolutePath) ?: 'application/octet-stream';
        $raw = @file_get_contents($absolutePath);
        if ($raw === false) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode($raw);
    }
}
