<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCourseOutlineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'book_title' => ['nullable', 'string', 'max:255'],
            'book_pdf' => \App\Support\LmsDocumentUpload::rules(maxKb: 20480),
            'remove_book_pdf' => ['nullable', 'in:1'],
            'book_reference' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ];
    }
}
