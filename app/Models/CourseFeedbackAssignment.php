<?php

namespace App\Models;

use App\Support\SemesterLabel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseFeedbackAssignment extends Model
{
    protected $fillable = [
        'institute_id',
        'academic_year_id',
        'academic_level_id',
        'title',
        'is_open',
        'created_by_user_id',
        'assigned_at',
        'expires_at',
        'announcement_id',
    ];

    protected function casts(): array
    {
        return [
            'is_open' => 'boolean',
            'assigned_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function academicLevel(): BelongsTo
    {
        return $this->belongsTo(AcademicLevel::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function announcement(): BelongsTo
    {
        return $this->belongsTo(Announcement::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(CourseFeedbackSubmission::class, 'assignment_id');
    }

    /** Open and not past expiry (null expiry = no deadline). */
    public function scopeOpen($query)
    {
        return $query->where('is_open', true)
            ->where(function ($q): void {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>=', now());
            });
    }

    public function isAvailable(): bool
    {
        if (! $this->is_open) {
            return false;
        }

        return $this->expires_at === null || $this->expires_at->greaterThanOrEqualTo(now());
    }

    public function semesterLabel(): string
    {
        $this->loadMissing(['academicYear', 'academicLevel']);

        $year = trim((string) ($this->academicYear?->title ?? ''));
        $semester = SemesterLabel::romanizeSemesterInText(trim((string) ($this->academicLevel?->name ?? '')));

        $parts = array_values(array_filter([$year !== '' ? $year : null, $semester !== '' ? $semester : null]));

        return $parts === [] ? 'Semester feedback' : implode(' · ', $parts);
    }

    public function displayTitle(): string
    {
        $custom = trim((string) ($this->title ?? ''));

        return $custom !== '' ? $custom : $this->semesterLabel();
    }
}
