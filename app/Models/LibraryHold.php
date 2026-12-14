<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LibraryHold extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_ALLOCATED = 'allocated';

    public const STATUS_RETURNED = 'returned';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'institute_id',
        'library_book_id',
        'requester_user_id',
        'requester_role',
        'status',
        'requested_at',
        'allocated_at',
        'due_at',
        'returned_at',
        'allocated_by_user_id',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'allocated_at' => 'datetime',
            'due_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(LibraryBook::class, 'library_book_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_user_id');
    }

    public function allocatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'allocated_by_user_id');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isAllocated(): bool
    {
        return $this->status === self::STATUS_ALLOCATED;
    }

    public function isCancellable(): bool
    {
        return $this->isPending();
    }

    /**
     * @param  Builder<LibraryHold>  $query
     * @return Builder<LibraryHold>
     */
    public function scopeForInstitute(Builder $query, int $instituteId): Builder
    {
        return $query->where('institute_id', $instituteId);
    }

    /**
     * @param  Builder<LibraryHold>  $query
     * @return Builder<LibraryHold>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_PENDING, self::STATUS_ALLOCATED]);
    }
}
