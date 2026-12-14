@extends('layouts.app')
@section('title', 'Academic progress — '.$student->full_name.' — '.config('app.name'))
@section('heading', 'Academic progress')
@section('container_class', 'max-w-[95rem]')
@section('content')
    @include('lms.partials.flash-alerts')

    @php
        $sessionalComponents = \App\Support\SessionalMarksheetWeights::sessionalComponents();
        $midTermComponent = \App\Support\SessionalMarksheetWeights::midTermComponent();
        $enrollment = $student->currentEnrollment;
        $batch = $enrollment?->batch;
    @endphp

    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h2 class="text-xl font-bold tracking-tight text-ink">{{ $student->full_name }}</h2>
            <p class="mt-1 text-sm text-ink-muted">
                @if ($enrollment && $batch)
                    Roll {{ \App\Support\StudentRoll::display($enrollment->roll_no) }} · {{ $batch->displayLabel() }}
                @else
                    No active class
                @endif
            </p>
            <p class="mt-1 text-sm text-ink-muted">Full semester record: sessional marks, each assignment/quiz with scores, and attached files.</p>
        </div>
        <a href="{{ route('students.show', $student) }}" class="text-sm font-semibold text-accent hover:text-accent-hover">← Student profile</a>
    </div>

    @if ($blocks === [])
        <x-lms.data-shell title="Progress">
            <p class="rounded-xl border border-dashed border-border bg-surface-muted/30 px-4 py-10 text-center text-sm text-ink-muted">
                No enrollment history with subjects yet.
            </p>
        </x-lms.data-shell>
    @else
        <div class="mb-4 flex flex-wrap gap-2">
            @foreach ($blocks as $block)
                <a
                    href="#enrollment-{{ $block['enrollment_id'] }}"
                    class="rounded-lg border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-ink hover:border-accent/40 hover:text-accent"
                >{{ $block['heading'] }}</a>
            @endforeach
        </div>

        <div class="space-y-8">
            @foreach ($blocks as $block)
                <section
                    id="enrollment-{{ $block['enrollment_id'] }}"
                    @class([
                        'overflow-hidden rounded-2xl border bg-surface shadow-card',
                        'border-accent/40 ring-1 ring-accent/20' => $focusEnrollmentId !== null && (int) $focusEnrollmentId === (int) $block['enrollment_id'],
                        'border-border' => $focusEnrollmentId === null || (int) $focusEnrollmentId !== (int) $block['enrollment_id'],
                    ])
                >
                    <div class="border-b border-border bg-surface-muted/50 px-4 py-4 sm:px-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-lg font-semibold text-ink">{{ $block['heading'] }}</h3>
                                    @if ($block['is_current'])
                                        <span class="rounded-md bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-emerald-800">Current</span>
                                    @else
                                        <span class="rounded-md bg-surface-muted px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Previous</span>
                                    @endif
                                </div>
                                <p class="mt-1 text-xs text-ink-muted">
                                    @if ($block['roll_no'])
                                        Roll {{ \App\Support\StudentRoll::display($block['roll_no']) }}
                                    @endif
                                    @if ($block['enrolled_on'])
                                        · Enrolled {{ \Illuminate\Support\Carbon::parse($block['enrolled_on'])->format('M j, Y') }}
                                    @endif
                                    @if ($block['left_on'])
                                        · Left {{ \Illuminate\Support\Carbon::parse($block['left_on'])->format('M j, Y') }}
                                    @endif
                                </p>
                            </div>
                            <p class="text-xs font-semibold text-ink-muted">{{ count($block['subjects']) }} subjects</p>
                        </div>
                    </div>

                    <div class="space-y-8 p-4 sm:p-5">
                        <div>
                            <h4 class="mb-3 text-sm font-bold uppercase tracking-wider text-ink-muted">Sessional & mid-term marks</h4>
                            @if ($block['sessional_rows'] === [])
                                <p class="rounded-xl border border-dashed border-border bg-surface-muted/20 px-4 py-6 text-sm text-ink-muted">
                                    No published sessional marksheet for this semester yet.
                                </p>
                            @else
                                <div class="overflow-x-auto rounded-xl border border-border">
                                    <table class="lms-academic-record-marks-table min-w-full">
                                        <thead>
                                            <tr>
                                                <th class="col-subject text-left">Subject</th>
                                                @foreach ($sessionalComponents as $component)
                                                    <th class="col-mark text-right">{{ $component['short_label'] }}</th>
                                                @endforeach
                                                <th class="col-mark text-right">Subtotal</th>
                                                <th class="col-mark text-right">{{ $midTermComponent['short_label'] }}</th>
                                                <th class="col-total text-right">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($block['sessional_rows'] as $subjectRow)
                                                @php
                                                    $subtotal = \App\Support\SessionalMarksheetWeights::subtotalFromCells($subjectRow['cells'] ?? []);
                                                @endphp
                                                <tr class="border-t border-border/70">
                                                    <td class="col-subject text-left" title="{{ $subjectRow['subject_name'] }}">{{ $subjectRow['subject_name'] }}</td>
                                                    @foreach ($sessionalComponents as $component)
                                                        @php $mark = $subjectRow['cells'][$component['key']] ?? null; @endphp
                                                        <td class="col-mark text-right">
                                                            <span @class(['lms-mark-value', 'lms-mark-value--empty' => $mark === null])>
                                                                {{ \App\Support\SessionalMarksheetWeights::formatPercent($mark, false) }}
                                                            </span>
                                                        </td>
                                                    @endforeach
                                                    <td class="col-mark text-right">
                                                        <span @class(['lms-mark-value', 'lms-mark-value--empty' => $subtotal === null])>
                                                            {{ \App\Support\SessionalMarksheetWeights::formatPercent($subtotal, false) }}
                                                        </span>
                                                    </td>
                                                    <td class="col-mark text-right">
                                                        @php $mid = $subjectRow['cells']['mid_term'] ?? null; @endphp
                                                        <span @class(['lms-mark-value', 'lms-mark-value--empty' => $mid === null])>
                                                            {{ \App\Support\SessionalMarksheetWeights::formatPercent($mid, false) }}
                                                        </span>
                                                    </td>
                                                    <td class="col-total text-right">
                                                        <span @class(['lms-mark-value', 'lms-mark-value--total', 'lms-mark-value--empty' => $subjectRow['total'] === null])>
                                                            {{ \App\Support\SessionalMarksheetWeights::formatPercent($subjectRow['total'], false) }}
                                                        </span>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>

                        @if ($block['subjects'] === [])
                            <p class="text-sm text-ink-muted">No subjects linked to this class.</p>
                        @else
                            <div>
                                <h4 class="mb-3 text-sm font-bold uppercase tracking-wider text-ink-muted">Assignments, quizzes &amp; files</h4>
                                <div class="space-y-2">
                                    @foreach ($block['subjects'] as $subjectBlock)
                                        @include('lms.partials.subject-work-brief', ['subjectBlock' => $subjectBlock])
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </section>
            @endforeach
        </div>
    @endif
@endsection
