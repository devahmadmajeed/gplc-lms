@extends('layouts.app')
@section('title', 'New batch — '.config('app.name'))
@section('heading', 'New batch / class section')
@section('content')
    @include('lms.partials.flash-alerts')
    <div class="mb-6"><a href="{{ route('batches.index') }}#sections" class="text-sm font-semibold text-accent">← Academic setup</a></div>
    <x-lms.data-shell title="Batch details">
        <form method="post" action="{{ route('batches.store') }}" class="grid max-w-lg gap-5">
            @csrf
            <fieldset class="space-y-3 rounded-xl border border-border bg-surface-muted/20 p-4">
                <legend class="px-1 text-xs font-bold uppercase tracking-wide text-ink-muted">1. Annual year</legend>
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Academic year</span>
                    <select name="academic_year_id" required class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                        <option value="">— Select year —</option>
                        @foreach ($years as $y)
                            <option value="{{ $y->id }}" @selected((string) old('academic_year_id') === (string) $y->id)>{{ $y->title }}</option>
                        @endforeach
                    </select>
                </label>
            </fieldset>
            <fieldset class="space-y-3 rounded-xl border border-border bg-surface-muted/20 p-4">
                <legend class="px-1 text-xs font-bold uppercase tracking-wide text-ink-muted">2. Semester</legend>
                <div class="flex flex-wrap gap-4">
                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-border bg-surface px-4 py-3 text-sm font-medium has-[:checked]:border-accent has-[:checked]:ring-1 has-[:checked]:ring-accent">
                        <input type="radio" name="semester_term" value="spring" class="text-accent focus:ring-accent" @checked(old('semester_term') === 'spring') required>
                        Spring
                    </label>
                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-border bg-surface px-4 py-3 text-sm font-medium has-[:checked]:border-accent has-[:checked]:ring-1 has-[:checked]:ring-accent">
                        <input type="radio" name="semester_term" value="fall" class="text-accent focus:ring-accent" @checked(old('semester_term') === 'fall')>
                        Fall
                    </label>
                </div>
                @error('semester_term')
                    <p class="text-xs font-medium text-red-700">{{ $message }}</p>
                @enderror
            </fieldset>
            <fieldset class="space-y-3 rounded-xl border border-border bg-surface-muted/20 p-4">
                <legend class="px-1 text-xs font-bold uppercase tracking-wide text-ink-muted">3. Class &amp; section</legend>
                <label class="block"><span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Level / grade</span>
                    <select name="academic_level_id" required class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                        <option value="">—</option>
                        @foreach ($levels as $l)
                            <option value="{{ $l->id }}" @selected((string) old('academic_level_id') === (string) $l->id)>{{ $l->name }}</option>
                        @endforeach
                    </select></label>
                <label class="block"><span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Section name</span>
                    <input name="name" value="{{ old('name') }}" required maxlength="128" placeholder="e.g. Section A" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm"></label>
            </fieldset>
            <label class="block"><span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Max students (optional)</span>
                <input type="number" name="max_students" value="{{ old('max_students') }}" min="1" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm"></label>
            <label class="flex items-center gap-2 text-sm">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" class="rounded border-border text-accent" @checked(old('is_active', true))>
                Active (shown in admission & transfers)
            </label>
            <div class="rounded-xl border border-border bg-surface-muted/30 p-4">
                <div class="grid gap-3 sm:grid-cols-3">
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-semibold text-ink-muted">Semester start</span>
                        <input type="date" name="semester_starts_on" value="{{ old('semester_starts_on', now()->toDateString()) }}" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-semibold text-ink-muted">Mid-term</span>
                        <input type="date" name="semester_mid_term_on" value="{{ old('semester_mid_term_on', now()->toDateString()) }}" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-semibold text-ink-muted">Semester end</span>
                        <input type="date" name="semester_ends_on" value="{{ old('semester_ends_on', now()->toDateString()) }}" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                    </label>
                </div>
            </div>
            <div class="flex gap-3 border-t border-border pt-4">
                <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white">Save</button>
                <a href="{{ route('batches.index') }}" class="rounded-xl border border-border px-5 py-2.5 text-sm font-semibold">Cancel</a>
            </div>
        </form>
    </x-lms.data-shell>
@endsection
