<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpenseDailyClose extends Model
{
    protected $fillable = [
        'institute_id',
        'close_date',
        'opening_cf',
        'fund_additions_total',
        'expenses_total',
        'closing_cf',
        'notes',
        'closed_by_user_id',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'close_date' => 'date',
            'opening_cf' => 'decimal:2',
            'fund_additions_total' => 'decimal:2',
            'expenses_total' => 'decimal:2',
            'closing_cf' => 'decimal:2',
            'closed_at' => 'datetime',
        ];
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by_user_id');
    }
}
