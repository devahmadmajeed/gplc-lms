<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpenseBalanceAddition extends Model
{
    protected $fillable = [
        'institute_id',
        'added_on',
        'amount',
        'source',
        'notes',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'added_on' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
