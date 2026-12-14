@extends('layouts.app')
@section('title', 'Exam results — '.config('app.name'))
@section('heading', 'Exam results')
@section('container_class', 'max-w-[95rem]')
@section('content')
    @include('lms.partials.flash-alerts')

    @if (! $student)
        <x-lms.data-shell title="Portal setup pending">
            <p class="text-sm text-ink-muted">Your student account is not linked to an active class yet.</p>
        </x-lms.data-shell>
    @else
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('student.dashboard') }}" class="text-sm font-semibold text-accent hover:text-accent-hover">← Dashboard</a>
            <a href="{{ route('student.academic-record') }}" class="text-sm font-semibold text-ink-muted hover:text-accent">Academic record</a>
        </div>

        <x-lms.data-shell title="Mid Term exam results">
            @if ($exams === [])
                <p class="rounded-xl border border-dashed border-border bg-surface-muted/30 px-4 py-10 text-center text-sm text-ink-muted">
                    No Mid Term exam results to show yet.
                </p>
            @else
                <div class="space-y-8">
                    @foreach ($exams as $exam)
                        <section class="overflow-hidden rounded-2xl border border-border bg-surface">
                            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border bg-surface-muted/50 px-4 py-3.5 sm:px-5">
                                <div>
                                    <h3 class="text-base font-semibold text-ink">{{ $exam['heading'] }}</h3>
                                    <p class="mt-0.5 text-sm font-medium text-accent">{{ $exam['exam_label'] }}</p>
                                    @if ($exam['is_previous'])
                                        <p class="mt-0.5 text-xs font-medium text-ink-muted">Previous semester</p>
                                    @endif
                                </div>
                                <p @class([
                                    'rounded-lg px-3 py-1.5 text-sm font-semibold',
                                    'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-200' => $exam['overall_remarks'] === 'Satisfactory',
                                    'bg-red-50 text-red-800 ring-1 ring-red-200' => $exam['overall_remarks'] === 'Unsatisfactory',
                                ])>
                                    Remarks: {{ $exam['overall_remarks'] }}
                                </p>
                            </div>

                            <div class="lms-bordered-table-wrap overflow-x-auto px-2 py-2 sm:px-3 sm:py-3">
                                <table class="lms-bordered-table !min-w-0 w-full">
                                    <thead>
                                        <tr>
                                            <th class="w-16 text-center">Sr No.</th>
                                            <th class="text-left">Subject</th>
                                            <th class="w-28 text-center">Total</th>
                                            <th class="w-32 text-center">Obtained</th>
                                            <th class="w-28 text-center">Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($exam['subjects'] as $row)
                                            <tr @class([
                                                'bg-red-50/90' => $row['remarks'] === 'Fail',
                                            ])>
                                                <td class="text-center">{{ $row['sr'] }}</td>
                                                <td class="!text-left !font-semibold !text-ink">{{ $row['subject'] }}</td>
                                                <td class="text-center">
                                                    <span class="lms-mark-value">{{ number_format($row['total'], 0) }}</span>
                                                </td>
                                                <td @class([
                                                    'text-center',
                                                    'text-red-700' => ! empty($row['absent']),
                                                ])>
                                                    @if (! empty($row['absent']))
                                                        <span class="lms-mark-value">Absent</span>
                                                    @elseif ($row['obtained'] !== null)
                                                        <span class="lms-mark-value">{{ \App\Support\MarkDisplay::format($row['obtained']) }}</span>
                                                    @else
                                                        <span class="lms-mark-value lms-mark-value--empty">—</span>
                                                    @endif
                                                </td>
                                                <td @class([
                                                    'text-center font-semibold',
                                                    'text-emerald-700' => $row['remarks'] === 'Pass',
                                                    'text-red-700' => $row['remarks'] === 'Fail',
                                                    'text-ink-muted' => $row['remarks'] === null,
                                                ])>
                                                    {{ $row['remarks'] ?? '—' }}
                                                </td>
                                            </tr>
                                        @endforeach
                                        @if ($exam['subjects'] !== [])
                                            <tr class="bg-surface-muted/60 font-semibold">
                                                <td class="text-center"></td>
                                                <td class="!text-left !font-semibold !text-ink">Total</td>
                                                <td class="text-center">
                                                    <span class="lms-mark-value lms-mark-value--total">{{ number_format((float) ($exam['total_marks'] ?? 0), 0) }}</span>
                                                </td>
                                                <td class="text-center">
                                                    @if (($exam['obtained_marks'] ?? null) !== null)
                                                        <span class="lms-mark-value lms-mark-value--total">{{ \App\Support\MarkDisplay::format($exam['obtained_marks']) }}</span>
                                                    @else
                                                        <span class="lms-mark-value lms-mark-value--empty">—</span>
                                                    @endif
                                                </td>
                                                <td class="text-center"></td>
                                            </tr>
                                        @endif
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
