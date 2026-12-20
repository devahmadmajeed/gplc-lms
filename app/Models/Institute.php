<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Institute extends Model
{
    protected $fillable = [
        'name',
        'code',
        'roll_number_prefix',
        'application_number_start',
        'app_timezone',
        'brand_display_name',
        'brand_header_logo_path',
        'brand_library_premier_logo_path',
        'brand_library_global_logo_path',
        'brand_landing_logo_path',
        'brand_landing_logo_width_px',
        'brand_landing_background_path',
        'brand_landing_background_blur_percent',
        'brand_landing_background_overlay_opacity_percent',
        'brand_offer_letter_email_background_path',
        'brand_offer_letter_logo_path',
        'brand_offer_letter_signature_path',
        'brand_attendance_sheet_logo_path',
        'brand_attendance_sheet_logo_right_path',
        'brand_receipt_logo_path',
        'brand_receipt_logo_right_path',
        'brand_receipt_stamp_path',
        'brand_challan_logo_path',
        'brand_challan_stamp_path',
        'brand_lms_qr_path',
        'brand_lms_qr_url',
        'brand_lms_qr_icon_path',
        'brand_whatsapp_channel_qr_path',
        'brand_whatsapp_channel_qr_url',
        'brand_whatsapp_channel_qr_icon_path',
        'brand_contact_phone',
        'brand_contact_website',
        'brand_contact_email',
        'interview_sheet_inter_total',
        'interview_sheet_english_i_total',
        'interview_sheet_english_ii_total',
        'interview_sheet_lat_total',
        'mid_term_pass_mark',
        'student_challan_due_mode',
        'student_challan_fixed_due_on',
        'dashboard_video_path',
        'dashboard_youtube_video_id',
        'tutorial_videos_json',
    ];

    protected $attributes = [
        'application_number_start' => 1000260011,
    ];

    protected function casts(): array
    {
        return [
            'tutorial_videos_json' => 'array',
            'mid_term_pass_mark' => 'decimal:2',
            'student_challan_fixed_due_on' => 'date',
            'application_number_start' => 'integer',
        ];
    }

    public function studentChallanDueIsFixed(): bool
    {
        return ($this->student_challan_due_mode ?? 'student_choice') === 'fixed'
            && $this->student_challan_fixed_due_on !== null;
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    public function academicYears(): HasMany
    {
        return $this->hasMany(AcademicYear::class);
    }

    public function academicLevels(): HasMany
    {
        return $this->hasMany(AcademicLevel::class);
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class);
    }

    public function examTypes(): HasMany
    {
        return $this->hasMany(ExamType::class);
    }

    public function feePackages(): HasMany
    {
        return $this->hasMany(FeePackage::class);
    }

    public function feeFunds(): HasMany
    {
        return $this->hasMany(FeeFund::class);
    }

    public function feeCharges(): HasMany
    {
        return $this->hasMany(FeeCharge::class);
    }

    public function feePayments(): HasMany
    {
        return $this->hasMany(FeePayment::class);
    }
}
