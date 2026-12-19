<?php

namespace App\Http\Requests;

use App\Models\Enquiry;
use Illuminate\Validation\Validator;

class EmailAdmissionOfferLetterRequest extends GenerateAdmissionOfferLetterRequest
{
    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $enquiry = $this->route('enquiry');
                $email = $enquiry instanceof Enquiry ? trim((string) $enquiry->email) : '';

                if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                    $validator->errors()->add('email', 'This applicant has no valid email address.');
                }
            },
        ];
    }
}
