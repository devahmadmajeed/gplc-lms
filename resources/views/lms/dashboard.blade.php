@extends('layouts.app')

@section('title', 'Dashboard — '.config('app.name'))
@section('heading', 'Dashboard')
@section('container_class', 'max-w-[100rem]')

@section('content')
    @include('lms.partials.flash-alerts')

    {{-- Light hero + dark text: avoids white-on-white if gradient utilities fail in build --}}
    <div class="relative mb-8 overflow-hidden rounded-3xl border border-border bg-gradient-to-br from-slate-100 via-white to-blue-50 p-6 shadow-float ring-1 ring-slate-200/90 sm:p-8">
        <div class="pointer-events-none absolute inset-0 opacity-[0.07] [background-image:radial-gradient(circle_at_20%_20%,#2563eb_0%,transparent_45%),radial-gradient(circle_at_80%_80%,#7c3aed_0%,transparent_40%)]"></div>
        <div class="relative flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-sm font-semibold text-accent">Welcome back</p>
                <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ auth()->user()->name }}</h2>
                <p class="mt-2 max-w-xl text-sm leading-relaxed text-slate-600">{{ now()->format('l') }}, @date(now())</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('students.create') }}" class="rounded-xl bg-accent px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-accent-hover">New admission</a>
                <a href="{{ route('fees.receipts') }}" class="rounded-xl border border-border bg-surface px-4 py-2 text-sm font-semibold text-ink shadow-sm transition hover:bg-surface-muted">Post receipt</a>
            </div>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="group relative overflow-hidden rounded-2xl border border-sky-200 bg-gradient-to-br from-sky-50 to-white p-5 shadow-card ring-1 ring-sky-100/80">
            <div class="absolute -right-6 -top-6 h-24 w-24 rounded-full bg-sky-400/20 blur-2xl transition group-hover:bg-sky-400/30"></div>
            <div class="relative flex items-start justify-between gap-2">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-sky-700">Active enrollments</p>
                    <p class="mt-3 text-4xl font-bold tabular-nums tracking-tight text-sky-950">{{ number_format($activeStudentsCount) }}</p>
                    <p class="mt-2 text-xs text-sky-800/80">Students with an active class · {{ number_format($totalStudents) }} total records</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-500 text-white shadow-md">
                    <x-icons name="users" class="h-6 w-6" />
                </span>
            </div>
            <a href="{{ route('students.index') }}" class="relative mt-4 inline-flex text-xs font-semibold text-sky-700 hover:text-sky-900">View students →</a>
        </div>

        <div class="group relative overflow-hidden rounded-2xl border border-emerald-200 bg-gradient-to-br from-emerald-50 to-white p-5 shadow-card ring-1 ring-emerald-100/80">
            <div class="absolute -right-6 -top-6 h-24 w-24 rounded-full bg-emerald-400/20 blur-2xl transition group-hover:bg-emerald-400/30"></div>
            <div class="relative flex items-start justify-between gap-2">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-800">Fee collected today</p>
                    <p class="mt-3 text-3xl font-bold tabular-nums tracking-tight text-emerald-950 sm:text-4xl">@money($feeToday)</p>
                    <p class="mt-2 text-xs text-emerald-900/75">
                        @date(now()) · {{ number_format($feeTodayReceiptCount) }} {{ Str::plural('receipt', $feeTodayReceiptCount) }}
                    </p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-500 text-white shadow-md">
                    <x-icons name="banknotes" class="h-6 w-6" />
                </span>
            </div>
            <a href="{{ route('fees.collection', ['date' => now()->toDateString()]) }}" class="relative mt-4 inline-flex text-xs font-semibold text-emerald-800 hover:text-emerald-950">Collection sheet →</a>
        </div>

        <div class="group relative overflow-hidden rounded-2xl border border-violet-200 bg-gradient-to-br from-violet-50 to-white p-5 shadow-card ring-1 ring-violet-100/80">
            <div class="absolute -right-6 -top-6 h-24 w-24 rounded-full bg-violet-400/20 blur-2xl transition group-hover:bg-violet-400/30"></div>
            <div class="relative flex items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-violet-800">Today&apos;s attendance</p>
                    <div class="mt-3 grid grid-cols-2 gap-3">
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50/80 px-3 py-2">
                            <p class="text-[10px] font-bold uppercase tracking-wide text-emerald-800">Present</p>
                            <p class="mt-1 text-2xl font-bold tabular-nums text-emerald-950">{{ number_format($attendanceToday['present'] ?? 0) }}</p>
                        </div>
                        <div class="rounded-xl border border-red-200 bg-red-50/80 px-3 py-2">
                            <p class="text-[10px] font-bold uppercase tracking-wide text-red-800">Absent</p>
                            <p class="mt-1 text-2xl font-bold tabular-nums text-red-950">{{ number_format($attendanceToday['absent'] ?? 0) }}</p>
                        </div>
                    </div>
                    <p class="mt-2 text-xs text-violet-900/75">
                        @date(now())
                        @if ($attendanceToday['not_marked'] ?? false)
                            · Attendance not marked yet
                        @elseif (($attendanceToday['percentage'] ?? null) !== null)
                            · {{ number_format($attendanceToday['percentage'], 1) }}% present
                        @endif
                        · {{ number_format($attendanceToday['total'] ?? 0) }} active students
                        @unless ($attendanceToday['not_marked'] ?? false)
                            - Marked Today {{ number_format($attendanceToday['marked'] ?? 0) }}
                        @endunless
                    </p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-violet-500 text-white shadow-md">
                    <x-icons name="check-circle" class="h-6 w-6" />
                </span>
            </div>
            <a href="{{ route('attendance.report', ['preset' => 'today']) }}" class="relative mt-4 inline-flex text-xs font-semibold text-violet-800 hover:text-violet-950">Attendance reports →</a>
        </div>

        <div class="group relative overflow-hidden rounded-2xl border border-amber-200 bg-gradient-to-br from-amber-50 to-white p-5 shadow-card ring-1 ring-amber-100/80">
            <div class="absolute -right-6 -top-6 h-24 w-24 rounded-full bg-amber-400/20 blur-2xl transition group-hover:bg-amber-400/30"></div>
            <div class="relative flex items-start justify-between gap-2">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-amber-900">Open enquiries</p>
                    <p class="mt-3 text-4xl font-bold tabular-nums tracking-tight text-amber-950">{{ number_format($openEnquiriesCount) }}</p>
                    <p class="mt-2 text-xs text-amber-900/75">New / contacted / visit — not converted or lost</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-500 text-white shadow-md">
                    <x-icons name="chat" class="h-6 w-6" />
                </span>
            </div>
            <a href="{{ route('enquiries.index') }}" class="relative mt-4 inline-flex text-xs font-semibold text-amber-900 hover:text-amber-950">Enquiries →</a>
        </div>
    </div>

    <div class="mt-6 flex flex-wrap gap-3">
        <span class="inline-flex items-center gap-2 rounded-full border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-ink shadow-sm">
            <span class="h-2 w-2 rounded-full bg-blue-500"></span> {{ number_format($activeBatchesCount) }} active batches
        </span>
        <span class="inline-flex items-center gap-2 rounded-full border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-ink shadow-sm">
            <span class="h-2 w-2 rounded-full bg-indigo-500"></span> {{ number_format($teachersCount) }} teacher accounts
        </span>
        <span class="inline-flex items-center gap-2 rounded-full border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-ink shadow-sm">
            <span class="h-2 w-2 rounded-full bg-teal-500"></span> {{ number_format($assignmentsOpen) }} open assignments
        </span>
        <span class="inline-flex items-center gap-2 rounded-full border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-ink shadow-sm">
            <span class="h-2 w-2 rounded-full bg-fuchsia-500"></span> {{ number_format($quizzesUpcoming) }} upcoming quizzes
        </span>
        <span class="inline-flex items-center gap-2 rounded-full border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-ink shadow-sm">
            <span class="h-2 w-2 rounded-full bg-orange-500"></span> {{ number_format($sessionsToday) }} attendance sessions today
        </span>
    </div>

    <div class="mt-10 grid gap-6 lg:grid-cols-12">
        <div class="lg:col-span-7 space-y-6">
            <div class="rounded-2xl border border-border bg-surface p-5 shadow-card sm:p-6">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-semibold text-ink">Fee collection</h3>
                    </div>
                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide text-emerald-800">6 months</span>
                </div>
                <div class="relative h-72 w-full">
                    <canvas id="chartFeeCollection" aria-label="Fee collection chart"></canvas>
                </div>
            </div>

            <div class="rounded-2xl border border-border bg-surface p-5 shadow-card sm:p-6">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-semibold text-ink">Attendance trend</h3>
                    </div>
                    <span class="rounded-full bg-violet-100 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide text-violet-800">14 days</span>
                </div>
                <div class="relative h-64 w-full">
                    <canvas id="chartAttendanceTrend" aria-label="Attendance trend chart"></canvas>
                </div>
            </div>
        </div>

        <div class="lg:col-span-5 space-y-6">
            <div class="rounded-2xl border border-border bg-surface p-5 shadow-card sm:p-6">
                <div class="mb-4">
                    <h3 class="text-base font-semibold text-ink">Students by section</h3>
                </div>
                @if (count($enrollmentChartLabels) > 0)
                    <div class="relative mx-auto h-64 max-w-xs sm:h-72">
                        <canvas id="chartEnrollmentMix" aria-label="Enrollment by section"></canvas>
                    </div>
                @else
                    <p class="rounded-xl border border-dashed border-border bg-surface-muted/40 py-12 text-center text-sm text-ink-muted">No active enrollments yet — admit students to see distribution.</p>
                @endif
            </div>

            <x-lms.data-shell title="Shortcuts">
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ([
                        ['href' => route('students.create'), 'label' => 'Register student', 'desc' => 'Admission & fee plan', 'ring' => 'ring-violet-500/20 hover:bg-violet-50'],
                        ['href' => route('fees.challans'), 'label' => 'Challans', 'desc' => 'Print bank slips', 'ring' => 'ring-sky-500/20 hover:bg-sky-50'],
                        ['href' => route('attendance.index'), 'label' => 'Attendance', 'desc' => 'Mark by class', 'ring' => 'ring-teal-500/20 hover:bg-teal-50'],
                        ['href' => route('batches.index'), 'label' => 'Batches', 'desc' => 'Sections & teachers', 'ring' => 'ring-amber-500/20 hover:bg-amber-50'],
                    ] as $link)
                        <a href="{{ $link['href'] }}" class="flex flex-col rounded-xl border border-border bg-surface-muted/30 p-3 ring-1 transition {{ $link['ring'] }} hover:border-accent/25">
                            <span class="text-sm font-semibold text-ink">{{ $link['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </x-lms.data-shell>
        </div>
    </div>

    <div class="mt-10 grid gap-6 lg:grid-cols-3">
        <x-lms.data-shell title="Recent receipts">
            @if ($recentPayments->isEmpty())
                <p class="text-sm text-ink-muted">No receipts yet.</p>
            @else
                <ul class="divide-y divide-border/80">
                    @foreach ($recentPayments as $pay)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-3 first:pt-0 last:pb-0">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-ink">{{ $pay->student?->full_name ?? 'Student #'.$pay->student_id }}</p>
                            </div>
                            <span class="shrink-0 font-mono text-sm font-bold text-emerald-700">@money((float) $pay->amount)</span>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('fees.receipts') }}" class="mt-3 inline-flex text-xs font-semibold text-accent">All receipts →</a>
            @endif
        </x-lms.data-shell>

        <x-lms.data-shell title="Latest enquiries">
            @if ($recentEnquiries->isEmpty())
                <p class="text-sm text-ink-muted">No enquiries recorded.</p>
            @else
                <ul class="divide-y divide-border/80">
                    @foreach ($recentEnquiries as $enq)
                        <li class="py-3 first:pt-0 last:pb-0">
                            <p class="text-sm font-medium text-ink">{{ $enq->child_name }}</p>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('enquiries.index') }}" class="mt-3 inline-flex text-xs font-semibold text-accent">Open enquiries →</a>
            @endif
        </x-lms.data-shell>

        <x-lms.data-shell title="Recent attendance sessions">
            @if ($recentAttendanceSessions->isEmpty())
                <p class="text-sm text-ink-muted">No sessions saved yet.</p>
            @else
                <ul class="divide-y divide-border/80">
                    @foreach ($recentAttendanceSessions as $sess)
                        <li class="py-3 first:pt-0 last:pb-0">
                            <p class="text-sm font-medium text-ink">{{ $sess->batch?->displayLabel() ?? 'Class' }}</p>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('attendance.index') }}" class="mt-3 inline-flex text-xs font-semibold text-accent">Mark attendance →</a>
            @endif
        </x-lms.data-shell>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') return;

    const fmtMoney = (v) => new Intl.NumberFormat(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(v);

    const feeLabels = @json($feeChartLabels);
    const feeValues = @json($feeChartValues);
    const elFee = document.getElementById('chartFeeCollection');
    if (elFee && feeLabels.length) {
        new Chart(elFee, {
            type: 'bar',
            data: {
                labels: feeLabels,
                datasets: [{
                    label: 'Collected',
                    data: feeValues,
                    borderRadius: 8,
                    backgroundColor: ['rgba(37, 99, 235, 0.85)', 'rgba(59, 130, 246, 0.85)', 'rgba(14, 165, 233, 0.85)', 'rgba(99, 102, 241, 0.85)', 'rgba(139, 92, 246, 0.85)', 'rgba(6, 182, 212, 0.85)'],
                    borderWidth: 0,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => ' ' + fmtMoney(ctx.raw),
                        },
                    },
                },
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#64748b', font: { size: 11 } } },
                    y: {
                        beginAtZero: true,
                        ticks: { color: '#64748b', font: { size: 11 } },
                        grid: { color: 'rgba(148, 163, 184, 0.25)' },
                    },
                },
            },
        });
    }

    const attLabels = @json($attendanceDailyLabels);
    const attRates = @json($attendanceDailyRates);
    const elAtt = document.getElementById('chartAttendanceTrend');
    if (elAtt && attLabels.length) {
        new Chart(elAtt, {
            type: 'line',
            data: {
                labels: attLabels,
                datasets: [{
                    label: '% Present',
                    data: attRates,
                    tension: 0.35,
                    fill: true,
                    borderColor: 'rgb(139, 92, 246)',
                    backgroundColor: 'rgba(139, 92, 246, 0.12)',
                    pointRadius: 3,
                    pointBackgroundColor: 'rgb(124, 58, 237)',
                    spanGaps: true,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => {
                                const v = ctx.raw;
                                return v == null ? ' No data' : ' ' + v + '% present';
                            },
                        },
                    },
                },
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#64748b', maxRotation: 45, font: { size: 10 } } },
                    y: {
                        min: 0,
                        max: 100,
                        ticks: { callback: (v) => v + '%', color: '#64748b', font: { size: 11 } },
                        grid: { color: 'rgba(148, 163, 184, 0.25)' },
                    },
                },
            },
        });
    }

    const mixLabels = @json($enrollmentChartLabels);
    const mixValues = @json($enrollmentChartValues);
    const elMix = document.getElementById('chartEnrollmentMix');
    if (elMix && mixLabels.length) {
        new Chart(elMix, {
            type: 'doughnut',
            data: {
                labels: mixLabels,
                datasets: [{
                    data: mixValues,
                    backgroundColor: [
                        '#2563eb', '#7c3aed', '#059669', '#ea580c', '#db2777',
                        '#0891b2', '#ca8a04', '#4f46e5',
                    ],
                    borderWidth: 2,
                    borderColor: '#ffffff',
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 12, padding: 10, font: { size: 11 } },
                    },
                },
            },
        });
    }
});
</script>
@endpush
