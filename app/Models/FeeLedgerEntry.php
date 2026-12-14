<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeLedgerEntry extends Model
{
    protected $fillable = [
        'institute_id',
        'student_id',
        'enrollment_id',
        'occurred_at',
        'entry_type',
        'description',
        'debit',
        'credit',
        'reference_type',
        'reference_id',
        'meta',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'debit' => 'decimal:2',
            'credit' => 'decimal:2',
            'meta' => 'array',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
