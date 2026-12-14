<?php

namespace App\Models;

use App\Support\SemesterLabel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Batch extends Model
{
    protected $fillable = [
        'institute_id',
        'academic_level_id',
        'academic_year_id',
        'semester_term',
        'name',
        'max_students',
        'is_active',
        'semester_starts_on',
        'semester_mid_term_on',
        'semester_ends_on',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'semester_starts_on' => 'date',
            'semester_mid_term_on' => 'date',
            'semester_ends_on' => 'date',
        ];
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function academicLevel(): BelongsTo
    {
        return $this->belongsTo(AcademicLevel::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentBatchEnrollment::class);
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'batch_subjects')
            ->withPivot(['teacher_name', 'teacher_user_id', 'teacher_2_user_id'])
            ->withTimestamps();
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function timetableSlots(): HasMany
    {
        return $this->hasMany(TimetableSlot::class);
    }

    public function attendanceSessions(): HasMany
    {
        return $this->hasMany(AttendanceSession::class);
    }

    public function examSchedules(): HasMany
    {
        return $this->hasMany(ExamSchedule::class);
    }

    public function activeEnrollments(): HasMany
    {
        return $this->enrollments()
            ->where('status', 'active')
            ->whereNull('left_on');
    }

    public function feePackages(): HasMany
    {
        return $this->hasMany(FeePackage::class);
    }

    public function feeCharges(): HasMany
    {
        return $this->hasMany(FeeCharge::class);
    }

    /** Programme semester only, e.g. "LLB Semester II". */
    public function programSemesterLabel(): string
    {
        $this->loadMissing(['academicLevel']);

        $label = SemesterLabel::romanizeSemesterInText(trim((string) ($this->academicLevel?->name ?? '')));

        return $label !== '' ? $label : '—';
    }

    /** Semester option in year → semester → section pickers (programme semester, optional Spring/Fall). */
    public function semesterPickerLabel(): string
    {
        $label = $this->programSemesterLabel();
        $term = $this->semesterTermLabel();

        if ($label === '—') {
            return $term ?? '—';
        }

        return $term !== null ? $label.' · '.$term : $label;
    }

    /** e.g. "LLB Semester II - Section A - 2025 - 2029" */
    public function displayLabel(): string
    {
        $this->loadMissing(['academicLevel', 'academicYear']);

        $semester = $this->programSemesterLabel();
        $section = trim((string) $this->name);
        $year = self::formatAcademicYearTitleForDisplay(trim((string) ($this->academicYear?->title ?? '')));

        $parts = array_values(array_filter([
            $semester !== '—' ? $semester : null,
            $section !== '' ? $section : null,
            $year !== '' ? $year : null,
        ], fn (?string $part) => $part !== null && $part !== ''));

        return $parts === [] ? '—' : implode(' - ', $parts);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Semester-wise picker order: programme level → year → term → section.
     * Use on every batch dropdown / section select so lines stay hierarchical.
     */
    public function scopeOrderForPicker(Builder $query): Builder
    {
        $batchTable = $query->getModel()->getTable();

        return $query
            ->orderBy(
                AcademicLevel::query()
                    ->select('sort_order')
                    ->whereColumn('academic_levels.id', $batchTable.'.academic_level_id')
                    ->limit(1)
            )
            ->orderBy(
                AcademicLevel::query()
                    ->select('name')
                    ->whereColumn('academic_levels.id', $batchTable.'.academic_level_id')
                    ->limit(1)
            )
            ->orderBy(
                AcademicYear::query()
                    ->select('starts_on')
                    ->whereColumn('academic_years.id', $batchTable.'.academic_year_id')
                    ->limit(1)
            )
            ->orderBy(
                AcademicYear::query()
                    ->select('title')
                    ->whereColumn('academic_years.id', $batchTable.'.academic_year_id')
                    ->limit(1)
            )
            ->orderBy($batchTable.'.academic_year_id')
            ->orderByRaw("CASE {$batchTable}.semester_term WHEN 'fall' THEN 1 WHEN 'spring' THEN 2 ELSE 3 END")
            ->orderBy($batchTable.'.name')
            ->orderBy($batchTable.'.id');
    }

    /**
     * In-memory equivalent of {@see scopeOrderForPicker} when a collection is already loaded.
     *
     * @param  Collection<int, self>  $batches
     * @return Collection<int, self>
     */
    public static function sortForPicker(Collection $batches): Collection
    {
        return $batches
            ->sort(function (self $a, self $b): int {
                $a->loadMissing(['academicLevel', 'academicYear']);
                $b->loadMissing(['academicLevel', 'academicYear']);

                $cmp = ((int) ($a->academicLevel?->sort_order ?? 0)) <=> ((int) ($b->academicLevel?->sort_order ?? 0));
                if ($cmp !== 0) {
                    return $cmp;
                }

                $cmp = strcmp((string) ($a->academicLevel?->name ?? ''), (string) ($b->academicLevel?->name ?? ''));
                if ($cmp !== 0) {
                    return $cmp;
                }

                $aStart = $a->academicYear?->starts_on?->format('Y-m-d') ?? '';
                $bStart = $b->academicYear?->starts_on?->format('Y-m-d') ?? '';
                $cmp = strcmp($aStart, $bStart);
                if ($cmp !== 0) {
                    return $cmp;
                }

                $cmp = strcmp((string) ($a->academicYear?->title ?? ''), (string) ($b->academicYear?->title ?? ''));
                if ($cmp !== 0) {
                    return $cmp;
                }

                $cmp = ((int) $a->academic_year_id) <=> ((int) $b->academic_year_id);
                if ($cmp !== 0) {
                    return $cmp;
                }

                $termRank = static fn (?string $term): int => match ($term) {
                    'fall' => 1,
                    'spring' => 2,
                    default => 3,
                };
                $cmp = $termRank($a->semester_term) <=> $termRank($b->semester_term);
                if ($cmp !== 0) {
                    return $cmp;
                }

                $cmp = strcmp((string) $a->name, (string) $b->name);
                if ($cmp !== 0) {
                    return $cmp;
                }

                return ((int) $a->id) <=> ((int) $b->id);
            })
            ->values();
    }

    /**
     * Active batches for section/batch pickers (dropdowns), semester-wise.
     *
     * @return Collection<int, self>
     */
    public static function forDropdown(int $instituteId, ?callable $modifier = null): Collection
    {
        $query = static::query()
            ->where('institute_id', $instituteId)
            ->active()
            ->with(['academicLevel', 'academicYear']);

        if ($modifier !== null) {
            $modifier($query);
        }

        return $query->orderForPicker()->get();
    }

    /** "2025-2029" → "2025 - 2029"; other titles unchanged. */
    public static function formatAcademicYearTitleForDisplay(string $title): string
    {
        $title = trim($title);
        if ($title === '') {
            return '';
        }
        if (preg_match('/^(\d{4})-(\d{4})$/', $title, $matches)) {
            return $matches[1].' - '.$matches[2];
        }

        return $title;
    }

    public function semesterTermLabel(): ?string
    {
        return match ($this->semester_term) {
            'spring' => 'Spring',
            'fall' => 'Fall',
            default => null,
        };
    }

    /** At least one semester calendar date is set (shown on student dashboard). */
    public function hasSemesterKeyDates(): bool
    {
        return $this->semester_starts_on !== null
            || $this->semester_mid_term_on !== null
            || $this->semester_ends_on !== null;
    }

    /**
     * Whether this section's semester has begun for attendance purposes.
     * Batches without semester_starts_on stay eligible (legacy).
     */
    public function semesterHasStarted(\DateTimeInterface|string|null $asOf = null): bool
    {
        if ($this->semester_starts_on === null) {
            return true;
        }

        $asOfDate = $asOf === null
            ? now()->startOfDay()
            : \Carbon\Carbon::parse($asOf)->startOfDay();

        return $this->semester_starts_on->copy()->startOfDay()->lessThanOrEqualTo($asOfDate);
    }

    /**
     * Same annual year, same programme level (e.g. LLB Semester 1), and same spring/fall term (including both unset).
     * Used for in-place section moves so fee ledger stays on the same enrollment.
     */
    public function isSameSemesterPlacementAs(self $other): bool
    {
        if ((int) $this->institute_id !== (int) $other->institute_id) {
            return false;
        }
        if ((int) $this->academic_year_id !== (int) $other->academic_year_id) {
            return false;
        }
        if ((int) $this->academic_level_id !== (int) $other->academic_level_id) {
            return false;
        }

        $a = $this->semester_term;
        $b = $other->semester_term;

        return ($a === null && $b === null) || ($a !== null && $b !== null && $a === $b);
    }
}
