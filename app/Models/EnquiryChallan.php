<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EnquiryChallan extends Model
{
    public const INTERVIEW_PRINT_CLASS = 'LLB Semester I';

    public const INTERVIEW_PRINT_ROLL = '—';

    protected $fillable = [
        'institute_id',
        'enquiry_id',
        'applicant_name',
        'father_name',
        'batch_id',
        'provisional_roll_no',
        'challan_no',
        'due_on',
        'total_amount',
    ];

    protected function casts(): array
    {
        return [
            'due_on' => 'date',
            'total_amount' => 'decimal:2',
        ];
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(EnquiryChallanItem::class);
    }

    /** @return array<string, int> */
    public function feeFormDefaults(): array
    {
        $labelToField = [
            'Registration Fee' => 'registration_fee',
            'Tuition Fee' => 'tuition_fee',
            'College Fund' => 'college_fund',
            'PU Fee' => 'pu_fee',
            'Pakistan Bar Council Fee' => 'pakistan_bar_fee',
            'Fine' => 'fine',
            'Exam Fee' => 'exam_fee',
        ];

        $defaults = array_fill_keys(array_values($labelToField), 0);

        foreach ($this->items as $item) {
            $field = $labelToField[$item->label] ?? null;
            if ($field !== null) {
                $defaults[$field] = (int) round((float) $item->amount);
            }
        }

        return $defaults;
    }

    public function scopeSearchTerm($query, string $term)
    {
        $like = '%'.$term.'%';

        return $query->where(function ($inner) use ($like): void {
            $inner->where('applicant_name', 'like', $like)
                ->orWhere('father_name', 'like', $like)
                ->orWhere('challan_no', 'like', $like)
                ->orWhereHas('enquiry', function ($enquiryQuery) use ($like): void {
                    $enquiryQuery->where('child_name', 'like', $like)
                        ->orWhere('father_name', 'like', $like);
                });
        });
    }

    public function displayApplicantName(): string
    {
        $name = trim((string) ($this->applicant_name ?? ''));
        if ($name !== '') {
            return $name;
        }

        return trim((string) ($this->enquiry?->child_name ?? '')) ?: '—';
    }

    public function displayFatherName(): string
    {
        $name = trim((string) ($this->father_name ?? ''));
        if ($name !== '') {
            return $name;
        }

        return trim((string) ($this->enquiry?->father_name ?? '')) ?: '—';
    }
}
