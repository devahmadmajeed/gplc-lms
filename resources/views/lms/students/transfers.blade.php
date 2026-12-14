@extends('layouts.app')

@section('title', 'Batch transfer — '.config('app.name'))
@section('heading', 'Batch transfer')
@section('content')
    <div class="mb-6 flex flex-wrap gap-4 text-sm">
        <a href="{{ route('students.index') }}" class="font-semibold text-accent hover:text-accent-hover">← Back to students</a>
        <a href="{{ route('students.section-transfer') }}" class="font-semibold text-ink-muted hover:text-ink">Section transfer (same semester)</a>
    </div>

    <x-lms.data-shell title="Transfer student between batches">
        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <p class="font-semibold">Please fix the following:</p>
                <ul class="mt-2 list-inside list-disc">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="post" action="{{ route('students.transfers.store') }}" class="space-y-6">
            @csrf
            <div class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="transfer-student" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-ink-muted">Student</label>
                    <select
                        id="transfer-student"
                        name="student_id"
                        class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm text-ink shadow-sm outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20"
                        onchange="if (this.value) { window.location.href = '{{ route('students.transfers') }}?student=' + encodeURIComponent(this.value); }"
                    >
                        <option value="">Select student…</option>
                        @foreach ($students as $s)
                            <option value="{{ $s->id }}" @selected((string) old('student_id', $prefillStudentId) === (string) $s->id)>
                                {{ $s->full_name }}
                            </option>
                        @endforeach
                    </select>
                    @if ($prefillStudentId !== null && $prefillStudentId !== '')
                    @endif
                </div>

                <div>
                    <label for="transfer-from" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-ink-muted">Current batch</label>
                    <select
                        id="transfer-from"
                        name="from_batch_id"
                        class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm text-ink shadow-sm outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20"
                    >
                        <option value="">Select…</option>
                        @foreach ($fromEnrollments as $en)
                            <option value="{{ $en->batch_id }}" @selected((string) old('from_batch_id') === (string) $en->batch_id)>
                                {{ $en->batch->displayLabel() }} (roll {{ \App\Support\StudentRoll::display($en->roll_no) }})
                            </option>
                        @endforeach
                    </select>
                    @if ($fromEnrollments->isEmpty() && ($prefillStudentId === null || $prefillStudentId === ''))
                    @elseif ($fromEnrollments->isEmpty())
                        <p class="mt-1.5 text-xs text-amber-700">This student has no active batch enrollment.</p>
                    @endif
                </div>

                <div>
                    <label for="transfer-to" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-ink-muted">Target batch</label>
                    <select
                        id="transfer-to"
                        name="to_batch_id"
                        class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm text-ink shadow-sm outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20"
                    >
                        <option value="">Select target batch…</option>
                        @foreach ($batches as $b)
                            <option value="{{ $b->id }}" @selected((string) old('to_batch_id') === (string) $b->id)>
                                {{ $b->displayLabel() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="transfer-roll" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-ink-muted">New roll in target batch</label>
                    <input
                        type="text"
                        id="transfer-roll"
                        name="new_roll_no"
                        value="{{ old('new_roll_no') }}"
                        maxlength="32"
                        class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm text-ink shadow-sm outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20"
                        placeholder="e.g. 305"
                        required
                    >
                </div>

                <div>
                    <label for="transfer-effective" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-ink-muted">Effective from</label>
                    <input
                        type="date"
                        id="transfer-effective"
                        name="effective_on"
                        class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm text-ink shadow-sm outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20"
                        value="{{ old('effective_on', now()->toDateString()) }}"
                        required
                    >
                </div>

                <div class="sm:col-span-2">
                    <label for="transfer-reason" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-ink-muted">Reason (optional)</label>
                    <input
                        type="text"
                        id="transfer-reason"
                        name="reason"
                        value="{{ old('reason') }}"
                        maxlength="500"
                        class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm text-ink shadow-sm outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20"
                        placeholder="e.g. Parent request, academic realignment"
                    >
                </div>
            </div>

            <div class="rounded-xl border border-border bg-surface-muted/60 px-4 py-3 text-xs text-ink-muted">
                <strong class="font-semibold text-ink">Note:</strong> Fee plans and attendance history stay on the student record; review finance and class records after a move.
            </div>

            <div class="flex flex-wrap items-center gap-3 border-t border-border pt-5">
                <button
                    type="submit"
                    class="inline-flex items-center justify-center rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-accent-hover"
                >Complete transfer</button>
                <a href="{{ route('batches.index') }}" class="text-sm font-semibold text-accent hover:text-accent-hover">Manage batches</a>
            </div>
        </form>
    </x-lms.data-shell>
@endsection
