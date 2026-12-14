@extends('layouts.app')

@section('title', 'View attendance — '.config('app.name'))
@section('heading', 'View attendance')
@section('content')
    @include('lms.partials.flash-alerts')

    <div class="mb-6 flex flex-wrap items-center gap-3">
        <a href="{{ staff_route('attendance.report') }}" class="text-sm font-semibold text-accent">← Attendance reports</a>
        <a
            href="{{ staff_route('attendance.index', ['edit_session_id' => $session->id]) }}"
            class="rounded-xl border border-border bg-surface px-4 py-2 text-sm font-semibold text-ink shadow-sm hover:bg-surface-muted"
        >Edit attendance</a>
    </div>

    <x-lms.data-shell title="Marked attendance" :contentOverflow="true" :flushTable="true">
        <div class="border-b border-border px-4 py-4 sm:px-5">
            <dl class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Subject</dt>
                    <dd class="mt-0.5 text-sm font-semibold text-ink">{{ $session->subject?->name ?? 'Whole class section' }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Semester</dt>
                    <dd class="mt-0.5 text-sm font-semibold text-ink">{{ $batch->programSemesterLabel() }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Class / section</dt>
                    <dd class="mt-0.5 text-sm font-semibold text-ink">{{ $batch->displayLabel() }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Session date</dt>
                    <dd class="mt-0.5 text-sm font-semibold text-ink">@date($session->session_on)</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Class session</dt>
                    <dd class="mt-0.5 text-sm font-semibold text-ink">{{ $session->sessionNumberLabel() }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Academic year</dt>
                    <dd class="mt-0.5 text-sm font-semibold text-ink">{{ $batch->academicYear?->title ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Students marked</dt>
                    <dd class="mt-0.5 text-sm font-semibold text-ink">{{ count($rows) }}</dd>
                </div>
            </dl>
        </div>

        <div class="lms-bordered-table-wrap">
            <table class="lms-bordered-table lms-bordered-table--flush-top lms-attendance-report-students">
                <colgroup>
                    <col class="lms-col-roll">
                    <col>
                    <col class="lms-col-marked">
                </colgroup>
                <thead>
                    <tr>
                        <th class="lms-attendance-col-roll">Roll no</th>
                        <th>Student name</th>
                        <th>Marked attendance</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td class="lms-attendance-col-roll">
                                <span class="lms-roll-no text-ink">{{ $row['roll'] }}</span>
                            </td>
                            <td class="font-medium text-ink">{{ $row['name'] }}</td>
                            <td @class([
                                'font-medium',
                                'text-emerald-800' => $row['status'] === 'P',
                                'text-red-800' => $row['status'] === 'A',
                                'text-amber-800' => $row['status'] === 'L',
                                'text-ink-muted' => $row['status'] === null,
                            ])>
                                {{ $row['marked_display'] }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="py-8 text-center text-ink-muted">No active students in this section.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-lms.data-shell>
@endsection
