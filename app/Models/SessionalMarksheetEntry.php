<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SessionalMarksheetEntry extends Model
{
    protected $fillable = [
        'sessional_marksheet_id',
        'student_id',
        'obtained_assignment_1',
        'obtained_assignment_2',
        'obtained_quiz_1',
        'obtained_quiz_2',
        'obtained_presentation',
        'obtained_mid_term',
        'attendance_pct',
        'cells',
        'total_weighted',
    ];

    protected function casts(): array
    {
        return [
            'obtained_assignment_1' => 'decimal:2',
            'obtained_assignment_2' => 'decimal:2',
            'obtained_quiz_1' => 'decimal:2',
            'obtained_quiz_2' => 'decimal:2',
            'obtained_presentation' => 'decimal:2',
            'obtained_mid_term' => 'decimal:2',
            'attendance_pct' => 'decimal:1',
            'cells' => 'array',
            'total_weighted' => 'decimal:2',
        ];
    }

    public function marksheet(): BelongsTo
    {
        return $this->belongsTo(SessionalMarksheet::class, 'sessional_marksheet_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
