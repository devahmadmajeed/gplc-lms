<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Support\ApplicationNumber;
use App\Support\InstituteBranding;
use App\Support\OfferLetterEmailBackground;
use App\Support\OfferLetterLogo;
use App\Support\OfferLetterSignature;
use App\Support\StoredPublicPath;
use App\Support\YoutubeVideo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsBrandingController extends Controller
{
    use ResolvesDefaultInstitute;

    public function edit(): View
    {
        $institute = $this->defaultInstitute();

        return view('lms.settings.index', [
            'institute' => $institute,
            'nextApplicationNumber' => ApplicationNumber::nextFor($institute),
            'offerLetterEmailBackgroundUrl' => OfferLetterEmailBackground::publicUrl($institute),
            'offerLetterLogoUrl' => OfferLetterLogo::publicUrl($institute),
            'offerLetterSignatureUrl' => OfferLetterSignature::publicUrl($institute),
            'receiptLogoUrl' => InstituteBranding::collegeReceiptPrintLogoAssetUrl(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $institute = $this->defaultInstitute();

        $validated = $request->validate([
            'brand_display_name' => ['nullable', 'string', 'max:255'],
            'roll_number_prefix' => ['nullable', 'string', 'max:32', 'regex:/^[A-Za-z0-9-]*$/'],
            'application_number_start' => ['nullable', 'integer', 'min:1', 'max:4294967295'],
            'app_timezone' => ['required', 'string', Rule::in(array_keys(config('lms.timezones', [])))],
            'header_logo' => ['nullable', 'image', 'max:4096'],
            'landing_logo' => ['nullable', 'image', 'max:8192'],
            'landing_logo_width_px' => ['nullable', 'integer', 'min:80', 'max:420'],
            'landing_background' => ['nullable', 'image', 'max:12288'],
            'landing_background_blur_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'landing_background_overlay_opacity_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'offer_letter_email_background' => ['nullable', 'image', 'max:12288'],
            'offer_letter_logo' => ['nullable', 'image', 'max:4096'],
            'offer_letter_signature' => ['nullable', 'image', 'max:4096'],
            'attendance_sheet_logo' => ['nullable', 'image', 'max:4096'],
            'attendance_sheet_logo_right' => ['nullable', 'image', 'max:4096'],
            'library_premier_logo' => ['nullable', 'image', 'max:4096'],
            'library_global_logo' => ['nullable', 'image', 'max:4096'],
            'receipt_logo' => ['nullable', 'image', 'max:4096'],
            'receipt_logo_right' => ['nullable', 'image', 'max:4096'],
            'receipt_stamp' => ['nullable', 'image', 'max:4096'],
            'challan_logo' => ['nullable', 'image', 'max:4096'],
            'challan_stamp' => ['nullable', 'image', 'max:4096'],
            'lms_qr' => ['nullable', 'image', 'max:4096'],
            'lms_qr_icon' => ['nullable', 'image', 'max:2048'],
            'lms_qr_url' => ['nullable', 'string', 'max:512', 'url'],
            'whatsapp_channel_qr' => ['nullable', 'image', 'max:4096'],
            'whatsapp_channel_qr_icon' => ['nullable', 'image', 'max:2048'],
            'whatsapp_channel_qr_url' => ['nullable', 'string', 'max:512', 'url'],
            'brand_contact_phone' => ['nullable', 'string', 'max:64'],
            'brand_contact_website' => ['nullable', 'string', 'max:255'],
            'brand_contact_email' => ['nullable', 'email', 'max:255'],
            'interview_sheet_inter_total' => ['nullable', 'string', 'max:16', 'regex:/^\d+$/'],
            'interview_sheet_english_i_total' => ['nullable', 'string', 'max:16', 'regex:/^\d+$/'],
            'interview_sheet_english_ii_total' => ['nullable', 'string', 'max:16', 'regex:/^\d+$/'],
            'interview_sheet_lat_total' => ['nullable', 'string', 'max:16', 'regex:/^\d+$/'],
            'dashboard_video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm', 'max:102400'],
            'dashboard_youtube_url' => ['nullable', 'string', 'max:512'],
        ]);

        $institute->brand_display_name = $validated['brand_display_name'] ?? null;
        $rollPrefix = trim((string) ($validated['roll_number_prefix'] ?? ''));
        $institute->roll_number_prefix = $rollPrefix !== '' ? strtoupper(rtrim($rollPrefix, '-')) : null;
        if (array_key_exists('application_number_start', $validated) && $validated['application_number_start'] !== null) {
            $institute->application_number_start = (int) $validated['application_number_start'];
        }
        if (Schema::hasColumn('institutes', 'app_timezone')) {
            $institute->app_timezone = $validated['app_timezone'];
        }

        if ($request->boolean('remove_header_logo')) {
            if (filled($institute->brand_header_logo_path)) {
                StoredPublicPath::delete($institute->brand_header_logo_path);
            }
            $institute->brand_header_logo_path = null;
        }
        if ($request->hasFile('header_logo')) {
            if (filled($institute->brand_header_logo_path)) {
                StoredPublicPath::delete($institute->brand_header_logo_path);
            }
            $institute->brand_header_logo_path = StoredPublicPath::store($request->file('header_logo'), 'institute-branding');
        }

        if ($request->boolean('remove_landing_logo')) {
            if (filled($institute->brand_landing_logo_path)) {
                StoredPublicPath::delete($institute->brand_landing_logo_path);
            }
            $institute->brand_landing_logo_path = null;
        }
        if ($request->hasFile('landing_logo')) {
            if (filled($institute->brand_landing_logo_path)) {
                StoredPublicPath::delete($institute->brand_landing_logo_path);
            }
            $institute->brand_landing_logo_path = StoredPublicPath::store($request->file('landing_logo'), 'institute-branding/landing');
        }
        if (array_key_exists('landing_logo_width_px', $validated) && filled($validated['landing_logo_width_px'] ?? null)) {
            $institute->brand_landing_logo_width_px = (int) $validated['landing_logo_width_px'];
        }
        if ($request->boolean('remove_landing_background')) {
            if (filled($institute->brand_landing_background_path)) {
                StoredPublicPath::delete($institute->brand_landing_background_path);
            }
            $institute->brand_landing_background_path = null;
        }
        if ($request->hasFile('landing_background')) {
            if (filled($institute->brand_landing_background_path)) {
                StoredPublicPath::delete($institute->brand_landing_background_path);
            }
            $institute->brand_landing_background_path = StoredPublicPath::store($request->file('landing_background'), 'institute-branding/landing');
        }
        if (array_key_exists('landing_background_blur_percent', $validated) && $validated['landing_background_blur_percent'] !== null) {
            $institute->brand_landing_background_blur_percent = (int) $validated['landing_background_blur_percent'];
        }
        if (array_key_exists('landing_background_overlay_opacity_percent', $validated) && $validated['landing_background_overlay_opacity_percent'] !== null) {
            $institute->brand_landing_background_overlay_opacity_percent = (int) $validated['landing_background_overlay_opacity_percent'];
        }
        if ($request->boolean('remove_offer_letter_email_background')) {
            if (filled($institute->brand_offer_letter_email_background_path)) {
                StoredPublicPath::delete($institute->brand_offer_letter_email_background_path);
            }
            $institute->brand_offer_letter_email_background_path = null;
        }
        if ($request->hasFile('offer_letter_email_background')) {
            if (filled($institute->brand_offer_letter_email_background_path)) {
                StoredPublicPath::delete($institute->brand_offer_letter_email_background_path);
            }
            $institute->brand_offer_letter_email_background_path = StoredPublicPath::store($request->file('offer_letter_email_background'), 'institute-branding/offer-letter-email');
        }
        $wantsOfferLetterLogoChange = $request->boolean('remove_offer_letter_logo') || $request->hasFile('offer_letter_logo');
        if ($wantsOfferLetterLogoChange && ! Schema::hasColumn('institutes', 'brand_offer_letter_logo_path')) {
            return redirect()
                ->route('settings.index')
                ->withInput()
                ->withErrors(['offer_letter_logo' => 'The offer letter GPLC icon cannot be saved until the database is updated. Run php artisan migrate, then upload the icon again.']);
        }
        if ($request->boolean('remove_offer_letter_logo')) {
            if (filled($institute->brand_offer_letter_logo_path)) {
                StoredPublicPath::delete($institute->brand_offer_letter_logo_path);
            }
            $institute->brand_offer_letter_logo_path = null;
        }
        if ($request->hasFile('offer_letter_logo')) {
            if (filled($institute->brand_offer_letter_logo_path)) {
                StoredPublicPath::delete($institute->brand_offer_letter_logo_path);
            }
            $institute->brand_offer_letter_logo_path = StoredPublicPath::store($request->file('offer_letter_logo'), OfferLetterLogo::DIRECTORY);
        }
        $wantsOfferLetterSignatureChange = $request->boolean('remove_offer_letter_signature') || $request->hasFile('offer_letter_signature');
        if ($wantsOfferLetterSignatureChange && ! Schema::hasColumn('institutes', 'brand_offer_letter_signature_path')) {
            return redirect()
                ->route('settings.index')
                ->withInput()
                ->withErrors(['offer_letter_signature' => 'The offer letter signature cannot be saved until the database is updated. Run php artisan migrate, then upload the signature again.']);
        }
        if ($request->boolean('remove_offer_letter_signature')) {
            if (filled($institute->brand_offer_letter_signature_path)) {
                StoredPublicPath::delete($institute->brand_offer_letter_signature_path);
            }
            $institute->brand_offer_letter_signature_path = null;
        }
        if ($request->hasFile('offer_letter_signature')) {
            if (filled($institute->brand_offer_letter_signature_path)) {
                StoredPublicPath::delete($institute->brand_offer_letter_signature_path);
            }
            $institute->brand_offer_letter_signature_path = StoredPublicPath::store($request->file('offer_letter_signature'), OfferLetterSignature::DIRECTORY);
        }

        if ($request->boolean('remove_attendance_sheet_logo')) {
            if (filled($institute->brand_attendance_sheet_logo_path)) {
                StoredPublicPath::delete($institute->brand_attendance_sheet_logo_path);
            }
            $institute->brand_attendance_sheet_logo_path = null;
        }
        if ($request->hasFile('attendance_sheet_logo')) {
            if (filled($institute->brand_attendance_sheet_logo_path)) {
                StoredPublicPath::delete($institute->brand_attendance_sheet_logo_path);
            }
            $institute->brand_attendance_sheet_logo_path = StoredPublicPath::store($request->file('attendance_sheet_logo'), 'institute-branding');
        }

        if ($request->boolean('remove_attendance_sheet_logo_right')) {
            if (filled($institute->brand_attendance_sheet_logo_right_path)) {
                StoredPublicPath::delete($institute->brand_attendance_sheet_logo_right_path);
            }
            $institute->brand_attendance_sheet_logo_right_path = null;
        }
        if ($request->hasFile('attendance_sheet_logo_right')) {
            if (filled($institute->brand_attendance_sheet_logo_right_path)) {
                StoredPublicPath::delete($institute->brand_attendance_sheet_logo_right_path);
            }
            $institute->brand_attendance_sheet_logo_right_path = StoredPublicPath::store($request->file('attendance_sheet_logo_right'), 'institute-branding');
        }

        if ($request->boolean('remove_library_premier_logo')) {
            if (filled($institute->brand_library_premier_logo_path)) {
                StoredPublicPath::delete($institute->brand_library_premier_logo_path);
            }
            $institute->brand_library_premier_logo_path = null;
        }
        if ($request->hasFile('library_premier_logo')) {
            if (filled($institute->brand_library_premier_logo_path)) {
                StoredPublicPath::delete($institute->brand_library_premier_logo_path);
            }
            $institute->brand_library_premier_logo_path = StoredPublicPath::store($request->file('library_premier_logo'), 'institute-branding');
        }

        if ($request->boolean('remove_library_global_logo')) {
            if (filled($institute->brand_library_global_logo_path)) {
                StoredPublicPath::delete($institute->brand_library_global_logo_path);
            }
            $institute->brand_library_global_logo_path = null;
        }
        if ($request->hasFile('library_global_logo')) {
            if (filled($institute->brand_library_global_logo_path)) {
                StoredPublicPath::delete($institute->brand_library_global_logo_path);
            }
            $institute->brand_library_global_logo_path = StoredPublicPath::store($request->file('library_global_logo'), 'institute-branding');
        }

        if ($request->boolean('remove_receipt_logo')) {
            if (filled($institute->brand_receipt_logo_path)) {
                StoredPublicPath::delete($institute->brand_receipt_logo_path);
            }
            $institute->brand_receipt_logo_path = null;
        }
        if ($request->hasFile('receipt_logo')) {
            if (filled($institute->brand_receipt_logo_path)) {
                StoredPublicPath::delete($institute->brand_receipt_logo_path);
            }
            $institute->brand_receipt_logo_path = StoredPublicPath::store($request->file('receipt_logo'), 'institute-branding');
        }

        if ($request->boolean('remove_receipt_logo_right')) {
            if (filled($institute->brand_receipt_logo_right_path)) {
                StoredPublicPath::delete($institute->brand_receipt_logo_right_path);
            }
            $institute->brand_receipt_logo_right_path = null;
        }
        if ($request->hasFile('receipt_logo_right')) {
            if (filled($institute->brand_receipt_logo_right_path)) {
                StoredPublicPath::delete($institute->brand_receipt_logo_right_path);
            }
            $institute->brand_receipt_logo_right_path = StoredPublicPath::store($request->file('receipt_logo_right'), 'institute-branding');
        }

        if ($request->boolean('remove_receipt_stamp')) {
            if (filled($institute->brand_receipt_stamp_path)) {
                StoredPublicPath::delete($institute->brand_receipt_stamp_path);
            }
            $institute->brand_receipt_stamp_path = null;
        }
        if ($request->hasFile('receipt_stamp')) {
            if (filled($institute->brand_receipt_stamp_path)) {
                StoredPublicPath::delete($institute->brand_receipt_stamp_path);
            }
            $institute->brand_receipt_stamp_path = StoredPublicPath::store($request->file('receipt_stamp'), 'institute-branding');
        }

        if ($request->boolean('remove_challan_logo')) {
            if (filled($institute->brand_challan_logo_path)) {
                StoredPublicPath::delete($institute->brand_challan_logo_path);
            }
            $institute->brand_challan_logo_path = null;
        }
        if ($request->hasFile('challan_logo')) {
            if (filled($institute->brand_challan_logo_path)) {
                StoredPublicPath::delete($institute->brand_challan_logo_path);
            }
            $institute->brand_challan_logo_path = StoredPublicPath::store($request->file('challan_logo'), 'institute-branding');
        }

        if ($request->boolean('remove_challan_stamp')) {
            if (filled($institute->brand_challan_stamp_path)) {
                StoredPublicPath::delete($institute->brand_challan_stamp_path);
            }
            $institute->brand_challan_stamp_path = null;
        }
        if ($request->hasFile('challan_stamp')) {
            if (filled($institute->brand_challan_stamp_path)) {
                StoredPublicPath::delete($institute->brand_challan_stamp_path);
            }
            $institute->brand_challan_stamp_path = StoredPublicPath::store($request->file('challan_stamp'), 'institute-branding');
        }

        if ($request->boolean('remove_lms_qr')) {
            if (filled($institute->brand_lms_qr_path)) {
                StoredPublicPath::delete($institute->brand_lms_qr_path);
            }
            $institute->brand_lms_qr_path = null;
        }
        if ($request->hasFile('lms_qr')) {
            if (filled($institute->brand_lms_qr_path)) {
                StoredPublicPath::delete($institute->brand_lms_qr_path);
            }
            $institute->brand_lms_qr_path = StoredPublicPath::store($request->file('lms_qr'), 'institute-branding/enrollment-slip');
        }

        if ($request->boolean('remove_lms_qr_icon')) {
            if (filled($institute->brand_lms_qr_icon_path)) {
                StoredPublicPath::delete($institute->brand_lms_qr_icon_path);
            }
            $institute->brand_lms_qr_icon_path = null;
        }
        if ($request->hasFile('lms_qr_icon')) {
            if (filled($institute->brand_lms_qr_icon_path)) {
                StoredPublicPath::delete($institute->brand_lms_qr_icon_path);
            }
            $institute->brand_lms_qr_icon_path = StoredPublicPath::store($request->file('lms_qr_icon'), 'institute-branding/enrollment-slip/icons');
        }

        $institute->brand_lms_qr_url = filled($validated['lms_qr_url'] ?? null)
            ? trim((string) $validated['lms_qr_url'])
            : null;

        if ($request->boolean('remove_whatsapp_channel_qr')) {
            if (filled($institute->brand_whatsapp_channel_qr_path)) {
                StoredPublicPath::delete($institute->brand_whatsapp_channel_qr_path);
            }
            $institute->brand_whatsapp_channel_qr_path = null;
        }
        if ($request->hasFile('whatsapp_channel_qr')) {
            if (filled($institute->brand_whatsapp_channel_qr_path)) {
                StoredPublicPath::delete($institute->brand_whatsapp_channel_qr_path);
            }
            $institute->brand_whatsapp_channel_qr_path = StoredPublicPath::store($request->file('whatsapp_channel_qr'), 'institute-branding/enrollment-slip');
        }

        if ($request->boolean('remove_whatsapp_channel_qr_icon')) {
            if (filled($institute->brand_whatsapp_channel_qr_icon_path)) {
                StoredPublicPath::delete($institute->brand_whatsapp_channel_qr_icon_path);
            }
            $institute->brand_whatsapp_channel_qr_icon_path = null;
        }
        if ($request->hasFile('whatsapp_channel_qr_icon')) {
            if (filled($institute->brand_whatsapp_channel_qr_icon_path)) {
                StoredPublicPath::delete($institute->brand_whatsapp_channel_qr_icon_path);
            }
            $institute->brand_whatsapp_channel_qr_icon_path = StoredPublicPath::store($request->file('whatsapp_channel_qr_icon'), 'institute-branding/enrollment-slip/icons');
        }

        $institute->brand_whatsapp_channel_qr_url = filled($validated['whatsapp_channel_qr_url'] ?? null)
            ? trim((string) $validated['whatsapp_channel_qr_url'])
            : null;

        $institute->brand_contact_phone = filled($validated['brand_contact_phone'] ?? null)
            ? trim((string) $validated['brand_contact_phone'])
            : null;
        $institute->brand_contact_website = filled($validated['brand_contact_website'] ?? null)
            ? trim((string) $validated['brand_contact_website'])
            : null;
        $institute->brand_contact_email = filled($validated['brand_contact_email'] ?? null)
            ? trim((string) $validated['brand_contact_email'])
            : null;

        foreach ([
            'interview_sheet_inter_total',
            'interview_sheet_english_i_total',
            'interview_sheet_english_ii_total',
            'interview_sheet_lat_total',
        ] as $totalField) {
            $institute->{$totalField} = filled($validated[$totalField] ?? null)
                ? trim((string) $validated[$totalField])
                : null;
        }

        if ($request->boolean('remove_dashboard_video')) {
            if (filled($institute->dashboard_video_path)) {
                StoredPublicPath::delete($institute->dashboard_video_path);
            }
            $institute->dashboard_video_path = null;
        }
        if ($request->hasFile('dashboard_video')) {
            if (filled($institute->dashboard_video_path)) {
                StoredPublicPath::delete($institute->dashboard_video_path);
            }
            $institute->dashboard_video_path = StoredPublicPath::store($request->file('dashboard_video'), 'institute-branding/dashboard-video');
        }

        if ($request->boolean('remove_dashboard_youtube')) {
            $institute->dashboard_youtube_video_id = null;
        } else {
            $youtubeInput = trim((string) ($validated['dashboard_youtube_url'] ?? ''));
            if ($youtubeInput !== '') {
                $videoId = YoutubeVideo::parseId($youtubeInput);
                if ($videoId === null) {
                    return redirect()
                        ->route('settings.index')
                        ->withInput()
                        ->withErrors(['dashboard_youtube_url' => 'Enter a valid YouTube link (watch, youtu.be, embed, or shorts URL).']);
                }
                $institute->dashboard_youtube_video_id = $videoId;
            }
        }

        $institute->save();

        return redirect()
            ->route('settings.index')
            ->with('status', 'Branding and LMS name saved.');
    }
}
