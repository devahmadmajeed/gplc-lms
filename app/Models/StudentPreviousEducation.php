<?php

namespace App\Models;

use App\Support\StoredPublicPath;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentPreviousEducation extends Model
{
    public const EXAM_ANNUAL = 'annual';

    public const EXAM_SUPPLY = 'supply';

    public const EXAM_SECOND_ANNUAL = 'second_annual';

    protected $table = 'student_previous_education';

    protected $fillable = [
        'student_id',
        'degree',
        'institute_name',
        'completion_status',
        'year',
        'grade_or_marks',
        'roll_no',
        'reg_no',
        'certificate_path',
    ];

    /** @return array<string, string> */
    public static function examTypeOptions(): array
    {
        return [
            self::EXAM_ANNUAL => 'Annual',
            self::EXAM_SUPPLY => 'Supply',
            self::EXAM_SECOND_ANNUAL => '2nd Annual',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function certificatePublicUrl(): ?string
    {
        return StoredPublicPath::url($this->certificate_path);
    }

    public function examTypeLabel(): ?string
    {
        if ($this->completion_status === null || $this->completion_status === '') {
            return null;
        }

        return self::examTypeOptions()[$this->completion_status] ?? $this->completion_status;
    }
}
