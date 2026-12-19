@extends('layouts.app')

@section('title', 'Edit enquiry — '.config('app.name'))
@section('heading', 'Edit enquiry')
@section('content')
    @php
        $fromInterviews = ($returnTo ?? null) === 'interviews';
        $cancelUrl = $cancelUrl ?? ($fromInterviews ? route('interviews.index') : route('enquiries.index'));
    @endphp
    <div class="mb-6">
        <a href="{{ $cancelUrl }}" class="text-sm font-semibold text-accent hover:text-accent-hover">
            @if (! empty($interviewSessionId))
                ← Back to interview sheet
            @elseif ($fromInterviews)
                ← Back to interviews
            @else
                ← Back to enquiries
            @endif
        </a>
    </div>

    @if (session('status'))
        <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
            {{ session('status') }}
        </div>
    @endif

    <x-lms.data-shell title="Lead details">
        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="post" action="{{ route('enquiries.update', $enquiry) }}" class="grid {{ $fromInterviews ? 'max-w-6xl' : 'max-w-xl' }} gap-4">
            @csrf
            @method('PATCH')
            @if ($fromInterviews)
                <input type="hidden" name="_return" value="interviews">
            @endif
            @if (! empty($interviewSessionId))
                <input type="hidden" name="_interview_session_id" value="{{ $interviewSessionId }}">
            @endif

            <p class="text-sm text-ink-muted">Application number <span class="font-mono font-semibold text-ink">{{ $enquiry->application_number ?: '—' }}</span></p>

            @if ($fromInterviews)
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Child / applicant name</span>
                        <input
                            type="text"
                            name="child_name"
                            value="{{ old('child_name', $enquiry->child_name) }}"
                            required
                            maxlength="255"
                            class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                        >
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Father name <span class="font-normal normal-case text-ink-muted">(optional)</span></span>
                        <input
                            type="text"
                            name="father_name"
                            value="{{ old('father_name', $enquiry->father_name) }}"
                            maxlength="255"
                            class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                        >
                    </label>
                </div>
                <label class="block max-w-md">
                    <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Pipeline status</span>
                    <select
                        name="status"
                        required
                        class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                    >
                        @foreach (\App\Models\Enquiry::statusLabels() as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $enquiry->status) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="grid gap-4 lg:grid-cols-2">
                    <div class="rounded-xl border border-border bg-surface-muted/40 p-4">
                        <h3 class="mb-3 text-xs font-semibold uppercase tracking-wide text-ink-muted">Qualification status</h3>
                        @include('lms.enquiries.partials.academic-track-fields', ['enquiry' => $enquiry])
                    </div>
                    <div class="rounded-xl border border-border bg-surface-muted/40 p-4">
                        <h3 class="mb-3 text-xs font-semibold uppercase tracking-wide text-ink-muted">Interview sheet data</h3>
                        @include('lms.enquiries.partials.interview-sheet-fields', ['enquiry' => $enquiry])
                    </div>
                </div>
            @else
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Child / applicant name</span>
                    <input
                        type="text"
                        name="child_name"
                        value="{{ old('child_name', $enquiry->child_name) }}"
                        required
                        maxlength="255"
                        class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                    >
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Father name <span class="font-normal normal-case text-ink-muted">(optional)</span></span>
                    <input
                        type="text"
                        name="father_name"
                        value="{{ old('father_name', $enquiry->father_name) }}"
                        maxlength="255"
                        class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                    >
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Date of birth <span class="font-normal normal-case text-ink-muted">(optional)</span></span>
                    <input
                        type="date"
                        name="date_of_birth"
                        value="{{ old('date_of_birth', $enquiry->date_of_birth?->toDateString()) }}"
                        data-lms-date-no-default="1"
                        class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                    >
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Mobile <span class="font-normal normal-case text-ink-muted">(optional)</span></span>
                    <input
                        type="tel"
                        name="mobile"
                        value="{{ old('mobile', $enquiry->mobile) }}"
                        maxlength="32"
                        class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                    >
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Email <span class="font-normal normal-case text-ink-muted">(optional)</span></span>
                    <input
                        type="email"
                        name="email"
                        value="{{ old('email', $enquiry->email) }}"
                        maxlength="255"
                        class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                    >
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Pipeline status</span>
                    <select
                        name="status"
                        required
                        class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                    >
                        @foreach (\App\Models\Enquiry::statusLabels() as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $enquiry->status) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="rounded-xl border border-border bg-surface-muted/40 p-4">
                    <h3 class="mb-3 text-xs font-semibold uppercase tracking-wide text-ink-muted">Qualification status</h3>
                    @include('lms.enquiries.partials.academic-track-fields', ['enquiry' => $enquiry])
                </div>
                <div class="rounded-xl border border-border bg-surface-muted/40 p-4">
                    <h3 class="mb-3 text-xs font-semibold uppercase tracking-wide text-ink-muted">Interview sheet data</h3>
                    <p class="mb-4 text-sm text-ink-muted">These values appear on the printed interview sheet for this applicant.</p>
                    @include('lms.enquiries.partials.interview-sheet-fields', ['enquiry' => $enquiry])
                </div>
            @endif

            <label class="block">
                <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Notes <span class="font-normal normal-case text-ink-muted">(optional)</span></span>
                <textarea
                    name="notes"
                    rows="3"
                    maxlength="2000"
                    class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                >{{ old('notes', $enquiry->notes) }}</textarea>
            </label>
            <div class="flex flex-wrap gap-3 border-t border-border pt-4">
                <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-accent-hover">Save changes</button>
                <a href="{{ $cancelUrl }}" class="rounded-xl border border-border px-5 py-2.5 text-sm font-semibold text-ink shadow-sm transition hover:border-border-strong">Cancel</a>
            </div>
        </form>
    </x-lms.data-shell>
@endsection
