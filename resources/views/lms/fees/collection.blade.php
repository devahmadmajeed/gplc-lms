@extends('layouts.app')
@section('title', 'Collection sheet — '.config('app.name'))
@section('heading', 'Collection sheet')
@section('content')
    @include('lms.partials.flash-alerts')
    <x-lms.data-shell title="Collection sheet">
        <form method="get" action="{{ route('fees.collection') }}" class="mb-5 flex flex-wrap items-end gap-3">
            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Date</span>
                <input
                    type="date"
                    name="date"
                    value="{{ $date }}"
                    class="w-full min-w-[10rem] rounded-xl border border-border bg-surface px-3 py-2.5 text-sm text-ink focus:border-accent focus:outline-none focus:ring-1 focus:ring-accent"
                >
            </label>
            <button type="submit" class="rounded-xl border border-border bg-surface px-4 py-2.5 text-sm font-semibold text-ink hover:bg-surface-muted">
                Show collection
            </button>
        </form>

        @include('lms.fees.partials.collection-results', compact('payments', 'totalReceived', 'totalTuition', 'totalOther', 'date'))
    </x-lms.data-shell>
@endsection
