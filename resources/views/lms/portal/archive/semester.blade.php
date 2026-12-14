@extends('layouts.app')
@section('title', ($batch?->displayLabel() ?? 'Semester').' — Archive — '.config('app.name'))
@section('heading', $batch?->displayLabel() ?? 'Archived semester')
@section('container_class', 'max-w-[95rem]')
@section('content')
    @include('lms.partials.flash-alerts')

    @php
        $sessionalComponents = \App\Support\SessionalMarksheetWeights::sessionalComponents();
        $midTermComponent = \App\Support\SessionalMarksheetWeights::midTermComponent();
    @endphp

    <nav class="mb-6 flex flex-wrap items-center gap-2 text-sm text-ink-muted">
        <a href="{{ route('student.archive') }}" class="font-semibold text-accent hover:text-accent-hover">Archive</a>
        <span aria-hidden="true">/</span>
        <span class="font-medium text-ink">{{ $batch?->displayLabel() }}</span>
        <span class="ml-2 rounded-md bg-surface-muted px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Archived · Read-only</span>
    </nav>

    <div class="space-y-8">
        <div>
            <h4 class="mb-3 text-sm font-bold uppercase tracking-wider text-ink-muted">Sessional & mid-term marks</h4>
            @if (($brief['sessional_rows'] ?? []) === [])
                <p class="rounded-xl border border-dashed border-border bg-surface-muted/20 px-4 py-6 text-sm text-ink-muted">
                    No published sessional marksheet for this semester.
                </p>
            @else
                <div class="overflow-x-auto rounded-xl border border-border bg-surface [-webkit-overflow-scrolling:touch]">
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
                            @foreach ($brief['sessional_rows'] as $subjectRow)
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

        <div>
            <h4 class="mb-3 text-sm font-bold uppercase tracking-wider text-ink-muted">Assignments, quizzes &amp; files</h4>
            @if (($brief['subjects'] ?? []) === [])
                <p class="rounded-xl border border-dashed border-border bg-surface-muted/20 px-4 py-6 text-sm text-ink-muted">
                    No subjects were linked to this class.
                </p>
            @else
                <div class="space-y-2">
                    @foreach ($brief['subjects'] as $subjectBlock)
                        @include('lms.partials.subject-work-brief', [
                            'subjectBlock' => $subjectBlock,
                            'subjectDetailUrl' => route('student.archive.subject', [$enrollment, $subjectBlock['subject_id']]),
                        ])
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
