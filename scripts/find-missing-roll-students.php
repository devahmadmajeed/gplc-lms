<?php

use App\Models\Institute;
use App\Models\Student;
use App\Support\StudentRoll;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$instituteId = (int) Institute::query()->value('id');

$students = Student::query()
    ->where('institute_id', $instituteId)
    ->where('is_active', true)
    ->with([
        'currentEnrollment.batch.academicLevel',
        'currentEnrollment.batch.academicYear',
        'enrollments' => fn ($q) => $q->orderByDesc('id')->with(['batch.academicLevel', 'batch.academicYear']),
    ])
    ->orderBy('full_name')
    ->get();

$issues = [];

foreach ($students as $student) {
    $displayRoll = StudentRoll::display($student->currentEnrollment?->roll_no ?? '');
    if ($displayRoll !== '—') {
        continue;
    }

    $activeEnrollments = $student->enrollments->filter(
        fn ($e): bool => $e->status === 'active' && $e->left_on === null,
    );
    $anyRoll = $student->enrollments->first(
        fn ($e): bool => trim((string) ($e->roll_no ?? '')) !== '',
    );

    $issues[] = [
        'id' => $student->id,
        'name' => $student->full_name,
        'admission' => $student->admission_no,
        'active_enrollment_count' => $activeEnrollments->count(),
        'latest_enrollment_status' => $student->enrollments->first()?->status,
        'latest_roll' => StudentRoll::display($student->enrollments->first()?->roll_no ?? ''),
        'latest_section' => $student->enrollments->first()?->batch?->displayLabel(),
        'any_roll' => $anyRoll !== null ? StudentRoll::display($anyRoll->roll_no).' ('.$anyRoll->status.')' : 'none',
    ];
}

echo 'Active students with — roll on Registered Students list: '.count($issues).PHP_EOL.PHP_EOL;

foreach ($issues as $row) {
    echo sprintf(
        "#%d | %s | adm %s | active enrollments: %d | latest: %s %s %s | any roll: %s".PHP_EOL,
        $row['id'],
        $row['name'],
        $row['admission'] ?? '—',
        $row['active_enrollment_count'],
        $row['latest_enrollment_status'] ?? '—',
        $row['latest_roll'],
        $row['latest_section'] ?? '—',
        $row['any_roll'],
    );
}
