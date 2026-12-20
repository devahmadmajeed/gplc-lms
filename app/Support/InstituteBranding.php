<?php

namespace App\Support;

use App\Models\Institute;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Public-facing LMS name and logo URLs for the default institute.
 * Receipt and bank-challan artwork are separate (settings uploads + distinct fallbacks).
 */
final class InstituteBranding
{
    public static function institute(): ?Institute
    {
        return once(function (): ?Institute {
            try {
                if (! self::hasInstitutesTable()) {
                    return null;
                }

                return Institute::query()->first();
            } catch (\Throwable) {
                return null;
            }
        });
    }

    private static function hasInstitutesTable(): bool
    {
        return once(static fn (): bool => Schema::hasTable('institutes'));
    }

    /**
     * Roll display prefix with trailing hyphen (e.g. PLC-). Empty when unset and no fallback.
     */
    public static function rollNumberPrefix(): string
    {
        $i = self::institute();
        if ($i !== null && filled($i->roll_number_prefix)) {
            return self::formatRollPrefix((string) $i->roll_number_prefix);
        }

        if ($i !== null && filled($i->code)) {
            return self::formatRollPrefix((string) $i->code);
        }

        $fromConfig = trim((string) config('lms.roll_prefix', 'PLC'));

        return self::formatRollPrefix($fromConfig);
    }

    /** Prefix without trailing hyphen, for settings field display (e.g. PLC). */
    public static function rollNumberPrefixBare(): string
    {
        return rtrim(self::rollNumberPrefix(), '-');
    }

    private static function formatRollPrefix(string $raw): string
    {
        $core = strtoupper(trim(rtrim(trim($raw), '-')));

        return $core === '' ? '' : $core.'-';
    }

    public static function dashboardYoutubeVideoId(): ?string
    {
        try {
            if (! Schema::hasColumn('institutes', 'dashboard_youtube_video_id')) {
                return null;
            }
        } catch (\Throwable) {
            return null;
        }

        $i = self::institute();

        return ($i !== null && filled($i->dashboard_youtube_video_id))
            ? (string) $i->dashboard_youtube_video_id
            : null;
    }

    /** Featured dashboard embed (YouTube). Autoplay requires mute in most browsers. */
    public static function dashboardYoutubeEmbedUrl(): ?string
    {
        $id = self::dashboardYoutubeVideoId();
        if ($id === null) {
            return null;
        }

        return YoutubeVideo::embedUrl($id, [
            'autoplay' => 1,
            'mute' => 1,
            'rel' => 0,
        ]);
    }

    public static function dashboardVideoUrl(): ?string
    {
        if (self::dashboardYoutubeVideoId() !== null) {
            return null;
        }

        $i = self::institute();
        if ($i !== null && filled($i->dashboard_video_path)) {
            return StoredPublicPath::url($i->dashboard_video_path);
        }

        return null;
    }

    /**
     * @return list<array{video_id: string, url: string, title: string, thumbnail_url: string, embed_url: string}>
     */
    public static function tutorialVideos(): array
    {
        $i = self::institute();
        if ($i === null) {
            return [];
        }

        $rows = $i->tutorial_videos_json;
        if (! is_array($rows)) {
            return [];
        }

        return YoutubeVideo::normalizeTutorialRows($rows);
    }

    /** Attendance sheet print — top-left logo. */
    public static function attendanceSheetLogoAbsolutePath(): ?string
    {
        return self::attendanceSheetLogoLeftAbsolutePath();
    }

    public static function attendanceSheetLogoLeftAbsolutePath(): ?string
    {
        $i = self::institute();
        if ($i !== null && filled($i->brand_attendance_sheet_logo_path)) {
            $abs = StoredPublicPath::absolutePath($i->brand_attendance_sheet_logo_path);
            if ($abs !== null && is_file($abs)) {
                return $abs;
            }
        }

        if ($i !== null && filled($i->brand_header_logo_path)) {
            $abs = StoredPublicPath::absolutePath($i->brand_header_logo_path);
            if ($abs !== null && is_file($abs)) {
                return $abs;
            }
        }

        return self::receiptLogoAbsolutePath();
    }

    /** Attendance sheet print — top-right logo (settings upload only). */
    public static function attendanceSheetLogoRightAbsolutePath(): ?string
    {
        $i = self::institute();
        if ($i !== null && filled($i->brand_attendance_sheet_logo_right_path)) {
            $abs = StoredPublicPath::absolutePath($i->brand_attendance_sheet_logo_right_path);
            if ($abs !== null && is_file($abs)) {
                return $abs;
            }
        }

        return null;
    }

