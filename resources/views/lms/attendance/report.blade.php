@extends('layouts.app')

@section('title', 'Attendance report — '.config('app.name'))

@section('heading', 'Attendance reports')

@section('container_class', 'max-w-[95rem] min-w-0')

@section('content')

    <div class="lms-attendance-report-page min-w-0 max-w-full">

    @include('lms.partials.flash-alerts')

    <div class="mb-6 flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:gap-3">

        <a href="{{ staff_route('attendance.index') }}" class="text-sm font-semibold text-accent">← Mark attendance</a>

        <a href="{{ staff_route('attendance.report.student') }}" class="text-sm font-semibold text-indigo-800 hover:text-indigo-950">Student attendance report</a>

    </div>



    <x-lms.data-shell title="Section attendance summary" class="lms-attendance-report-shell min-w-0" :flushTable="true">

        <div class="border-b border-border px-4 py-4 sm:px-5">

            @php
                $presets = [
                    'today' => 'Today',
                    'yesterday' => 'Yesterday',
                    'this_week' => 'This week',
                    'last_7_days' => 'Last 7 days',
                    'this_month' => 'This month',
                ];
                $presetQuery = array_filter([
                    'batch_id' => $batchId ?: null,
                ]);
            @endphp

            <div class="flex flex-wrap gap-2">
                @foreach ($presets as $presetKey => $presetLabel)
                    <a
                        href="{{ staff_route('attendance.report', array_merge($presetQuery, ['preset' => $presetKey])) }}"
                        @class([
                            'rounded-lg border px-3 py-1.5 text-xs font-semibold transition',
                            'border-accent bg-accent text-white shadow-sm' => ($activePreset ?? null) === $presetKey,
                            'border-border bg-surface text-ink hover:border-accent hover:text-accent' => ($activePreset ?? null) !== $presetKey,
                        ])
                    >
                        {{ $presetLabel }}
                    </a>
                @endforeach
            </div>

            <form method="get" action="{{ staff_route('attendance.report') }}" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,18rem)_1fr]">

                <label class="block sm:col-span-2 lg:col-span-1">

                    <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Class</span>

                    <select name="batch_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm text-ink shadow-sm">

                        <option value="">All sections</option>

                        @foreach ($batches as $batch)

                            <option value="{{ $batch->id }}" @selected((string) ($batchId ?? '') === (string) $batch->id)>{{ $batch->displayLabel() }}</option>

                        @endforeach

                    </select>

                </label>

                <div class="grid gap-3 sm:col-span-2 sm:grid-cols-2 lg:col-span-1 lg:flex lg:flex-wrap lg:items-end">

                    <label class="block min-w-0 sm:col-span-1">

                        <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-ink-muted">From</span>

                        <input

                            type="date"

                            name="from"

                            value="{{ $selectedFrom }}"

                            class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm text-ink shadow-sm"

                        >

                    </label>

                    <label class="block min-w-0 sm:col-span-1">

                        <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-ink-muted">To</span>

                        <input
                            type="date"
                            name="to"
                            value="{{ $selectedTo }}"

                            class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm text-ink shadow-sm"

                        >

                    </label>

                    <button type="submit" class="w-full rounded-xl border border-border bg-surface px-4 py-2 text-sm font-semibold text-ink hover:bg-surface-muted sm:col-span-2 sm:w-auto lg:col-span-1">Apply range</button>

                </div>

            </form>

            <p class="mt-3 text-xs text-ink-muted">

                Showing <span class="font-semibold text-ink">{{ $dateFilter['label'] }}</span>

                @if ($batchId)

                    <span>· <span class="font-semibold text-ink">{{ $batches->firstWhere('id', $batchId)?->displayLabel() }}</span></span>

                @else

                    <span>· all sections</span>

                @endif

                @if ($isRange)

                    <span>({{ $dateFilter['from'] }} to {{ $dateFilter['to'] }} · daily averages)</span>

                @else

                    <span>(@date($dateFilter['from']))</span>

                @endif

            </p>

        </div>



        <div class="lms-bordered-table-wrap min-w-0 max-w-full overflow-x-auto">
            <table class="lms-bordered-table lms-bordered-table--flush-top lms-attendance-report-sections">
                <thead>
                    <tr>
                        <th>Section</th>
                        <th class="text-right">Total students</th>
                        <th class="text-right">Present</th>
                        <th class="text-right">Absent</th>
                        <th class="text-right">Percentage</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sectionRows as $row)
                        <tr>
                            <td class="font-medium text-ink" data-label="Section">{{ $row['batch']->displayLabel() }}</td>
                            <td class="text-right font-mono tabular-nums text-ink" data-label="Total students">{{ number_format($row['total']) }}</td>
                            <td class="text-right font-mono tabular-nums text-emerald-800" data-label="Present">{{ number_format($row['present']) }}</td>
                            <td class="text-right font-mono tabular-nums text-red-800" data-label="Absent">{{ number_format($row['absent']) }}</td>
                            <td class="text-right font-mono font-semibold tabular-nums text-ink" data-label="Percentage">
                                @if ($row['not_marked'] ?? false)
                                    <span class="text-ink-muted">Not marked</span>
                                @else
                                    {{ $row['percentage'] !== null ? number_format($row['percentage'], 1).'%' : '—' }}
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-ink-muted">No active sections with enrolled students.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($sectionRows !== [])
                    @php
                        $sumTotal = collect($sectionRows)->sum('total');
                        $sumPresent = collect($sectionRows)->sum('present');
                        $sumAbsent = collect($sectionRows)->sum('absent');
                        $markedRows = collect($sectionRows)->reject(fn (array $row): bool => (bool) ($row['not_marked'] ?? false));
                        $overallPct = $markedRows->isNotEmpty() && $sumTotal > 0
                            ? round(($sumPresent / $sumTotal) * 100, 1)
                            : null;
                    @endphp
                    <tfoot>
                        <tr>
                            <td data-label="Section">Total</td>
                            <td class="text-right font-mono tabular-nums" data-label="Total students">{{ number_format($sumTotal) }}</td>
                            <td class="text-right font-mono tabular-nums text-emerald-800" data-label="Present">{{ number_format($sumPresent) }}</td>
                            <td class="text-right font-mono tabular-nums text-red-800" data-label="Absent">{{ number_format($sumAbsent) }}</td>
                            <td class="text-right font-mono tabular-nums" data-label="Percentage">
                                {{ $overallPct !== null ? number_format($overallPct, 1).'%' : '—' }}
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>

            @if (! $isRange && $studentRowsBatch && $studentRows !== [])
                <p class="lms-attendance-report-student-heading">
                    Student attendance · {{ $studentRowsBatch->displayLabel() }} · @date($dateFilter['from'])
                </p>
            @endif
        </div>

            @if (! $isRange && $studentRowsBatch && $studentRows !== [])
                <div class="lms-bordered-table-wrap min-w-0 max-w-full overflow-x-auto">
                <table class="lms-bordered-table lms-attendance-report-students">
                    <colgroup>
                        <col class="lms-col-roll">
                        <col>
                        <col class="lms-col-marked">
                        <col class="lms-col-view">
                    </colgroup>
                    <thead>
                    <tr>
                        <th class="lms-attendance-col-roll">Roll no</th>
                        <th>Student name</th>
                        <th>Marked attendance</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($studentRows as $row)
                        <tr>
                            <td class="lms-attendance-col-roll" data-label="Roll no">
                                <span class="lms-roll-no text-ink">{{ $row['roll'] }}</span>
                            </td>
                                <td class="font-medium text-ink" data-label="Student name">{{ $row['name'] }}</td>
                                <td @class([
                                    'font-medium',
                                    'text-emerald-800' => $row['status'] === 'P',
                                    'text-red-800' => $row['status'] === 'A',
                                    'text-amber-800' => $row['status'] === 'L',
                                    'text-ink-muted' => $row['status'] === null,
                                ]) data-label="Marked attendance">
                                    {{ $row['marked_display'] }}
                                </td>
                                <td class="text-right" data-label="Action">
                                    <a
                                        href="{{ staff_route('attendance.report.student.print', ['student_id' => $row['student_id'], 'from' => $dateFilter['from'], 'to' => $dateFilter['to']]) }}"
                                        target="_blank"
                                        rel="noopener"
                                        class="text-sm font-semibold text-accent hover:text-accent-hover"
                                    >View</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>
            @elseif (! $isRange && $batchId && $studentRowsBatch && $studentRows === [])
                <p class="lms-attendance-report-student-heading text-ink-muted">
                    No active students in {{ $studentRowsBatch->displayLabel() }} for this date.
                </p>
            @endif

    </x-lms.data-shell>



    <x-lms.data-shell title="Attendance sessions" class="lms-attendance-report-shell mt-6 min-w-0" :flushTable="true">

        <div class="lms-bordered-table-wrap min-w-0 max-w-full overflow-x-auto">
            <table class="lms-bordered-table lms-bordered-table--flush-top lms-attendance-report-sessions">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Class session</th>
                        <th>Batch</th>
                        <th>Subject</th>
                        <th class="text-right">Entries</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sessions as $sess)
                        <tr>
                            <td data-label="Date">@date($sess->session_on)</td>
                            <td class="lms-attendance-report-class-session text-ink-muted" data-label="Class session">{{ $sess->sessionNumberLabel() }}</td>
                            <td class="font-medium text-ink lms-attendance-report-batch" data-label="Batch">{{ $sess->batch?->displayLabel() ?? '—' }}</td>
                            <td class="lms-attendance-report-subject text-ink-muted" data-label="Subject" @if ($sess->subject?->name) title="{{ $sess->subject->name }}" @endif>{{ $sess->subject?->name ?? '—' }}</td>
                            <td class="text-right font-mono tabular-nums" data-label="Entries">{{ $sess->entries_count }}</td>
                            <td class="text-right" data-label="Action">
                                <div class="lms-attendance-report-actions inline-flex items-center justify-end gap-3">
                                    <a href="{{ staff_route('attendance.sessions.show', $sess) }}" class="text-sm font-semibold text-accent hover:text-accent-hover">View</a>
                                    <a href="{{ staff_route('attendance.index', ['edit_session_id' => $sess->id]) }}" class="text-sm font-semibold text-ink-muted hover:text-accent">Edit</a>

                                    @if (auth()->user()?->role === 'admin')
                                        <form
                                            method="post"
                                            action="{{ staff_route('attendance.sessions.destroy', $sess) }}"
                                            class="inline"
                                            onsubmit="return confirm('Delete this attendance session and all marks for this date?');"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-sm font-semibold text-red-700 hover:text-red-900">Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-ink-muted">No sessions in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4 px-4 sm:px-5">{{ $sessions->links() }}</div>

    </x-lms.data-shell>

    </div>

@endsection
