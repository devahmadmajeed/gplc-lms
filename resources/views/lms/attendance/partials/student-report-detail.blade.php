@php
    $subjects = $report['subjects'];
    $sheet = $report['sheet'] ?? ['entries' => []];
    $entries = collect($sheet['entries'] ?? []);

    $presentCount = $entries->where('status', \App\Models\AttendanceEntry::PRESENT)->count();
    $absentCount = $entries->where('status', \App\Models\AttendanceEntry::ABSENT)->count();
    $leaveCount = $entries->where('status', \App\Models\AttendanceEntry::LEAVE)->count();
    $overallPct = $report['totals']['percentage'];
@endphp

<div class="border-t border-border pt-6">
    {{-- Student hero --}}
    <div class="relative mb-6 overflow-hidden rounded-2xl border border-border bg-gradient-to-br from-slate-50 via-surface to-sky-50/90 p-5 shadow-card ring-1 ring-slate-200/60 sm:p-6">
        <div class="pointer-events-none absolute inset-0 opacity-[0.06] [background-image:radial-gradient(circle_at_15%_20%,#2563eb_0%,transparent_42%),radial-gradient(circle_at_85%_75%,#0ea5e9_0%,transparent_38%)]"></div>
        <div class="relative flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <p class="text-[11px] font-bold uppercase tracking-widest text-accent">Student attendance</p>
                <h2 class="mt-1 text-xl font-bold tracking-tight text-ink sm:text-2xl">{{ $report['student']->full_name }}</h2>
                <dl class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-sm text-ink-muted">
                    <div class="flex items-center gap-1.5">
                        <dt class="font-medium">Roll</dt>
                        <dd class="lms-roll-no font-bold text-ink">{{ $report['roll'] }}</dd>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <dt class="font-medium">Class</dt>
                        <dd class="font-semibold text-ink">{{ $report['batch']->displayLabel() }}</dd>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <dt class="font-medium">Period</dt>
                        <dd class="font-semibold text-ink">
                            {{ $report['periodLabel'] }}
                            @if (($dateFilter['label'] ?? '') !== $report['periodLabel'])
                                <span class="font-normal">({{ $dateFilter['label'] }})</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>
            <form method="get" action="{{ staff_route('attendance.report.student.print') }}" target="_blank" class="shrink-0">
                <input type="hidden" name="student_id" value="{{ $report['student']->id }}">
                @if ($hasCustomRange ?? false)
                    <input type="hidden" name="from" value="{{ $dateFilter['from'] }}">
                    <input type="hidden" name="to" value="{{ $dateFilter['to'] }}">
                @elseif (($selectedPreset ?? null) === 'semester')
                    <input type="hidden" name="preset" value="semester">
                @elseif ($selectedPreset ?? null)
                    <input type="hidden" name="preset" value="{{ $selectedPreset }}">
                @else
                    <input type="hidden" name="date" value="{{ $selectedDate ?? $dateFilter['from'] }}">
                @endif
                <button
                    type="submit"
                    class="inline-flex items-center gap-2 rounded-xl border border-border bg-white/90 px-4 py-2.5 text-sm font-semibold text-ink shadow-sm transition hover:border-accent hover:text-accent"
                >
                    <x-icons name="document" class="h-4 w-4 text-accent" />
                    Printable sheet
                </button>
            </form>
        </div>
    </div>

    {{-- Stats --}}
    <div class="mb-8 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-sky-200 bg-gradient-to-br from-sky-50 to-white p-4 shadow-card ring-1 ring-sky-100/80">
            <p class="text-[11px] font-bold uppercase tracking-wider text-sky-800">Overall attendance</p>
            <p class="mt-2 text-3xl font-bold tabular-nums tracking-tight text-sky-950">
                {{ $overallPct !== null ? number_format($overallPct, 1).'%' : '—' }}
            </p>
            <p class="mt-1 text-xs text-sky-900/75">
                {{ $report['totals']['attended'] }}/{{ $report['totals']['total'] }} sessions present
            </p>
        </div>
        <div class="rounded-2xl border border-emerald-200 bg-gradient-to-br from-emerald-50 to-white p-4 shadow-card ring-1 ring-emerald-100/80">
            <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-800">Present</p>
            <p class="mt-2 text-3xl font-bold tabular-nums tracking-tight text-emerald-950">{{ number_format($presentCount) }}</p>
        </div>
        <div class="rounded-2xl border border-red-200 bg-gradient-to-br from-red-50 to-white p-4 shadow-card ring-1 ring-red-100/80">
            <p class="text-[11px] font-bold uppercase tracking-wider text-red-800">Absent</p>
            <p class="mt-2 text-3xl font-bold tabular-nums tracking-tight text-red-950">{{ number_format($absentCount) }}</p>
        </div>
        <div class="rounded-2xl border border-amber-200 bg-gradient-to-br from-amber-50 to-white p-4 shadow-card ring-1 ring-amber-100/80">
            <p class="text-[11px] font-bold uppercase tracking-wider text-amber-900">Leave</p>
            <p class="mt-2 text-3xl font-bold tabular-nums tracking-tight text-amber-950">{{ number_format($leaveCount) }}</p>
        </div>
    </div>

    <div class="grid gap-8 xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
        {{-- Timeline sheet --}}
        <div>
            <div class="mb-4 flex items-center justify-between gap-3">
                <h3 class="text-xs font-bold uppercase tracking-wider text-ink-muted">Session log</h3>
                <p class="text-xs text-ink-muted">{{ $entries->count() }} {{ Str::plural('entry', $entries->count()) }}</p>
            </div>
            @include('lms.attendance.partials.student-report-sheet-grid', [
                'sheet' => $sheet,
                'variant' => 'screen',
            ])
        </div>

        {{-- Subject summary --}}
        <div>
            <h3 class="mb-4 text-xs font-bold uppercase tracking-wider text-ink-muted">Subject summary</h3>
            @if ($subjects === [])
                <p class="rounded-2xl border border-dashed border-border bg-surface-muted/30 px-4 py-8 text-center text-sm text-ink-muted">
                    No subjects assigned to this section.
                </p>
            @else
                <div class="space-y-3">
                    @foreach ($subjects as $subject)
                        @php
                            $pct = $subject['percentage'];
                            $barWidth = $pct !== null ? min(100, max(0, $pct)) : 0;
                            $barColor = $pct === null ? 'bg-surface-muted' : ($pct >= 75 ? 'bg-emerald-500' : ($pct >= 50 ? 'bg-amber-500' : 'bg-red-500'));
                        @endphp
                        <div class="rounded-2xl border border-border bg-surface p-4 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-ink">{{ $subject['name'] }}</p>
                                    <p class="mt-1 text-xs font-medium text-ink-muted">{{ $subject['cell'] }}</p>
                                </div>
                                <p class="shrink-0 text-lg font-bold tabular-nums text-ink">
                                    {{ $pct !== null ? number_format($pct, 1).'%' : '—' }}
                                </p>
                            </div>
                            <div class="mt-3 h-2 overflow-hidden rounded-full bg-surface-muted">
                                <div class="h-full rounded-full transition-all {{ $barColor }}" style="width: {{ $barWidth }}%"></div>
                            </div>
                        </div>
                    @endforeach

                    <div class="rounded-2xl border border-accent/25 bg-gradient-to-br from-accent-soft/40 to-surface p-4 shadow-sm ring-1 ring-accent/10">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-bold text-ink">All subjects</p>
                                <p class="mt-1 text-xs font-medium text-ink-muted">
                                    {{ $report['totals']['attended'] }}/{{ $report['totals']['total'] }} sessions
                                </p>
                            </div>
                            <p class="text-lg font-bold tabular-nums text-accent">{{ $report['totals']['cell'] }}</p>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