    public static function attendanceSheetLogoAssetUrl(): ?string
    {
        return self::attendanceSheetLogoLeftAssetUrl();
    }

    public static function attendanceSheetLogoLeftAssetUrl(): ?string
    {
        $i = self::institute();
        if ($i !== null && filled($i->brand_attendance_sheet_logo_path)) {
            $abs = StoredPublicPath::absolutePath($i->brand_attendance_sheet_logo_path);
            if ($abs !== null && is_file($abs)) {
                return StoredPublicPath::url($i->brand_attendance_sheet_logo_path);
            }
        }
        if ($i !== null && filled($i->brand_header_logo_path)) {
            $abs = StoredPublicPath::absolutePath($i->brand_header_logo_path);
            if ($abs !== null && is_file($abs)) {
                return StoredPublicPath::url($i->brand_header_logo_path);
            }
        }

        return self::headerLogoAssetUrl();
    }

    public static function attendanceSheetLogoRightAssetUrl(): ?string
    {
        $i = self::institute();
        if ($i !== null && filled($i->brand_attendance_sheet_logo_right_path)) {
            $abs = StoredPublicPath::absolutePath($i->brand_attendance_sheet_logo_right_path);
            if ($abs !== null && is_file($abs)) {
                return StoredPublicPath::url($i->brand_attendance_sheet_logo_right_path);
            }
        }

        return null;
    }

    /**
     * @return array{
     *     logo_url: ?string,
     *     logo_width_px: int,
     *     background_url: ?string,
     *     blur_percent: int,
     *     overlay_opacity_percent: int
     * }
     */
    public static function landingPage(): array
    {
        $i = self::institute();
        $logoPath = ($i !== null && filled($i->brand_landing_logo_path))
            ? $i->brand_landing_logo_path
            : ($i?->brand_header_logo_path);

        $logoUrl = null;
        if (filled($logoPath)) {
            $abs = StoredPublicPath::absolutePath((string) $logoPath);
            if ($abs !== null && is_file($abs)) {
                $logoUrl = StoredPublicPath::url((string) $logoPath);
            }
        }
        if ($logoUrl === null) {
            $logoUrl = self::headerLogoAssetUrl();
        }

        $backgroundUrl = null;
        if ($i !== null && filled($i->brand_landing_background_path)) {
            $abs = StoredPublicPath::absolutePath($i->brand_landing_background_path);
            if ($abs !== null && is_file($abs)) {
                $backgroundUrl = StoredPublicPath::url($i->brand_landing_background_path);
            }
        }

        $width = (int) ($i->brand_landing_logo_width_px ?? 180);
        $width = max(80, min(420, $width));

        $blur = (int) ($i->brand_landing_background_blur_percent ?? 12);
        $blur = max(0, min(100, $blur));

        $overlay = (int) ($i->brand_landing_background_overlay_opacity_percent ?? 50);
        $overlay = max(0, min(100, $overlay));

        return [
            'logo_url' => $logoUrl,
            'logo_width_px' => $width,
            'background_url' => $backgroundUrl,
            'blur_percent' => $blur,
            'overlay_opacity_percent' => $overlay,
        ];
    }

    public static function headerLogoAssetUrl(): ?string
    {
        $i = self::institute();
        if ($i !== null && filled($i->brand_header_logo_path)) {
            $abs = StoredPublicPath::absolutePath($i->brand_header_logo_path);
            if ($abs !== null && is_file($abs)) {
                return StoredPublicPath::url($i->brand_header_logo_path);
            }
        }

        return self::legacyReceiptFolderFirstAssetUrl();
    }

    /** Fee receipt / ledger — top-left logo. */
    public static function receiptLogoLeftAssetUrl(): ?string
    {
        return self::receiptLogoAssetUrl();
    }

    /**
     * Printed college fee receipt logo and watermark.
     * Uses the institute settings upload when the file exists, otherwise the default GPLC crest.
     */
    public static function collegeReceiptPrintLogoAssetUrl(): string
    {
        $storedUrl = self::storedReceiptLogoUrlIfPresent();

        return $storedUrl ?? asset('images/receipt/gplc-crest.png');
    }

