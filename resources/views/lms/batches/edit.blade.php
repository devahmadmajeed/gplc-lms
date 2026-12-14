@extends('layouts.app')
@section('title', 'Edit batch — '.config('app.name'))
@section('heading', 'Edit batch')
@section('content')
    @include('lms.partials.flash-alerts')
    <div class="mb-6"><a href="{{ route('batches.index') }}" class="text-sm font-semibold text-accent">← Academic setup</a></div>
    <x-lms.data-shell title="Batch settings">
        <form method="post" action="{{ route('batches.update', $batch) }}" class="grid max-w-lg gap-4">
            @csrf @method('PUT')
            <label class="block"><span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Academic year</span>
                <select name="academic_year_id" required class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                    @foreach ($years as $y)
                        <option value="{{ $y->id }}" @selected((string) old('academic_year_id', $batch->academic_year_id) === (string) $y->id)>{{ $y->title }}</option>
                    @endforeach
                </select></label>
            <label class="block"><span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Semester (Spring / Fall)</span>
                @php
                    $term = old('semester_term', $batch->semester_term);
                @endphp
                <select name="semester_term" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                    <option value="" @selected(! in_array((string) $term, ['spring', 'fall'], true))>— Not set (older batches) —</option>
                    <option value="spring" @selected($term === 'spring')>Spring</option>
                    <option value="fall" @selected($term === 'fall')>Fall</option>
                </select>
                <span class="mt-1 block text-[11px] text-ink-muted">Shown in admission and fee dropdowns (e.g. 2025-2026 · Section A — Grade 10 · Fall).</span>
            </label>
            <label class="block"><span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Level</span>
                <select name="academic_level_id" required class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                    @foreach ($levels as $l)
                        <option value="{{ $l->id }}" @selected((string) old('academic_level_id', $batch->academic_level_id) === (string) $l->id)>{{ $l->name }}</option>
                    @endforeach
                </select></label>
            <label class="block"><span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Section name</span>
                <input name="name" value="{{ old('name', $batch->name) }}" required class="w-full rounded-xl border border-border px-3 py-2.5 text-sm"></label>
            <label class="block"><span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Max students</span>
                <input type="number" name="max_students" value="{{ old('max_students', $batch->max_students) }}" min="1" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm"></label>
            <label class="flex items-center gap-2 text-sm">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" class="rounded border-border text-accent" @checked(old('is_active', $batch->is_active))>
                Active
            </label>
            <div class="rounded-xl border border-border bg-surface-muted/30 p-4">
                <div class="grid gap-3 sm:grid-cols-3">
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-semibold text-ink-muted">Semester start</span>
                        <input type="date" name="semester_starts_on" value="{{ old('semester_starts_on', optional($batch->semester_starts_on)->format('Y-m-d') ?: now()->toDateString()) }}" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-semibold text-ink-muted">Mid-term</span>
                        <input type="date" name="semester_mid_term_on" value="{{ old('semester_mid_term_on', optional($batch->semester_mid_term_on)->format('Y-m-d') ?: now()->toDateString()) }}" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-semibold text-ink-muted">Semester end</span>
                        <input type="date" name="semester_ends_on" value="{{ old('semester_ends_on', optional($batch->semester_ends_on)->format('Y-m-d') ?: now()->toDateString()) }}" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                    </label>
                </div>
            </div>
            <p class="text-sm text-ink-muted">Assign class subjects to teachers under <a href="{{ route('teachers.index') }}" class="font-semibold text-accent hover:underline">Teachers</a> (create/edit teacher → Teaching assignments).</p>
            <button type="submit" class="w-fit rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white">Update batch</button>
        </form>
    </x-lms.data-shell>
@endsection
