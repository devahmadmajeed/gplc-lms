<?php

namespace App\Support;

class LmsDocumentUpload
{
    public static function mimeRule(): string
    {
        return (string) config('lms.document_upload.mimes', 'pdf,doc,docx,jpg,jpeg,ppt,pptx');
    }

    public static function accept(): string
    {
        return (string) config('lms.document_upload.accept');
    }

    public static function hint(int $maxMb = 12): string
    {
        $hint = (string) config('lms.document_upload.hint', 'PDF, DOCX, PPTX, or JPG');

        return str_contains($hint, 'MB') ? $hint : $hint.' (max '.$maxMb.' MB)';
    }

    /**
     * @return list<string>
     */
    public static function rules(bool $required = false, int $maxKb = 12288): array
    {
        $fileRules = ['file', 'mimes:'.self::mimeRule(), 'max:'.$maxKb];

        return $required ? ['required', ...$fileRules] : ['nullable', ...$fileRules];
    }
}
