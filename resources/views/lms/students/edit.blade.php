@extends('layouts.app')

@section('title', 'Edit '.$student->full_name.' — '.config('app.name'))
@section('heading', 'Edit student')
@section('content')
    @include('lms.partials.toolbar', [
        'title' => 'Edit student',
        'primaryHref' => route('students.show', $student),
        'primaryLabel' => 'Back to profile',
    ])

    @include('lms.partials.flash-alerts')

    @if ($batches->isEmpty())
        <x-lms.data-shell title="No batches available">
            <p class="text-sm text-ink-muted">Create at least one active batch before editing class placement.</p>
            <a href="{{ route('batches.index') }}" class="mt-4 inline-flex text-sm font-semibold text-accent hover:text-accent-hover">Open batches</a>
        </x-lms.data-shell>
    @else
        @php
            $ledgerDefaults = is_array($editFeeDefaults ?? null) ? $editFeeDefaults : null;

            $prevEducationForJs = old('prev_education');
            if (! is_array($prevEducationForJs) || count($prevEducationForJs) === 0) {
                if ($student->previousEducations->isNotEmpty()) {
                    $prevEducationForJs = $student->previousEducations->map(static fn ($pe) => [
                        'institute_name' => $pe->institute_name,
                        'degree' => $pe->degree ?? '',
                        'completion_status' => $pe->completion_status ?? '',
                        'year' => $pe->year !== null ? (string) $pe->year : '',
                        'grade_or_marks' => $pe->grade_or_marks ?? '',
                        'roll_no' => $pe->roll_no ?? '',
                        'reg_no' => $pe->reg_no ?? '',
                        'keep_certificate_path' => $pe->certificate_path ?? '',
                        'certificate_name' => $pe->certificate_path ? basename($pe->certificate_path) : '',
                    ])->values()->all();
                } else {
                    $prevEducationForJs = [[
                        'institute_name' => '',
                        'degree' => '',
                        'completion_status' => '',
                        'year' => '',
                        'grade_or_marks' => '',
                        'roll_no' => '',
                        'reg_no' => '',
                    ]];
                }
            } else {
                $prevEducationForJs = array_values($prevEducationForJs);
            }

            $fundRowsForJs = old('fund_rows');
            if (! is_array($fundRowsForJs) || count($fundRowsForJs) === 0) {
                if ($ledgerDefaults !== null) {
                    $fundRowsForJs = $ledgerDefaults['fundRows'];
                } else {
                    $savedFunds = $student->admission_fund_rows;
                    if (is_array($savedFunds) && count($savedFunds) > 0) {
                        $fundRowsForJs = array_values(array_map(static function (array $r): array {
                            return [
                                'fee_fund_id' => isset($r['fee_fund_id']) ? (string) $r['fee_fund_id'] : '',
                                'label' => (string) ($r['label'] ?? ''),
                                'amount' => isset($r['amount']) ? (string) $r['amount'] : '',
                            ];
                        }, $savedFunds));
                    } else {
                        $fundRowsForJs = [['fee_fund_id' => '', 'amount' => '']];
                    }
                }
            } else {
                $fundRowsForJs = array_values($fundRowsForJs);
            }

            $initialPhotoUrl = $student->picturePublicUrl();
            $savedTuition = $student->admission_tuition_total;
            $savedConcession = $student->admission_concession_amount;
            $savedFinal = $student->admission_final_fee;
            $derivedFinal = $savedFinal;
            if ($derivedFinal === null && $savedTuition !== null) {
                $derivedFinal = max(0.0, (float) $savedTuition - (float) ($savedConcession ?? 0));
            }

            $admissionTuitionDefault = ($savedTuition !== null && (float) $savedTuition > 0)
                ? (string) $savedTuition
                : ($derivedFinal !== null && (float) $derivedFinal > 0 && $savedConcession !== null
                    ? (string) ((float) $derivedFinal + (float) $savedConcession)
                    : '');
            $admissionConcessionDefault = ($savedConcession !== null && (float) $savedConcession > 0)
                ? (string) $savedConcession
                : '';
            $admissionInstallmentDefaults = collect($student->admission_installments ?? [])
                ->map(fn ($row) => is_array($row) ? (string) ($row['amount'] ?? '') : '')
                ->pad(3, '')
                ->take(3)
                ->values()
                ->all();

            $tuitionDefault = old(
                'tuition_preview',
                $ledgerDefaults['tuition'] ?? $admissionTuitionDefault
            );
            $concessionDefault = old(
                'concession_preview',
                $ledgerDefaults['concession'] ?? $admissionConcessionDefault
            );
            $concessionPercentDefault = old(
                'concession_percent_preview',
                isset($ledgerDefaults['concessionPct']) && $ledgerDefaults['concessionPct'] !== null
                    ? (string) round((float) $ledgerDefaults['concessionPct'])
                    : ''
            );
            $installmentDefaults = collect(old('installment_preview', $ledgerDefaults['installments'] ?? $admissionInstallmentDefaults))
                ->map(fn ($row) => is_array($row) ? (string) ($row['amount'] ?? '') : (string) $row)
                ->pad(3, '')
                ->take(3)
                ->values()
                ->all();
            $currentSemesterHeading = $ledgerDefaults['semesterHeading'] ?? ($student->currentEnrollment?->batch?->displayLabel());
            $hasLedgerFeeDefaults = is_array($ledgerDefaults)
                && (
                    ($ledgerDefaults['tuition'] ?? '') !== ''
                    || collect($ledgerDefaults['installments'] ?? [])->contains(fn (string $a): bool => $a !== '')
                );
            $requestedStep = (int) (old('save_step') ?: request()->integer('step'));
            if ($requestedStep >= 1 && $requestedStep <= 4) {
                $wizardInitialStep = $requestedStep;
            } else {
                $wizardInitialStep = $hasLedgerFeeDefaults ? 2 : 1;
            }
        @endphp

        @include('lms.students.partials.admission-wizard-form', [
            'wizardMode' => 'edit',
            'wizardAction' => route('students.update', $student),
            'wizardMethod' => 'put',
            'cancelUrl' => route('students.show', $student),
            'batches' => $batches,
            'feeFunds' => $feeFunds ?? collect(),
            'student' => $student,
            'prevEducationForJs' => $prevEducationForJs,
            'fundRowsForJs' => $fundRowsForJs,
            'concessionWatchDefault' => $concessionDefault,
            'concessionPercentWatchDefault' => $concessionPercentDefault,
            'tuitionWatchDefault' => $tuitionDefault,
            'installmentAmounts' => $installmentDefaults,
            'initialPhotoUrl' => $initialPhotoUrl,
            'currentSemesterHeading' => $currentSemesterHeading,
            'wizardInitialStep' => $wizardInitialStep,
            'submitButtonLabel' => 'Save changes',
        ])
    @endif
@endsection
