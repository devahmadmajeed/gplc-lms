<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceEntry extends Model
{
    public const PRESENT = 'P';

    public const ABSENT = 'A';

    public const LEAVE = 'L';

    protected $fillable = [
        'attendance_session_id',
        'student_id',
        'status',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(AttendanceSession::class, 'attendance_session_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public static function statusLabels(): array
    {
        return [
            self::PRESENT => 'Present',
            self::ABSENT => 'Absent',
            self::LEAVE => 'Leave',
        ];
    }
}
