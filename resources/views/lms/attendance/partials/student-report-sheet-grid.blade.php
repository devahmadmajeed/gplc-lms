@php
    use Carbon\Carbon;

    $sheet = $sheet ?? ['entries' => []];
    $entries = collect($sheet['entries'] ?? []);
    $variant = $variant ?? 'screen';
    $groupedByDate = $entries->groupBy('date');
@endphp

@if ($entries->isEmpty())
    <div class="rounded-2xl border border-dashed border-border bg-surface-muted/30 px-6 py-10 text-center">
        <p class="text-sm font-medium text-ink-muted">No attendance marked for this period.</p>
    </div>
@elseif ($variant === 'print')
    <div class="student-report-sheet-print-wrap">
        <table class="student-report-sheet-print">
            <thead>
                <tr>
                    <th class="c-date">Date</th>
                    <th class="c-subject">Subject</th>
                    <th class="c-status">Attendance</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($entries as $entry)
                    <tr>
                        <td class="c-date">{{ $entry['date_label'] }}</td>
                        <td class="c-subject">{{ $entry['subject_name'] }}</td>
                        <td class="c-status">
                            @if ($entry['status'] === \App\Models\AttendanceEntry::PRESENT)
                                <span class="mark mark--p">P</span>
                            @elseif ($entry['status'] === \App\Models\AttendanceEntry::ABSENT)
                                <span class="mark mark--a">A</span>
                            @elseif ($entry['status'] === \App\Models\AttendanceEntry::LEAVE)
                                <span class="mark mark--l">L</span>
                            @else
                                <span class="mark mark--empty">{{ $entry['status_label'] }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@else
    <div class="space-y-5">
        @foreach ($groupedByDate as $date => $dayEntries)
            @php
                $dateCarbon = Carbon::parse($date);
                $dayLabel = $dayEntries->first()['date_label'] ?? $date;
                $weekday = $dateCarbon->format('l');
            @endphp
            <section class="overflow-hidden rounded-2xl border border-border bg-surface shadow-card">
                <div class="flex items-center gap-3 border-b border-border bg-gradient-to-r from-slate-50 via-surface to-sky-50/80 px-4 py-3 sm:px-5">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-accent text-white shadow-sm">
                        <x-icons name="calendar" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-bold tracking-tight text-ink">{{ $weekday }}</p>
                        <p class="text-xs font-medium text-ink-muted">{{ $dayLabel }}</p>
                    </div>
                    <span class="ml-auto rounded-full bg-surface-muted px-2.5 py-1 text-[11px] font-semibold tabular-nums text-ink-muted">
                        {{ $dayEntries->count() }} {{ Str::plural('session', $dayEntries->count()) }}
                    </span>
                </div>

                <ul class="divide-y divide-border/70">
                    @foreach ($dayEntries as $entry)
                        <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 transition hover:bg-surface-muted/40 sm:px-5">
                            <div class="flex min-w-0 items-center gap-3">
                                @include('lms.attendance.partials.attendance-status-badge', [
                                    'status' => $entry['status'],
                                    'variant' => 'compact',
                                ])
                                <p class="truncate text-sm font-semibold text-ink">{{ $entry['subject_name'] }}</p>
                            </div>
                            @include('lms.attendance.partials.attendance-status-badge', [
                                'status' => $entry['status'],
                                'label' => $entry['status_label'],
                            ])
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
@endif
