@extends('layouts.app')
@section('title', 'Academic record — '.config('app.name'))
@section('heading', 'Academic record')
@section('container_class', 'max-w-[95rem]')
@section('content')
    @include('lms.partials.flash-alerts')

    @php
        $sessionalComponents = \App\Support\SessionalMarksheetWeights::sessionalComponents();
        $midTermComponent = \App\Support\SessionalMarksheetWeights::midTermComponent();
    @endphp

    @if (! $student)
        <x-lms.data-shell title="Portal setup pending">
            <p class="text-sm text-ink-muted">Your student account is not linked to an active class yet.</p>
        </x-lms.data-shell>
    @else
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('student.dashboard') }}" class="text-sm font-semibold text-accent hover:text-accent-hover">← Dashboard</a>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('student.archive') }}" class="text-sm font-semibold text-ink-muted hover:text-accent">Archive</a>
                <a href="{{ route('student.grades') }}" class="text-sm font-semibold text-ink-muted hover:text-accent">Detailed grades</a>
            </div>
        </div>

        <x-lms.data-shell title="Sessional marks (semester wise)">
            @if ($semesters === [])
                <p class="rounded-xl border border-dashed border-border bg-surface-muted/30 px-4 py-10 text-center text-sm text-ink-muted">
                    No sessional marksheet has been published for your enrollments yet.
                </p>
            @else
                <div class="space-y-8">
                    @foreach ($semesters as $semester)
                        <section class="overflow-hidden rounded-2xl border border-border bg-surface">
                            <div class="border-b border-border bg-surface-muted/50 px-4 py-3.5 sm:px-5">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <h3 class="text-base font-semibold text-ink">{{ $semester['heading'] }}</h3>
                                        @if (! empty($semester['is_previous']))
                                            <p class="mt-0.5 text-xs font-medium text-ink-muted">Previous semester</p>
                                        @elseif (! empty($semester['is_current']))
                                            <p class="mt-0.5 text-xs font-medium text-ink-muted">Current semester</p>
                                        @endif
                                    </div>
                                    @if (! empty($semester['is_previous']) && ! empty($semester['enrollment_id']))
                                        <a
                                            href="{{ route('student.archive.semester', $semester['enrollment_id']) }}"
                                            class="text-xs font-semibold text-accent hover:text-accent-hover"
                                        >Open in Archive</a>
                                    @endif
                                </div>
                            </div>

                            <div class="overflow-x-auto px-2 py-1 sm:px-3">
                                <table class="lms-academic-record-marks-table">
                                    <thead>
                                        <tr>
                                            <th class="col-subject text-left">Subject</th>
                                            @foreach ($sessionalComponents as $component)
                                                <th class="col-mark text-right">{{ $component['short_label'] }}</th>
                                            @endforeach
                                            <th class="col-mark text-right">Total</th>
                                            <th class="col-mark text-right">{{ $midTermComponent['short_label'] }}</th>
                                            <th class="col-total text-right">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($semester['subjects'] as $subjectRow)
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
                                                    <span @class(['lms-mark-value', 'lms-mark-value--total', 'lms-mark-value--empty' => ($subjectRow['total'] ?? null) === null])>
                                                        {{ \App\Support\SessionalMarksheetWeights::formatPercent($subjectRow['total'], false) }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    @endforeach
                </div>
            @endif
        </x-lms.data-shell>
    @endif
@endsection
