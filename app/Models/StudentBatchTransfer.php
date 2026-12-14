<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentBatchTransfer extends Model
{
    protected $table = 'student_batch_transfers';

    public $timestamps = false;

    protected $fillable = [
        'student_id',
        'from_enrollment_id',
        'to_enrollment_id',
        'transferred_at',
        'reason',
        'performed_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'transferred_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
