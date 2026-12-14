<?php

namespace App\Http\Controllers\Lms\Concerns;

use App\Models\User;
use Illuminate\Http\Request;

trait UpdatesTeacherProfileFields
{
    /**
     * @return array<string, mixed>
     */
    protected function validatedTeacherProfile(
        Request $request,
        ?User $user = null,
        bool $passwordOptional = true,
        bool $lockName = false,
    ): array {
        $emailRule = ['nullable', 'email', 'max:255'];
        if ($user !== null) {
            $emailRule[] = 'unique:users,email,'.$user->id;
        } else {
            $emailRule[] = 'unique:users,email';
        }

        $passwordRules = $passwordOptional
            ? ['nullable', 'string', 'min:8', 'max:255']
            : ['required', 'string', 'min:8', 'max:255'];

        $rules = [
            'email' => $emailRule,
            'password' => $passwordRules,
            'photo' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:4096'],
            'remove_photo' => ['nullable', 'boolean'],
            'date_of_joining' => ['nullable', 'date'],
            'gender' => ['nullable', 'string', 'in:male,female,other,unspecified'],
            'phone' => ['nullable', 'string', 'max:32'],
            'father_name' => ['nullable', 'string', 'max:255'],
            'cnic' => ['nullable', 'string', 'max:32'],
            'date_of_birth' => ['nullable', 'date'],
            'academic_info' => ['nullable', 'array'],
            'academic_info.*.institute_name' => ['nullable', 'string', 'max:255'],
            'academic_info.*.degree' => ['nullable', 'string', 'max:255'],
            'academic_info.*.year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'academic_info.*.grade_or_marks' => ['nullable', 'string', 'max:64'],
        ];

        if ($lockName && $user !== null) {
            $rules['name'] = ['prohibited'];
        } else {
            $rules['name'] = ['required', 'string', 'max:255'];
        }

        $data = $request->validate($rules);

        if ($lockName && $user !== null) {
            $data['name'] = $user->name;
        }

        $data['email'] = trim((string) ($data['email'] ?? ''));
        $data['teacher_academic_info'] = $this->normalizeTeacherAcademicInfoRows($request->input('academic_info'));

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    protected function teacherProfileAttributes(array $data): array
    {
        return [
            'date_of_joining' => $data['date_of_joining'] ?? null,
            'gender' => $data['gender'] ?? null,
            'phone' => isset($data['phone']) ? trim((string) $data['phone']) : null,
            'father_name' => isset($data['father_name']) ? trim((string) $data['father_name']) : null,
            'cnic' => isset($data['cnic']) ? trim((string) $data['cnic']) : null,
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'teacher_academic_info' => $data['teacher_academic_info'] ?? null,
        ];
    }

    /**
     * @return list<array{institute_name: string, degree: string, year: ?int, grade_or_marks: string}>|null
     */
    protected function normalizeTeacherAcademicInfoRows(mixed $rows): ?array
    {
        if (! is_array($rows)) {
            return null;
        }

        $out = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $institute = trim((string) ($row['institute_name'] ?? ''));
            $degree = trim((string) ($row['degree'] ?? ''));
            if ($institute === '' && $degree === '') {
                continue;
            }
            $year = $row['year'] ?? null;
            $out[] = [
                'institute_name' => $institute,
                'degree' => $degree,
                'year' => is_numeric($year) ? (int) $year : null,
                'grade_or_marks' => trim((string) ($row['grade_or_marks'] ?? '')),
            ];
        }

        return $out === [] ? null : $out;
    }
}
