<?php

namespace App\Http\Requests;

use App\Models\Enquiry;
use App\Support\AdmissionOfferLetter;
use App\Support\ApplicationNumber;
use App\Support\PakistanCnic;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateAdmissionOfferLetterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $enquiry = $this->route('enquiry');
        if (! $enquiry instanceof Enquiry) {
            return;
        }

        $this->merge([
            'applicant_id' => ApplicationNumber::ensureAssigned($enquiry),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'applicant_id' => ['required', 'string', 'max:32'],
            'cnic' => [
                'required',
                'string',
                'max:32',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $raw = is_string($value) ? $value : '';
                    if (strlen(PakistanCnic::digitsOnly($raw)) !== 13) {
                        $fail('Enter a 13-digit CNIC.');
                    }
                },
            ],
            'offered_on' => ['required', 'date'],
            'payment_due_on' => ['required', 'date', 'after_or_equal:offered_on'],
            'programme' => ['required', 'string', Rule::in(array_keys(AdmissionOfferLetter::programmes()))],
            'salutation' => ['required', 'string', Rule::in(['Mr', 'Ms'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'applicant_id' => 'applicant ID',
            'cnic' => 'CNIC',
            'offered_on' => 'offer letter date',
            'payment_due_on' => 'last date of payment',
            'programme' => 'programme',
            'salutation' => 'title',
        ];
    }
}
