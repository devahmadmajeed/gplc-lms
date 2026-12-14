<?php

namespace App\Models;

use App\Support\PakistanCnic;
use App\Support\StudentRoll;
use App\Support\StoredPublicPath;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Student extends Model
{
    protected $fillable = [
        'institute_id',
        'user_id',
        'admission_no',
        'full_name',
        'father_name',
        'email',
        'gender',
        'date_of_birth',
        'cnic',
        'student_mobile',
        'parent_mobile',
        'address',
        'reference_note',
        'picture_path',
        'admission_tuition_total',
        'admission_concession_amount',
        'admission_final_fee',
        'admission_fund_rows',
        'admission_installments',
        'is_active',
    ];

    protected function cnic(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => PakistanCnic::normalizeForStorage($value),
        );
    }

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'is_active' => 'boolean',
            'admission_tuition_total' => 'decimal:2',
            'admission_concession_amount' => 'decimal:2',
            'admission_final_fee' => 'decimal:2',
            'admission_fund_rows' => 'array',
            'admission_installments' => 'array',
        ];
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentBatchEnrollment::class);
    }

    /** One open row: active status and not yet left. */
    public function currentEnrollment(): HasOne
    {
        return $this->hasOne(StudentBatchEnrollment::class)
            ->where('status', 'active')
            ->whereNull('left_on')
            ->latest('id');
    }

    /** Most recent enrollment row (active, transferred, withdrawn, etc.). */
    public function latestEnrollment(): HasOne
    {
        return $this->hasOne(StudentBatchEnrollment::class)->latest('id');
    }

    /** Active enrollment for lists, or last placement when the student has left. */
    public function rosterEnrollment(): ?StudentBatchEnrollment
    {
        if ($this->relationLoaded('currentEnrollment') || $this->relationLoaded('latestEnrollment')) {
            return $this->currentEnrollment ?? $this->latestEnrollment;
        }

        return $this->currentEnrollment()->first() ?? $this->latestEnrollment()->first();
    }

    public function previousEducations(): HasMany
    {
        return $this->hasMany(StudentPreviousEducation::class);
    }

    public function attendanceEntries(): HasMany
    {
        return $this->hasMany(AttendanceEntry::class);
    }

    public function examMarks(): HasMany
    {
        return $this->hasMany(ExamMark::class);
    }

    public function feeCharges(): HasMany
    {
        return $this->hasMany(FeeCharge::class);
    }

    public function feePayments(): HasMany
    {
        return $this->hasMany(FeePayment::class);
    }

    public function feeLedgerEntries(): HasMany
    {
        return $this->hasMany(FeeLedgerEntry::class);
    }

    /** Class roll for this student in the given batch (active enrollment row), or null. */
    public function rollNoForBatch(?int $batchId): ?string
    {
        if ($batchId === null) {
            return null;
        }

        $this->loadMissing('enrollments');

        $enrollment = $this->enrollments->first(
            fn (StudentBatchEnrollment $enrollment): bool => (int) $enrollment->batch_id === (int) $batchId
        );

        $roll = $enrollment?->roll_no;

        return $roll !== null && $roll !== '' ? (string) $roll : null;
    }

    /** Public URL for the stored student photo (disk `public`), or null. */
    public function picturePublicUrl(): ?string
    {
        return StoredPublicPath::url($this->picture_path);
    }

    /**
     * Order by current active enrollment roll, then full name. Students without a roll sort last.
     */
    public function scopeOrderByRollNo(Builder $query, string $direction = 'asc'): Builder
    {
        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

        return self::applyEnrollmentRollOrder($query, null, $direction);
    }

    /**
     * Order by roll on the active enrollment in the given batch, then full name.
     */
    public function scopeOrderByBatchRollNo(Builder $query, int $batchId, string $direction = 'asc'): Builder
    {
        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

        return self::applyEnrollmentRollOrder($query, $batchId, $direction);
    }

    private static function applyEnrollmentRollOrder(Builder $query, ?int $batchId, string $direction): Builder
    {
        $table = $query->getModel()->getTable();
        $enrollmentTable = (new StudentBatchEnrollment)->getTable();
        $batchFilter = $batchId !== null ? " AND sbe.batch_id = {$batchId}" : '';

        $rollExpr = "(
            SELECT sbe.roll_no
            FROM {$enrollmentTable} AS sbe
            WHERE sbe.student_id = {$table}.id{$batchFilter}
            ORDER BY CASE WHEN sbe.status = 'active' AND sbe.left_on IS NULL THEN 0 ELSE 1 END ASC, sbe.id DESC
            LIMIT 1
        )";

        return StudentRoll::applySqlOrderBy($query, $rollExpr, $direction, $query->getConnection())
            ->orderBy("{$table}.full_name");
    }
}
