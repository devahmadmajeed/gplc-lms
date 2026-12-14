@extends('layouts.app')
@section('title', 'My attendance ? '.config('app.name'))
@section('heading', 'Attendance')
@section('container_class', 'max-w-[95rem]')
@section('content')
    @if (! $student || ! $batch || $sheet === null)
        <x-lms.data-shell title="Portal setup pending">
            <p class="text-sm text-ink-muted">Your student account is not linked to an active class yet.</p>
        </x-lms.data-shell>
    @else
        <x-lms.data-shell title="My attendance ? {{ $sheet['monthLabel'] }}">
            <form method="get" action="{{ route('student.attendance') }}" class="mb-6 flex flex-col gap-4 sm:flex-row sm:flex-wrap sm:items-end">
                <div class="min-w-0 text-sm">
                    <p class="mt-1 break-words font-bold text-ink">{{ $classLabel ?? '—' }}</p>
                </div>
                <label class="block w-full min-w-0 sm:ml-auto sm:w-auto sm:min-w-[12rem]">
                    <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Month</span>
                    <input
                        type="month"
                        name="month"
                        value="{{ $monthValue }}"
                        required
                        class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                        onchange="this.form.submit()"
                    >
                </label>
            </form>

            @if (empty($sheet['rows']))
                <p class="text-sm text-ink-muted">No subjects in this section yet.</p>
            @else
                <div class="student-attendance-scroll overflow-x-auto overflow-y-visible rounded-xl border border-border shadow-sm">
                    <table class="w-max min-w-full border-collapse text-left text-sm">
                        <thead>
                            <tr class="bg-surface-muted/90 text-xs font-bold uppercase tracking-wider text-ink-muted">
                                <th class="student-attendance-subject-col sticky left-0 z-20 border-b border-r border-border bg-surface-muted px-4 py-3 text-left">
                                    Subject
                                </th>
                                @foreach ($sheet['days'] as $day)
                                    <th class="min-w-[2.25rem] border-b border-border px-1 py-3 text-center tabular-nums">{{ $day }}</th>
                                @endforeach
                                <th class="min-w-[3.5rem] border-b border-border px-3 py-3 text-center">%</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/70 bg-surface">
                            @foreach ($sheet['rows'] as $row)
                                @php
                                    $dayMarks = $row['marks'];
                                    $marked = 0;
                                    $present = 0;
                                    foreach ($sheet['days'] as $day) {
                                        if (! isset($dayMarks[$day])) {
                                            continue;
                                        }
                                        $marked++;
                                        if ($dayMarks[$day] === \App\Models\AttendanceEntry::PRESENT) {
                                            $present++;
                                        }
                                    }
                                    $pct = $marked > 0 ? round(($present / $marked) * 100, 1) : null;
                                @endphp
                                <tr class="hover:bg-surface-muted/40">
                                    <td class="student-attendance-subject-col sticky left-0 z-10 border-r border-border bg-surface px-4 py-2.5 align-middle font-semibold text-ink shadow-[4px_0_8px_-2px_rgba(15,23,42,0.08)]">
                                        <span class="block min-w-[8rem] max-w-[16rem] whitespace-normal leading-snug">{{ $row['subject_name'] }}</span>
                                    </td>
                                    @foreach ($sheet['days'] as $day)
                                        @php $status = $dayMarks[$day] ?? null; @endphp
                                        <td class="px-1 py-2.5 text-center align-middle">
                                            @if ($status === \App\Models\AttendanceEntry::PRESENT)
                                                <span class="inline-flex h-6 w-6 items-center justify-center rounded-md bg-emerald-100 text-xs font-bold text-emerald-800" title="Present">P</span>
                                            @elseif ($status === \App\Models\AttendanceEntry::ABSENT)
                                                <span class="inline-flex h-6 w-6 items-center justify-center rounded-md bg-red-100 text-xs font-bold text-red-800" title="Absent">A</span>
                                            @elseif ($status === \App\Models\AttendanceEntry::LEAVE)
                                                <span class="inline-flex h-6 w-6 items-center justify-center rounded-md bg-amber-100 text-xs font-bold text-amber-900" title="Leave">L</span>
                                            @else
                                                <span class="text-ink-muted/40">?</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="px-3 py-2.5 text-center align-middle tabular-nums font-bold text-ink">
                                        {{ $pct !== null ? number_format($pct, 1).'%' : '?' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-lms.data-shell>
    @endif
@endsection

@push('styles')
<style>
    .student-attendance-scroll {
        -webkit-overflow-scrolling: touch;
        scrollbar-width: thin;
    }
    .student-attendance-subject-col {
        width: min(16rem, 38vw);
    }
</style>
@endpush
