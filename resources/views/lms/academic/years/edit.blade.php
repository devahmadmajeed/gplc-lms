@extends('layouts.app')
@section('title', 'Edit year — '.config('app.name'))
@section('heading', 'Edit academic year')
@section('content')
    @include('lms.partials.flash-alerts')
    <div class="mb-6"><a href="{{ route('batches.index') }}#years" class="text-sm font-semibold text-accent hover:text-accent-hover">← Academic setup</a></div>
    <x-lms.data-shell title="Details">
        <form method="post" action="{{ route('academic.years.update', $academicYear) }}" class="grid max-w-lg gap-4">
            @csrf
            @method('PUT')
            <label class="block"><span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Title</span>
                <input name="title" value="{{ old('title', $academicYear->title) }}" required maxlength="128" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"></label>
            <label class="block"><span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Starts on</span>
                <input type="date" name="starts_on" value="{{ old('starts_on', $academicYear->starts_on?->toDateString()) }}" required class="w-full rounded-xl border border-border px-3 py-2.5 text-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"></label>
            <label class="block"><span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Ends on</span>
                <input type="date" name="ends_on" value="{{ old('ends_on', $academicYear->ends_on?->toDateString()) }}" required class="w-full rounded-xl border border-border px-3 py-2.5 text-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"></label>
            <label class="flex items-center gap-2 text-sm">
                <input type="hidden" name="is_current" value="0">
                <input type="checkbox" name="is_current" value="1" class="rounded border-border text-accent" @checked(old('is_current', $academicYear->is_current))>
                Current year
            </label>
            <div class="flex gap-3 border-t border-border pt-4">
                <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white hover:bg-accent-hover">Update</button>
                <a href="{{ route('batches.index') }}#years" class="rounded-xl border border-border px-5 py-2.5 text-sm font-semibold text-ink">Cancel</a>
            </div>
        </form>
    </x-lms.data-shell>
@endsection