    /** Fee receipt — top-right logo (settings upload only; no legacy folder fallback). */
    public static function receiptLogoRightAssetUrl(): ?string
    {
        $i = self::institute();
        if ($i !== null && filled($i->brand_receipt_logo_right_path)) {
            $abs = StoredPublicPath::absolutePath($i->brand_receipt_logo_right_path);
            if ($abs !== null && is_file($abs)) {
                return StoredPublicPath::url($i->brand_receipt_logo_right_path);
            }
        }

        return null;
    }

    /** Fee receipts, receipt print, fee ledger print — not bank challans. */
    public static function receiptLogoAssetUrl(): ?string
    {
        $i = self::institute();
        if ($i !== null && filled($i->brand_receipt_logo_path)) {
            $abs = StoredPublicPath::absolutePath($i->brand_receipt_logo_path);
            if ($abs !== null && is_file($abs)) {
                return StoredPublicPath::url($i->brand_receipt_logo_path);
            }
        }

        return self::legacyReceiptFolderFirstAssetUrl();
    }

    private static function storedReceiptLogoUrlIfPresent(): ?string
    {
        $i = self::institute();
        if ($i === null || ! filled($i->brand_receipt_logo_path)) {
            return null;
        }

        $relative = StoredPublicPath::diskRelative($i->brand_receipt_logo_path);
        if ($relative === null || $relative === '' || preg_match('#^https?://#i', $relative)) {
            return null;
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($relative)) {
            return null;
        }

        $absolute = $disk->path($relative);
        if (! is_readable($absolute)) {
            return null;
        }

        return StoredPublicPath::url($i->brand_receipt_logo_path);
    }

    /** Printed / on-screen receipts only — not challan stamp. */
    public static function receiptStampAssetUrl(): ?string
    {
        $i = self::institute();
        if ($i !== null && filled($i->brand_receipt_stamp_path)) {
            $abs = StoredPublicPath::absolutePath($i->brand_receipt_stamp_path);
            if ($abs !== null && is_file($abs)) {
                return StoredPublicPath::url($i->brand_receipt_stamp_path);
            }
        }

        return self::legacyRecieptStampFolderFirstAssetUrl();
    }

    /** Absolute path for PDFs / exports (receipt branding + receipt-logo folder only). */
    public static function receiptLogoAbsolutePath(): ?string
    {
        $i = self::institute();
        if ($i !== null && filled($i->brand_receipt_logo_path)) {
            $abs = StoredPublicPath::absolutePath($i->brand_receipt_logo_path);
            if ($abs !== null && is_file($abs)) {
                return $abs;
            }
        }

        $folder = public_path('images/reciept-logo');
        if (is_dir($folder)) {
            $files = glob($folder.'/*.{png,jpg,jpeg,svg,webp}', GLOB_BRACE) ?: [];
            if ($files !== []) {
                return $files[0];
            }
        }

        return null;
    }

    /**
     * Absolute path for bank challan logo (PDF embedding). Prefers raster over SVG.
     */
    public static function challanSheetLogoAbsolutePath(): ?string
    {
        $i = self::institute();
        if ($i !== null && filled($i->brand_challan_logo_path)) {
            $abs = StoredPublicPath::absolutePath($i->brand_challan_logo_path);
            if ($abs !== null && is_file($abs)) {
                return $abs;
            }
        }

        $fromConfig = trim((string) config('lms.challan_logo', ''));
        if ($fromConfig !== '' && is_file(public_path($fromConfig))) {
            return public_path($fromConfig);
        }

        foreach (['college-logo', 'logo', 'challan-logo', 'default-logo'] as $basename) {
            foreach (['.png', '.PNG', '.jpg', '.JPG', '.jpeg', '.JPEG', '.webp', '.WEBP', '.svg', '.SVG'] as $ext) {
                $relative = 'images/challan/'.$basename.$ext;
                if (is_file(public_path($relative))) {
                    return public_path($relative);
                }
            }
        }

        return null;
    }

    /**
     * Absolute path for bank challan stamp (PDF embedding). Prefers raster over SVG.
     */
    public static function challanSheetStampAbsolutePath(): ?string
    {
        $i = self::institute();
        if ($i !== null && filled($i->brand_challan_stamp_path)) {
            $abs = StoredPublicPath::absolutePath($i->brand_challan_stamp_path);
            if ($abs !== null && is_file($abs)) {
                return $abs;
            }
        }

        $fromConfig = trim((string) config('lms.challan_stamp', ''));
        if ($fromConfig !== '' && is_file(public_path($fromConfig))) {
            return public_path($fromConfig);
        }

        foreach (['college-stamp', 'stamp', 'challan-stamp', 'default-stamp'] as $basename) {
            foreach (['.png', '.PNG', '.jpg', '.JPG', '.jpeg', '.JPEG', '.webp', '.WEBP', '.svg', '.SVG'] as $ext) {
                $relative = 'images/challan/'.$basename.$ext;
                if (is_file(public_path($relative))) {
                    return public_path($relative);
                }
            }
        }

        return null;
    }

