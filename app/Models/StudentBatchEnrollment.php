<?php

namespace App\Models;

use App\Support\StudentRoll;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentBatchEnrollment extends Model
{
    protected $table = 'student_batch_enrollments';

    protected $fillable = [
        'student_id',
        'batch_id',
        'roll_no',
        'enrolled_on',
        'left_on',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'enrolled_on' => 'date',
            'left_on' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function feeCharges(): HasMany
    {
        return $this->hasMany(FeeCharge::class, 'enrollment_id');
    }

    public function feePayments(): HasMany
    {
        return $this->hasMany(FeePayment::class, 'enrollment_id');
    }

    /** Numeric roll order (e.g. 25999 before 251000), then raw roll string. */
    public function scopeOrderByRollNo(Builder $query, string $direction = 'asc'): Builder
    {
        $table = $query->getModel()->getTable();

        return StudentRoll::applySqlOrderBy($query, "{$table}.roll_no", $direction, $query->getConnection());
    }
}
