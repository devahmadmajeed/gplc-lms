<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeChallanItem extends Model
{
    protected $fillable = [
        'challan_id',
        'charge_id',
        'label',
        'amount',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function challan(): BelongsTo
    {
        return $this->belongsTo(FeeChallan::class, 'challan_id');
    }

    public function charge(): BelongsTo
    {
        return $this->belongsTo(FeeCharge::class, 'charge_id');
    }
}
