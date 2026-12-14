<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InterviewSessionEntry extends Model
{
    public const COMMENT_RECOMMENDED = 'recommended';

    public const COMMENT_NOT_RECOMMENDED = 'not_recommended';

    public const COMMENT_ABSENT = 'absent';

    public const COMMENT_PENDING = 'pending';

    public const COMMENT_RESULT_WAITING = 'result_waiting';

    public const COMMENT_RE_INTERVIEW = 're_interview';

    public const COMMENT_OTHER = 'other';

    protected $fillable = [
        'interview_session_id',
        'enquiry_id',
        'sort_order',
        'inter_marks',
        'english_i_marks',
        'english_ii_marks',
        'lat_marks',
        'father_occupation',
        'comment_status',
        'comment_other',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(InterviewSession::class, 'interview_session_id');
    }

    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class);
    }

    /** @return array<string, string> */
    public static function commentStatusLabels(): array
    {
        return [
            self::COMMENT_RECOMMENDED => 'Recommended',
            self::COMMENT_NOT_RECOMMENDED => 'Not Recommended',
            self::COMMENT_ABSENT => 'Absent',
            self::COMMENT_PENDING => 'Pending',
            self::COMMENT_RESULT_WAITING => 'Result Waiting',
            self::COMMENT_RE_INTERVIEW => 'Re-interview',
            self::COMMENT_OTHER => 'Other',
        ];
    }

    public function commentStatusLabel(): string
    {
        if (! filled($this->comment_status)) {
            return '';
        }

        return self::commentStatusLabels()[(string) $this->comment_status] ?? '';
    }

    public function commentDisplay(): string
    {
        if (! filled($this->comment_status)) {
            return '';
        }

        if ($this->comment_status === self::COMMENT_OTHER) {
            return filled($this->comment_other) ? trim((string) $this->comment_other) : 'Other';
        }

        return $this->commentStatusLabel();
    }

    public function fatherOccupationDisplay(): string
    {
        if (! filled($this->father_occupation)) {
            return '';
        }

        $value = trim((string) $this->father_occupation);

        if ($value === '' || preg_match('/^(none|n\/a|na|nil|-|—)$/i', $value) === 1) {
            return '';
        }

        return $value;
    }
}
