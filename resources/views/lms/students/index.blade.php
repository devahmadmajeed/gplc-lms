@extends('layouts.app')

@section('title', 'Students — '.config('app.name'))
@section('heading', 'Students')
@section('content')
    <div
        x-data="receiveFeesModal({
            dueFormUrl: @js(str_replace('999999999', '__ID__', route('fees.receipts.due-form', ['student' => 999999999]))),
            studentsUrl: @js(route('fees.receipts.students')),
        })"
        @receive-fees.window="openFor($event.detail)"
    >
    @include('lms.partials.flash-alerts')

    @if (session('new_student_credentials'))
        @php
            $creds = session('new_student_credentials');
        @endphp
        <div class="mb-6 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
            <p class="font-semibold">Student portal sign-in (shown once)</p>
            <p class="mt-1"><span class="font-medium">Roll no.:</span> <span class="font-mono">{{ $creds['roll_display'] ?? '—' }}</span></p>
            <p><span class="font-medium">Password:</span> <span class="font-mono">{{ $creds['password'] ?? '' }}</span></p>
            <p class="mt-1 text-xs">Students use the <strong>student sign-in</strong> page with this roll ({{ \App\Support\StudentRoll::prefix() }} prefix optional) and this password. Share securely.</p>
        </div>
    @endif

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2 text-sm">
        <span class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Show:</span>
        <a
            href="{{ route('students.index', array_filter(['status' => 'active', 'q' => $q, 'gender' => $gender ?? '', 'batch_id' => $batchId])) }}"
            class="rounded-lg px-3 py-1.5 font-medium {{ ($status ?? 'active') === 'active' ? 'bg-accent-soft text-accent' : 'text-ink-muted hover:bg-surface-muted' }}"
        >Active</a>
        <a
            href="{{ route('students.index', array_filter(['status' => 'inactive', 'q' => $q, 'gender' => $gender ?? '', 'batch_id' => $batchId])) }}"
            class="rounded-lg px-3 py-1.5 font-medium {{ ($status ?? '') === 'inactive' ? 'bg-accent-soft text-accent' : 'text-ink-muted hover:bg-surface-muted' }}"
        >Inactive</a>
        </div>
        <button
            type="button"
            class="rounded-xl bg-accent px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-accent-hover"
            @click="openFor()"
        >
            Receive fees
        </button>
    </div>

    @include('lms.partials.student-roster-filters', [
        'action' => route('students.index'),
        'resetUrl' => route('students.index', array_filter(['status' => $status])),
        'q' => $q,
        'gender' => $gender ?? '',
        'batchId' => $batchId,
        'batchesForFilter' => $batchesForFilter,
        'hiddenFields' => ['status' => $status],
        'liveTarget' => 'lms-students-results',
        'sectionLabel' => 'Filter By Class',
        'sectionSelectWidth' => 'min-w-[22rem]',
        'searchInGenderRow' => true,
    ])

    <x-lms.data-shell :contentOverflow="true" :flushTable="true">
        <div id="lms-students-results">
            @include('lms.students.partials.index-results', [
                'students' => $students,
                'filterQueryParams' => $filterQueryParams ?? [],
                'status' => $status ?? 'active',
            ])
        </div>
    </x-lms.data-shell>

    @include('lms.students.partials.receive-fees-modal')
    @include('lms.fees.partials.open-receipt-print-tab')
    </div>
@endsection
