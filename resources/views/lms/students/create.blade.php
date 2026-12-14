@extends('layouts.app')

@section('title', 'Add student — '.config('app.name'))
@section('heading', 'Add student')
@section('content')
    @include('lms.partials.toolbar', [
        'title' => 'New admission',
        'showSearch' => false,
        'primaryHref' => route('students.index'),
        'primaryLabel' => 'Back to list',
    ])

    @include('lms.partials.flash-alerts')

    @if ($batches->isEmpty())
        <x-lms.data-shell title="No batches available">
            <p class="text-sm text-ink-muted">Create at least one active batch before admitting students.</p>
            <a href="{{ route('batches.index') }}" class="mt-4 inline-flex text-sm font-semibold text-accent hover:text-accent-hover">Open batches</a>
        </x-lms.data-shell>
    @else
        @php
            $student = null;
            $prevEducationForJs = old('prev_education');
            if (! is_array($prevEducationForJs) || count($prevEducationForJs) === 0) {
                $prevEducationForJs = [[
                    'institute_name' => '',
                    'degree' => '',
                    'completion_status' => '',
                    'year' => '',
                    'grade_or_marks' => '',
                    'roll_no' => '',
                    'reg_no' => '',
                ]];
            } else {
                $prevEducationForJs = array_values($prevEducationForJs);
            }
            $fundRowsForJs = old('fund_rows');
            if (! is_array($fundRowsForJs) || count($fundRowsForJs) === 0) {
                $fundRowsForJs = [['fee_fund_id' => '', 'amount' => '']];
            } else {
                $fundRowsForJs = array_values($fundRowsForJs);
            }
        @endphp
        @include('lms.students.partials.admission-wizard-form', [
            'wizardMode' => 'create',
            'wizardAction' => route('students.store'),
            'wizardMethod' => 'post',
            'cancelUrl' => route('students.index'),
            'batches' => $batches,
            'feeFunds' => $feeFunds ?? collect(),
            'student' => $student,
            'prevEducationForJs' => $prevEducationForJs,
            'fundRowsForJs' => $fundRowsForJs,
            'concessionWatchDefault' => old('concession_preview', ''),
            'tuitionWatchDefault' => old('tuition_preview', ''),
            'installmentAmounts' => collect(old('installment_preview', []))
                ->map(fn ($row) => is_array($row) ? (string) ($row['amount'] ?? '') : '')
                ->pad(3, '')
                ->take(3)
                ->values()
                ->all(),
            'initialPhotoUrl' => null,
            'submitButtonLabel' => 'Create student',
            'allowQuickAdmission' => true,
            'wizardInitialStep' => (function () {
                $step = (int) old('save_step', 1);

                return ($step >= 1 && $step <= 4) ? $step : 1;
            })(),
        ])
    @endif
@endsection
