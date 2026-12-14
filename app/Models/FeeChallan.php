<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeChallan extends Model
{
    protected $fillable = [
        'institute_id',
        'student_id',
        'enrollment_id',
        'challan_no',
        'semester_label',
        'due_on',
        'total_amount',
        'mode',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'due_on' => 'date',
            'total_amount' => 'decimal:2',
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

    public function items(): HasMany
    {
        return $this->hasMany(FeeChallanItem::class, 'challan_id');
    }
}
