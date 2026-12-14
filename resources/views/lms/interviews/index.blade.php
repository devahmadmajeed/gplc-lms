@extends('layouts.app')

@section('title', 'Interviews — '.config('app.name'))
@section('heading', 'Interviews')
@section('content')
    @if (session('status'))
        <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
            {{ session('status') }}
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

    @include('lms.interviews.partials.start-session')

    <x-lms.data-shell title="Search & filter saved sessions" class="mt-8">
        <p class="mb-4 text-sm text-ink-muted">Search past interview records by applicant name, or filter saved sessions by date and comment.</p>
        <form
            method="get"
            action="{{ route('interviews.index') }}"
            class="grid gap-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)_minmax(0,1fr)_auto]"
            x-data="lmsLiveFilterForm('lms-interviews-results')"
            @submit.prevent="submitNow()"
        >
            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Student search</span>
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Applicant or father name"
                    class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                    autocomplete="off"
                    @input="queueSubmit()"
                    @search="queueSubmit()"
                    @keydown.enter.prevent="submitNow()"
                >
            </label>
            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Interview date</span>
                <input type="date" name="date" value="{{ $date }}" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20">
            </label>
            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Comment</span>
                <select name="comment_status" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20">
                    <option value="">All comments</option>
                    @foreach ($commentStatusLabels as $value => $label)
                        <option value="{{ $value }}" @selected($commentStatus === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-1">
                <a href="{{ route('interviews.index') }}" class="rounded-xl border border-border px-4 py-2 text-sm font-semibold text-ink-muted hover:text-ink">Clear</a>
                <span x-show="pending" x-cloak class="self-center text-xs font-medium text-ink-muted">Updating…</span>
            </div>
        </form>
    </x-lms.data-shell>

    <div id="lms-interviews-results">
        @include('lms.interviews.partials.index-results')
    </div>

    <x-lms.confirm-modal />
@endsection
