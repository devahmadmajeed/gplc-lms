@extends('layouts.app')
@section('title', 'Exam settings — '.config('app.name'))
@section('heading', 'Exam settings')
@section('content')
    @include('lms.partials.flash-alerts')

    <form method="post" action="{{ staff_route('exam-settings.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        <x-lms.data-shell title="Mid Term passing marks">
            <p class="mb-4 text-sm text-ink-muted">
                Mid Term is out of {{ number_format(\App\Services\ResultCardService::MID_TERM_TOTAL, 0) }}.
                Passing marks are shown above the exam sheet and used for result cards and student exam results.
                Leave blank to use the default ({{ number_format(\App\Services\ResultCardService::DEFAULT_PASS_MARK, 0) }}).
            </p>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Mid Term passing marks</span>
                    <input
                        type="number"
                        name="mid_term_pass_mark"
                        value="{{ old('mid_term_pass_mark', $institute->mid_term_pass_mark ?? \App\Services\ResultCardService::DEFAULT_PASS_MARK) }}"
                        min="0"
                        max="{{ \App\Services\ResultCardService::MID_TERM_TOTAL }}"
                        step="0.01"
                        inputmode="decimal"
                        placeholder="e.g. 12"
                        class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                    >
                    @error('mid_term_pass_mark')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </label>
            </div>
        </x-lms.data-shell>

        <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white shadow-card transition hover:bg-accent-hover">
            Save exam settings
        </button>
    </form>
@endsection
