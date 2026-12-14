@extends('layouts.app')

@php
    $fromInterviews = ($returnTo ?? null) === 'interviews';
@endphp

@section('title', $fromInterviews ? 'New applicant — '.config('app.name') : 'New enquiry — '.config('app.name'))
@section('heading', $fromInterviews ? 'New applicant' : 'New enquiry')
@section('content')
    <div class="mb-6">
        @if ($fromInterviews)
            <a href="{{ route('interviews.index') }}" class="text-sm font-semibold text-accent hover:text-accent-hover">← Back to interviews</a>
        @else
            <a href="{{ route('enquiries.index') }}" class="text-sm font-semibold text-accent hover:text-accent-hover">← Back to enquiries</a>
        @endif
    </div>

    <x-lms.data-shell :title="$fromInterviews ? 'Applicant details' : 'Lead details'">
        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="post" action="{{ route('enquiries.store') }}" class="grid {{ $fromInterviews ? 'max-w-6xl' : 'max-w-xl' }} gap-4">
            @csrf
            @if ($fromInterviews)
                <input type="hidden" name="_return" value="interviews">
            @endif

            @if ($fromInterviews)
                @include('lms.enquiries.partials.applicant-name-rows', ['applicantRows' => $applicantRows ?? []])
            @else
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Child / applicant name</span>
                    <input
                        type="text"
                        name="child_name"
                        value="{{ old('child_name') }}"
                        required
                        maxlength="255"
                        class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                        placeholder="As parent gave it"
                    >
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Father name <span class="font-normal normal-case text-ink-muted">(optional)</span></span>
                    <input
                        type="text"
                        name="father_name"
                        value="{{ old('father_name') }}"
                        maxlength="255"
                        class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                    >
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Date of birth <span class="font-normal normal-case text-ink-muted">(optional)</span></span>
                    <input
                        type="date"
                        name="date_of_birth"
                        value="{{ old('date_of_birth') }}"
                        data-lms-date-no-default="1"
                        class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                    >
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Mobile <span class="font-normal normal-case text-ink-muted">(optional)</span></span>
                    <input
                        type="tel"
                        name="mobile"
                        value="{{ old('mobile') }}"
                        maxlength="32"
                        class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                    >
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Email <span class="font-normal normal-case text-ink-muted">(optional)</span></span>
                    <input
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        maxlength="255"
                        class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                    >
                </label>
                <div class="rounded-xl border border-border bg-surface-muted/40 p-4">
                    <h3 class="mb-3 text-xs font-semibold uppercase tracking-wide text-ink-muted">Qualification status</h3>
                    @include('lms.enquiries.partials.academic-track-fields')
                </div>
                <div class="rounded-xl border border-border bg-surface-muted/40 p-4">
                    <h3 class="mb-3 text-xs font-semibold uppercase tracking-wide text-ink-muted">Interview sheet data</h3>
                    @include('lms.enquiries.partials.interview-sheet-fields')
                </div>
            @endif

            <label class="block">
                <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Notes <span class="font-normal normal-case text-ink-muted">(optional)</span></span>
                <textarea
                    name="notes"
                    rows="3"
                    maxlength="2000"
                    class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                    placeholder="Source, preferred class, follow-up date…"
                >{{ old('notes') }}</textarea>
            </label>
            <div class="flex flex-wrap gap-3 border-t border-border pt-4">
                <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-accent-hover">
                    {{ $fromInterviews ? 'Save applicants' : 'Save enquiry' }}
                </button>
                @if ($fromInterviews)
                    <a href="{{ route('interviews.index') }}" class="rounded-xl border border-border px-5 py-2.5 text-sm font-semibold text-ink shadow-sm transition hover:border-border-strong">Cancel</a>
                @else
                    <a href="{{ route('enquiries.index') }}" class="rounded-xl border border-border px-5 py-2.5 text-sm font-semibold text-ink shadow-sm transition hover:border-border-strong">Cancel</a>
                @endif
            </div>
        </form>
    </x-lms.data-shell>
@endsection
