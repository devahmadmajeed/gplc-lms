@extends('layouts.app')

@section('title', 'Student accounts — '.config('app.name'))
@section('heading', 'Student accounts')
@section('content')
    @include('lms.partials.flash-alerts')

    @include('lms.partials.student-roster-filters', [
        'action' => route('students.accounts.index'),
        'resetUrl' => route('students.accounts.index'),
        'q' => $q,
        'gender' => $gender ?? '',
        'batchId' => $batchId,
        'batchesForFilter' => $batchesForFilter,
        'searchPlaceholder' => 'Name or roll number (e.g. '.\App\Support\StudentRoll::prefix().'101)',
        'autofocusSearch' => true,
        'liveTarget' => 'lms-students-accounts-results',
    ])

    <x-lms.data-shell title="Student portal accounts (by section)" class="lms-student-accounts-shell">
        <div id="lms-students-accounts-results" class="lms-student-accounts">
            @include('lms.students.partials.accounts-results', compact('sections', 'studentTotal'))
        </div>
    </x-lms.data-shell>
@endsection
