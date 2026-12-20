<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeCharge extends Model
{
    protected $fillable = [
        'institute_id',
        'student_id',
        'enrollment_id',
        'batch_id',
        'fee_package_id',
        'fee_fund_id',
        'source',
        'title',
        'due_on',
        'amount',
        'currency',
        'paid_amount',
        'status',
        'meta',
    ];

    protected $attributes = [
        'currency' => 'pkr',
    ];

    protected static function booted(): void
    {
        static::creating(function (FeeCharge $charge): void {
            $charge->currency = $charge->isSemesterTuition() ? 'gbp' : 'pkr';
        });
    }

    protected function casts(): array
    {
        return [
            'due_on' => 'date',
            'amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'meta' => 'array',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(StudentBatchEnrollment::class, 'enrollment_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(FeePackage::class, 'fee_package_id');
    }

    public function fund(): BelongsTo
    {
        return $this->belongsTo(FeeFund::class, 'fee_fund_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(FeePaymentAllocation::class, 'charge_id');
    }

    /** Semester tuition installments, not fund, exam, fine, or registration charges. */
    public function isSemesterTuition(): bool
    {
        if ($this->fee_fund_id !== null) {
            return false;
        }

        $source = (string) $this->source;
        if ($source === '' || str_contains($source, 'fund')) {
            return false;
        }

        return in_array($source, ['monthly_tuition', 'semester_fee', 'semester_installment', 'admission_installment'], true)
            || str_contains($source, 'installment');
    }

    public function scopeSemesterTuition(Builder $query): Builder
    {
        return $query
            ->whereNull('fee_fund_id')
            ->where('source', 'not like', '%fund%')
            ->where(function (Builder $query): void {
                $query->whereIn('source', ['monthly_tuition', 'semester_fee', 'semester_installment', 'admission_installment'])
                    ->orWhere('source', 'like', '%installment%');
            });
    }
}
