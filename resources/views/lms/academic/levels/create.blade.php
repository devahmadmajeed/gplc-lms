@extends('layouts.app')
@section('title', 'Add level — '.config('app.name'))
@section('heading', 'New level')
@section('content')
    @include('lms.partials.flash-alerts')
    <div class="mb-6"><a href="{{ route('academic.levels.index') }}" class="text-sm font-semibold text-accent">← Levels</a></div>
    <x-lms.data-shell title="Details">
        <form method="post" action="{{ route('academic.levels.store') }}" class="grid max-w-md gap-4">
            @csrf
            <label class="block"><span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Name</span>
                <input name="name" value="{{ old('name') }}" required maxlength="128" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm"></label>
            <label class="block"><span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Sort order</span>
                <input type="number" name="sort_order" value="{{ old('sort_order', 0) }}" min="0" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm"></label>
            <div class="flex gap-3"><button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white">Save</button>
                <a href="{{ route('academic.levels.index') }}" class="rounded-xl border border-border px-5 py-2.5 text-sm font-semibold">Cancel</a></div>
        </form>
    </x-lms.data-shell>
@endsection
