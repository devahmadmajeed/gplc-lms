<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeePackage extends Model
{
    protected $fillable = [
        'institute_id',
        'batch_id',
        'name',
        'tuition_amount',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'tuition_amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function charges(): HasMany
    {
        return $this->hasMany(FeeCharge::class);
    }
}
