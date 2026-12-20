<?php

namespace App\Models;

use App\Support\GbpFeeCharge;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeePayment extends Model
{
    protected $fillable = [
        'institute_id',
        'student_id',
        'enrollment_id',
        'receipt_no',
        'paid_on',
        'amount',
        'gbp_amount',
        'gbp_rate_pkr',
        'gbp_pkr_amount',
        'method',
        'notes',
        'voided_at',
        'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'paid_on' => 'date',
            'amount' => 'decimal:2',
            'gbp_amount' => 'decimal:2',
            'gbp_rate_pkr' => 'decimal:4',
            'gbp_pkr_amount' => 'decimal:2',
            'voided_at' => 'datetime',
        ];
    }

    public function hasGbpConversion(): bool
    {
        return GbpFeeCharge::parseRate($this->gbp_rate_pkr) !== null
            && (float) $this->amount > 0;
    }

    public function gbpEquivalentAmount(): ?float
    {
        $rate = GbpFeeCharge::parseRate($this->gbp_rate_pkr);
        if ($rate === null) {
            return null;
        }

        return GbpFeeCharge::gbpFromPkr($this->amount, $rate);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(StudentBatchEnrollment::class, 'enrollment_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(FeePaymentAllocation::class, 'payment_id');
    }

    public function collectedTuition(): float
    {
        $this->loadMissing('allocations.charge');

        $total = 0.0;
        foreach ($this->allocations as $allocation) {
            if ($allocation->charge?->isSemesterTuition()) {
                $total += (float) $allocation->amount;
            }
        }

        return $total;
    }

    public function collectedOtherFees(): float
    {
        return max(0.0, round((float) $this->amount - $this->collectedTuition(), 2));
    }
}