    /**
     * Logo URL for bank challan sheets only (never uses receipt-logo or receipt upload).
     */
    public static function challanSheetLogoUrl(): string
    {
        $abs = self::challanSheetLogoAbsolutePath();
        if ($abs !== null) {
            $i = self::institute();
            if ($i !== null && filled($i->brand_challan_logo_path)) {
                $storedAbs = StoredPublicPath::absolutePath($i->brand_challan_logo_path);
                if ($storedAbs !== null && $storedAbs === $abs) {
                    return StoredPublicPath::url($i->brand_challan_logo_path) ?? asset('images/challan/default-logo.svg');
                }
            }

            $publicRoot = realpath(public_path()) ?: public_path();
            $realAbs = realpath($abs) ?: $abs;
            if (str_starts_with($realAbs, $publicRoot)) {
                $relative = ltrim(str_replace('\\', '/', substr($realAbs, strlen($publicRoot))), '/');

                return asset($relative);
            }
        }

        return asset('images/challan/default-logo.svg');
    }

    /**
     * Stamp URL for bank challan sheets only (never uses receipt stamp upload).
     */
    public static function challanSheetStampUrl(): string
    {
        $abs = self::challanSheetStampAbsolutePath();
        if ($abs !== null) {
            $i = self::institute();
            if ($i !== null && filled($i->brand_challan_stamp_path)) {
                $storedAbs = StoredPublicPath::absolutePath($i->brand_challan_stamp_path);
                if ($storedAbs !== null && $storedAbs === $abs) {
                    return StoredPublicPath::url($i->brand_challan_stamp_path) ?? asset('images/challan/default-stamp.svg');
                }
            }

            $publicRoot = realpath(public_path()) ?: public_path();
            $realAbs = realpath($abs) ?: $abs;
            if (str_starts_with($realAbs, $publicRoot)) {
                $relative = ltrim(str_replace('\\', '/', substr($realAbs, strlen($publicRoot))), '/');

                return asset($relative);
            }
        }

        return asset('images/challan/default-stamp.svg');
    }

    private static function legacyReceiptFolderFirstAssetUrl(): ?string
    {
        $folder = public_path('images/reciept-logo');
        if (! is_dir($folder)) {
            return null;
        }
        $files = glob($folder.'/*.{png,jpg,jpeg,svg,webp}', GLOB_BRACE) ?: [];

        return isset($files[0]) ? asset('images/reciept-logo/'.basename($files[0])) : null;
    }

    private static function legacyRecieptStampFolderFirstAssetUrl(): ?string
    {
        $folder = public_path('images/reciept-stamp');
        if (! is_dir($folder)) {
            return null;
        }
        $files = glob($folder.'/*.{png,jpg,jpeg,svg,webp}', GLOB_BRACE) ?: [];

        return isset($files[0]) ? asset('images/reciept-stamp/'.basename($files[0])) : null;
    }

    /** Enrollment slip / receipt footer — phone, website, email. */
    public static function printContactFooter(): array
    {
        $i = self::institute();

        $phone = filled($i?->brand_contact_phone)
            ? trim((string) $i->brand_contact_phone)
            : '+92 333 8133 800';

        $websiteRaw = filled($i?->brand_contact_website)
            ? trim((string) $i->brand_contact_website)
            : 'plcg.edu.pk';

        $email = filled($i?->brand_contact_email)
            ? trim((string) $i->brand_contact_email)
            : 'info@plcg.edu.pk';

        $websiteUrl = $websiteRaw;
        if ($websiteUrl !== '' && ! preg_match('#^https?://#i', $websiteUrl)) {
            $websiteUrl = 'https://'.$websiteUrl;
        }

        $websiteLabel = preg_replace('#^https?://#i', '', $websiteRaw) ?? $websiteRaw;
        $websiteLabel = rtrim($websiteLabel, '/');

        return [
            'phone' => $phone,
            'website_label' => $websiteLabel,
            'website_url' => $websiteUrl,
            'email' => $email,
        ];
    }

