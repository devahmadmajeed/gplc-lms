@extends('layouts.app')
@section('title', 'Edit subject — '.config('app.name'))
@section('heading', 'Edit subject')
@section('content')
    @include('lms.partials.flash-alerts')
    <div class="mb-6"><a href="{{ route('academic.subjects.index') }}" class="text-sm font-semibold text-accent">← Subjects</a></div>
    <x-lms.data-shell title="{{ $subject->name }}">
        <form method="post" action="{{ route('academic.subjects.update', $subject) }}" class="grid max-w-md gap-4">
            @csrf @method('PUT')
            <label class="block">
                <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Name</span>
                <input name="name" value="{{ old('name', $subject->name) }}" required class="w-full rounded-xl border border-border px-3 py-2.5 text-sm">
            </label>
            <label class="block">
                <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Semester / level</span>
                <select name="academic_level_id" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm">
                    <option value="">— None —</option>
                    @foreach ($levels as $level)
                        <option value="{{ $level->id }}" @selected((string) old('academic_level_id', $subject->academic_level_id) === (string) $level->id)>
                            {{ $level->name }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Code</span>
                <input name="code" value="{{ old('code', $subject->code) }}" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm">
            </label>
            <label class="block">
                <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Sort</span>
                <input type="number" name="sort_order" value="{{ old('sort_order', $subject->sort_order) }}" min="0" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm">
            </label>
            <div class="flex gap-3">
                <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white">Update</button>
                <a href="{{ route('academic.subjects.index') }}" class="rounded-xl border border-border px-5 py-2.5 text-sm font-semibold">Cancel</a>
            </div>
        </form>
    </x-lms.data-shell>
@endsection
