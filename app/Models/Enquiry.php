<?php

namespace App\Models;

use App\Support\ApplicationNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Enquiry extends Model
{
    public const STATUS_NEW = 'new';

    public const STATUS_CONTACTED = 'contacted';

    public const STATUS_VISIT = 'visit_scheduled';

    public const STATUS_CONVERTED = 'converted';

    public const STATUS_LOST = 'lost';

    public const TRACK_INCOMPLETE = 'incomplete';

    public const TRACK_COMPLETED = 'completed';

    public const TRACK_WAITING_RESULT = 'waiting_for_result';

    protected $fillable = [
        'institute_id',
        'application_number',
        'child_name',
        'father_name',
        'date_of_birth',
        'mobile',
        'email',
        'status',
        'notes',
        'matric_status',
        'inter_status',
        'lat_status',
        'inter_marks_total',
        'english_i_marks_total',
        'english_ii_marks_total',
        'lat_marks_total',
        'father_occupation',
        'converted_student_id',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Enquiry $enquiry): void {
            if (filled($enquiry->application_number) || ! $enquiry->institute_id) {
                return;
            }

            $enquiry->application_number = ApplicationNumber::allocate((int) $enquiry->institute_id);
        });
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function convertedStudent(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'converted_student_id');
    }

    public function interviewSessionEntries(): HasMany
    {
        return $this->hasMany(InterviewSessionEntry::class);
    }

    public function challans(): HasMany
    {
        return $this->hasMany(EnquiryChallan::class);
    }

    public function latestInterviewSessionEntry(): ?InterviewSessionEntry
    {
        return InterviewSessionEntry::query()
            ->select('interview_session_entries.*')
            ->join('interview_sessions', 'interview_sessions.id', '=', 'interview_session_entries.interview_session_id')
            ->where('interview_session_entries.enquiry_id', $this->id)
            ->orderByDesc('interview_sessions.interviewed_on')
            ->orderByDesc('interview_session_entries.id')
            ->first();
    }

    public function isRecommendedForAdmission(): bool
    {
        if ($this->status === self::STATUS_CONVERTED) {
            return false;
        }

        $entry = $this->latestInterviewSessionEntry();

        return $entry !== null
            && $entry->comment_status === InterviewSessionEntry::COMMENT_RECOMMENDED;
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_NEW => 'New',
            self::STATUS_CONTACTED => 'Contacted',
            self::STATUS_VISIT => 'Visit scheduled',
            self::STATUS_CONVERTED => 'Converted',
            self::STATUS_LOST => 'Lost',
        ];
    }

    /** Status options for Matric / Inter / LAT on the enquiry record. */
    public static function academicTrackStatusLabels(): array
    {
        return [
            self::TRACK_INCOMPLETE => 'Incomplete',
            self::TRACK_COMPLETED => 'Completed',
            self::TRACK_WAITING_RESULT => 'Waiting for result',
        ];
    }
}
