@extends('layouts.app')

@php
    $enrollment = $student->currentEnrollment;
    $batch = $enrollment?->batch;
    $studentPhotoUrl = $student->picturePublicUrl();
@endphp

@section('title', $student->full_name.' — '.config('app.name'))
@section('heading', 'Student profile')
@section('content')
    @if (session('status'))
        <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
            {{ session('status') }}
        </div>
    @endif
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

    @if ($errors->any())
        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (! $student->is_active)
        <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
            This student is <strong>inactive</strong> and has no active class enrollment. Records are kept for history and fees.
        </div>
    @endif

    <div class="mb-6">
        <a href="{{ route('students.index') }}" class="text-sm font-semibold text-accent hover:text-accent-hover">← Back to students</a>
    </div>

    <div class="mb-8 flex flex-wrap items-start gap-4 rounded-2xl border border-border bg-surface p-4 shadow-card sm:p-5">
        <div class="h-14 w-14 shrink-0 overflow-hidden rounded-full border border-border bg-surface-muted ring-1 ring-black/5">
            @if ($studentPhotoUrl)
                <img src="{{ $studentPhotoUrl }}" alt="" class="h-full w-full object-cover" width="56" height="56" loading="lazy" decoding="async">
            @else
                <div class="flex h-full w-full items-center justify-center text-lg font-bold text-ink-muted">
                    {{ mb_strtoupper(mb_substr($student->full_name, 0, 1)) }}
                </div>
            @endif
        </div>
        <div class="min-w-0 flex-1">
            <h1 class="text-xl font-bold tracking-tight text-ink sm:text-2xl">{{ $student->full_name }}</h1>
            <p class="mt-1 text-sm text-ink-muted">
                @if ($enrollment && $batch)
                    Roll {{ \App\Support\StudentRoll::display($enrollment->roll_no) }} · {{ $batch->displayLabel() }}
                @else
                    No active batch
                @endif
            </p>
            <div class="mt-3 flex flex-wrap gap-2 text-sm">
                <a href="{{ route('students.edit', $student) }}" class="rounded-lg border border-border bg-surface-muted px-3 py-1.5 font-semibold text-ink hover:bg-surface-muted/80">Edit details</a>
                <a href="{{ route('students.progress', $student) }}" class="rounded-lg border border-accent/30 bg-accent-soft px-3 py-1.5 font-semibold text-accent hover:bg-accent-soft/80">View academic progress</a>
                <a href="{{ route('students.enrollment-slip.print', $student) }}" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-accent/30 bg-accent-soft px-3 py-1.5 font-semibold text-accent hover:bg-accent-soft/80">Print LMS / WhatsApp slip</a>
                <a href="{{ route('students.fee-record.print', $student) }}" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-border bg-surface-muted px-3 py-1.5 font-semibold text-ink hover:bg-surface-muted/80">Fee ledger</a>
                <a href="{{ route('students.export', $student) }}" class="rounded-lg border border-border bg-surface-muted px-3 py-1.5 font-semibold text-ink hover:bg-surface-muted/80">Export Excel / PDF</a>
            </div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="rounded-2xl border border-border bg-surface p-6 shadow-card lg:col-span-1">
            <div class="mx-auto h-28 w-28 overflow-hidden rounded-2xl border border-border bg-surface-muted shadow-inner ring-1 ring-black/5">
                @if ($studentPhotoUrl)
                    <img
                        src="{{ $studentPhotoUrl }}"
                        alt="{{ $student->full_name }}"
                        width="112"
                        height="112"
                        class="h-full w-full object-cover"
                        loading="lazy"
                        decoding="async"
                    >
                @else
                    <div class="flex h-full w-full items-center justify-center text-2xl font-bold text-ink-muted">
                        {{ mb_strtoupper(mb_substr($student->full_name, 0, 1)) }}
                    </div>
                @endif
            </div>
            <p class="text-center text-sm text-ink-muted">
                @if ($enrollment && $batch)
                    Roll {{ \App\Support\StudentRoll::display($enrollment->roll_no) }} · {{ $batch->displayLabel() }}
                @else
                    No active batch
                @endif
            </p>
            <div class="mt-6 space-y-2 border-t border-border pt-6 text-sm">
                <div class="flex justify-between"><span class="text-ink-muted">Father</span><span class="font-medium">{{ $student->father_name }}</span></div>
                @if ($student->cnic)
                    <div class="flex justify-between"><span class="text-ink-muted">CNIC</span><span class="font-mono font-medium">{{ \App\Support\PakistanCnic::display($student->cnic) }}</span></div>
                @endif
                <div class="flex justify-between gap-4"><span class="shrink-0 text-ink-muted">Student contact</span><span class="text-right font-medium">{{ \App\Support\StudentContactPhones::display($student->student_mobile) }}</span></div>
                <div class="flex justify-between gap-4"><span class="shrink-0 text-ink-muted">Father contact</span><span class="text-right font-medium">{{ \App\Support\StudentContactPhones::display($student->parent_mobile) }}</span></div>
                <div class="flex justify-between"><span class="text-ink-muted">Email</span><span class="font-medium">{{ $student->email ?? '—' }}</span></div>
                @if ($student->address)
                    <div class="border-t border-border/80 pt-2 text-xs text-ink-muted">Address</div>
                    <p class="text-sm leading-relaxed text-ink">{{ $student->address }}</p>
                @endif
                @if ($student->reference_note)
                    <div class="flex justify-between text-xs"><span class="text-ink-muted">Reference</span><span class="font-medium text-ink">{{ $student->reference_note }}</span></div>
                @endif
                <div class="flex justify-between border-t border-border pt-2 text-xs">
                    <span class="text-ink-muted">Directory status</span>
                    @if ($student->is_active)
                        <span class="font-semibold text-emerald-800">Active</span>
                    @else
                        <span class="font-semibold text-ink-muted">Inactive</span>
                    @endif
                </div>
            </div>
            @if ($student->is_active)
                <a
                    href="{{ route('students.transfers', ['student' => $student->id]) }}"
                    class="mt-4 flex w-full items-center justify-center rounded-xl border border-border py-2.5 text-sm font-semibold text-ink transition hover:bg-surface-muted"
                >Transfer to another batch</a>
                <form method="post" action="{{ route('students.deactivate', $student) }}" class="mt-3" onsubmit="return confirm('Deactivate this student? They will be removed from their current class. Fee history stays on file.');">
                    @csrf
                    <button
                        type="submit"
                        class="flex w-full items-center justify-center rounded-xl border border-red-200 bg-red-50 py-2.5 text-sm font-semibold text-red-800 transition hover:bg-red-100"
                    >Deactivate student</button>
                </form>
            @else
                <form method="post" action="{{ route('students.activate', $student) }}" class="mt-4">
                    @csrf
                    <button
                        type="submit"
                        class="flex w-full items-center justify-center rounded-xl bg-accent py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-accent-hover"
                    >Reactivate student</button>
                </form>
            @endif
        </div>
        <div class="space-y-6 lg:col-span-2">
            @include('lms.partials.posted-semester-tuition-summary', [
                'summaries' => $postedSemesterTuitionSummaries ?? [],
                'showEmpty' => true,
                'title' => 'Current semester tuition',
            ])

            @include('lms.students.partials.current-semester-funds', [
                'summary' => $currentEnrollmentFeeSummary ?? null,
            ])

            @if ($student->previousEducations->isNotEmpty())
                <x-lms.data-shell title="Academic record">
                    <div class="divide-y divide-border/80 rounded-xl border border-border">
                        @foreach ($student->previousEducations as $pe)
                            <div class="px-3 py-2.5 text-sm">
                                @php
                                    $parts = array_filter([
                                        $pe->institute_name,
                                        $pe->degree,
                                        $pe->examTypeLabel(),
                                        $pe->year,
                                        $pe->grade_or_marks,
                                        $pe->roll_no ? 'Roll '.$pe->roll_no : null,
                                        $pe->reg_no ? 'Reg '.$pe->reg_no : null,
                                    ]);
                                    $line = implode(' · ', $parts);
                                @endphp
                                <p class="lms-academic-record-view-line" title="{{ $line }}">{{ $line }}</p>
                                @if ($pe->certificatePublicUrl())
                                    <a href="{{ $pe->certificatePublicUrl() }}" target="_blank" class="mt-1 inline-block text-xs font-semibold text-accent hover:text-accent-hover">Certificate</a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </x-lms.data-shell>
            @endif
        </div>
    </div>
@endsection