    /** @return array{inter: ?string, english_i: ?string, english_ii: ?string, lat: ?string} */
    public static function interviewSheetTotals(): array
    {
        $i = self::institute();

        return [
            'inter' => self::interviewSheetTotalValue($i?->interview_sheet_inter_total ?? null),
            'english_i' => self::interviewSheetTotalValue($i?->interview_sheet_english_i_total ?? null),
            'english_ii' => self::interviewSheetTotalValue($i?->interview_sheet_english_ii_total ?? null),
            'lat' => self::interviewSheetTotalValue($i?->interview_sheet_lat_total ?? null),
        ];
    }

    public static function interviewSheetColumnLabel(string $subject, ?string $total): string
    {
        if (strcasecmp($subject, 'Inter') === 0) {
            return $subject;
        }

        $total = self::interviewSheetTotalValue($total);

        return $total !== null ? "{$subject} ({$total})" : $subject;
    }

    public static function interviewSheetMarksPlaceholder(?string $total, bool $includeConfiguredTotal = true): string
    {
        if (! $includeConfiguredTotal) {
            return 'e.g. 850 or 70/2000';
        }

        $total = self::interviewSheetTotalValue($total);

        return $total !== null
            ? "e.g. 850 or 850/{$total}"
            : 'e.g. 850 or 70/200';
    }

    private static function interviewSheetTotalValue(mixed $value): ?string
    {
        if (! filled($value)) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }

    public static function lmsQrAbsolutePath(): ?string
    {
        return self::storedImageAbsolutePath('brand_lms_qr_path');
    }

    public static function lmsQrIconAbsolutePath(): ?string
    {
        return self::storedImageAbsolutePath('brand_lms_qr_icon_path');
    }

    public static function whatsappChannelQrAbsolutePath(): ?string
    {
        return self::storedImageAbsolutePath('brand_whatsapp_channel_qr_path');
    }

    public static function whatsappChannelQrIconAbsolutePath(): ?string
    {
        return self::storedImageAbsolutePath('brand_whatsapp_channel_qr_icon_path');
    }

    public static function enrollmentSlipLmsQrDataUrl(): ?string
    {
        $i = self::institute();
        $url = filled($i?->brand_lms_qr_url) ? trim((string) $i->brand_lms_qr_url) : null;
        if ($url !== null && $url !== '') {
            return EnrollmentSlipQrCode::dataUrlFromLink($url, self::lmsQrIconAbsolutePath());
        }

        return CollegeLogoForPdf::base64DataUrl(self::lmsQrAbsolutePath());
    }

    public static function enrollmentSlipWhatsappQrDataUrl(): ?string
    {
        $i = self::institute();
        $url = filled($i?->brand_whatsapp_channel_qr_url) ? trim((string) $i->brand_whatsapp_channel_qr_url) : null;
        if ($url !== null && $url !== '') {
            return EnrollmentSlipQrCode::dataUrlFromLink($url, self::whatsappChannelQrIconAbsolutePath());
        }

        return CollegeLogoForPdf::base64DataUrl(self::whatsappChannelQrAbsolutePath());
    }

    /** @deprecated Use enrollmentSlipLmsQrDataUrl() */
    public static function lmsQrAssetUrl(): ?string
    {
        return self::storedImageAssetUrl('brand_lms_qr_path');
    }

    /** @deprecated Use enrollmentSlipWhatsappQrDataUrl() */
    public static function whatsappChannelQrAssetUrl(): ?string
    {
        return self::storedImageAssetUrl('brand_whatsapp_channel_qr_path');
    }

    private static function storedImageAbsolutePath(string $column): ?string
    {
        $i = self::institute();
        if ($i === null || ! filled($i->{$column} ?? null)) {
            return null;
        }

        $abs = StoredPublicPath::absolutePath((string) $i->{$column});
        if ($abs !== null && is_file($abs)) {
            return $abs;
        }

        return null;
    }

    private static function storedImageAssetUrl(string $column): ?string
    {
        $i = self::institute();
        if ($i === null || ! filled($i->{$column} ?? null)) {
            return null;
        }

        $path = (string) $i->{$column};
        $abs = StoredPublicPath::absolutePath($path);
        if ($abs !== null && is_file($abs)) {
            return StoredPublicPath::url($path);
        }

        return null;
    }
}
