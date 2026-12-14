@extends('layouts.app')

@section('title', 'Class / semester transfer — '.config('app.name'))
@section('heading', 'Promote a whole class')
@section('content')
    <div class="mb-6">
        <a href="{{ route('students.index') }}" class="text-sm font-semibold text-accent hover:text-accent-hover">← Back to students</a>
    </div>

    <x-lms.data-shell title="Bulk batch transfer">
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

        <form method="post" action="{{ route('students.bulk-semester-transfer.store') }}" class="space-y-6">
            @csrf
            <div class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="bulk-from" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-ink-muted">Source batch (whole class)</label>
                    <select
                        id="bulk-from"
                        name="from_batch_id"
                        required
                        class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm text-ink shadow-sm outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20"
                    >
                        <option value="">Select batch…</option>
                        @foreach ($batches as $b)
                            <option value="{{ $b->id }}" @selected((string) old('from_batch_id') === (string) $b->id)>
                                {{ $b->displayLabel() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label for="bulk-to" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-ink-muted">Target batch (next semester / section)</label>
                    <select
                        id="bulk-to"
                        name="to_batch_id"
                        required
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
                    <label for="bulk-effective" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-ink-muted">Effective from</label>
                    <input
                        type="date"
                        id="bulk-effective"
                        name="effective_on"
                        required
                        class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm text-ink shadow-sm outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20"
                        value="{{ old('effective_on', now()->toDateString()) }}"
                    >
                </div>

                <div class="flex items-end">
                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-border bg-surface-muted/50 px-4 py-3 text-sm">
                        <input type="hidden" name="preserve_roll_numbers" value="0">
                        <input
                            type="checkbox"
                            name="preserve_roll_numbers"
                            value="1"
                            class="h-4 w-4 rounded border-border text-accent focus:ring-accent/30"
                            @checked(old('preserve_roll_numbers', '1') === '1' || old('preserve_roll_numbers') === true)
                        >
                        <span class="text-ink">Keep the same roll numbers in the target batch</span>
                    </label>
                </div>

                <div class="sm:col-span-2">
                    <label for="bulk-reason" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-ink-muted">Reason (optional)</label>
                    <input
                        type="text"
                        id="bulk-reason"
                        name="reason"
                        value="{{ old('reason') }}"
                        maxlength="500"
                        class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm text-ink shadow-sm outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20"
                        placeholder="e.g. Start of semester 2, promote to Grade 11 Section A"
                    >
                </div>
            </div>

            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-950">
                <strong class="font-semibold">Before you run this:</strong> ensure the target batch exists and roll numbers will not clash (or turn off “keep roll numbers” to auto-assign the next free numeric rolls).
            </div>

            <div class="flex flex-wrap items-center gap-3 border-t border-border pt-5">
                <button
                    type="submit"
                    class="inline-flex items-center justify-center rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-accent-hover"
                >Transfer entire class</button>
                <a href="{{ route('students.transfers') }}" class="text-sm font-semibold text-ink-muted hover:text-ink">Single-student transfer</a>
                <a href="{{ route('students.section-transfer') }}" class="text-sm font-semibold text-ink-muted hover:text-ink">Section transfer (same semester)</a>
                <a href="{{ route('batches.index') }}" class="text-sm font-semibold text-accent hover:text-accent-hover">Manage batches</a>
            </div>
        </form>
    </x-lms.data-shell>
@endsection
