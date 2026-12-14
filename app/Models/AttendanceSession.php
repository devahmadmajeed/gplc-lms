<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceSession extends Model
{
    public const MAX_SESSION_NUMBER = 2;

    protected $fillable = [
        'batch_id',
        'subject_id',
        'session_on',
        'session_number',
        'created_by_user_id',
        'notes',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $session): void {
            $session->subject_scope_id = $session->subject_id ?? 0;
            if ($session->session_number === null || $session->session_number < 1) {
                $session->session_number = 1;
            }
            if ($session->created_by_user_id === null) {
                $session->created_by_user_id = 0;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'session_on' => 'date',
            'session_number' => 'integer',
            'created_by_user_id' => 'integer',
        ];
    }

    /** @return array<int, string> */
    public static function sessionNumberOptions(): array
    {
        return [
            1 => '1st class',
            2 => '2nd consecutive class',
        ];
    }

    public function sessionNumberLabel(): string
    {
        return self::sessionNumberOptions()[$this->session_number] ?? 'Class '.$this->session_number;
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(AttendanceEntry::class);
    }

    public static function forBatchSubjectOnDate(
        int $batchId,
        ?int $subjectId,
        string $sessionOn,
        int $sessionNumber = 1,
        ?int $exceptId = null,
        ?int $createdByUserId = null,
    ): ?self {
        $query = static::query()
            ->where('batch_id', $batchId)
            ->whereDate('session_on', $sessionOn)
            ->where('session_number', max(1, $sessionNumber));

        if ($subjectId === null) {
            $query->whereNull('subject_id');
        } else {
            $query->where('subject_id', $subjectId);
        }

        if ($createdByUserId !== null) {
            $query->where('created_by_user_id', $createdByUserId);
        }

        if ($exceptId !== null) {
            $query->where('id', '!=', $exceptId);
        }

        return $query->orderByDesc('id')->first();
    }
}
