@extends('layouts.app')
@section('title', 'Generate challan — '.config('app.name'))
@section('heading', 'Generate challan')
@section('container_class', 'max-w-3xl')
@section('content')
    @if (! $student)
        <x-lms.data-shell title="Account not ready">
            <p class="text-sm text-ink-muted">No student record is linked to your login. After the office connects your admission, you can generate challans here.</p>
        </x-lms.data-shell>
    @else
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <a href="{{ route('student.fee-ledger') }}" class="text-sm font-semibold text-accent hover:text-accent-hover">← Fee ledger</a>
            <a href="{{ route('student.dashboard') }}" class="text-sm font-semibold text-ink-muted hover:text-accent">Dashboard</a>
        </div>

        @include('lms.partials.flash-alerts')
        @if ($errors->has('challan'))
            <p class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">{{ $errors->first('challan') }}</p>
        @endif

        <x-lms.data-shell title="Auto fee challan">
            @if ($currentEnrollment === null)
                <p class="rounded-xl border border-dashed border-border bg-surface-muted/30 px-4 py-8 text-center text-sm text-ink-muted">
                    No current semester enrollment is on file yet.
                </p>
            @else
                <form method="post" action="{{ route('student.challan.print') }}" target="_blank" class="grid gap-4">
                    @csrf
                    <div class="block">
                        <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Semester</span>
                        <p class="rounded-xl border border-border bg-surface-muted/30 px-3 py-2.5 text-sm text-ink">{{ $currentEnrollmentLabel }}</p>
                    </div>

                    <label class="block">
                        <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Tuition installment (this semester)</span>
                        <select name="installment" required class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                            @foreach ([1 => '1st installment', 2 => '2nd installment — half of total remaining', 3 => '3rd installment'] as $value => $label)
                                <option value="{{ $value }}" @selected((int) old('installment', 1) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>

                    @if ($dueDateFixed ?? false)
                        <div class="block max-w-xs">
                            <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Payment due date</span>
                            <p class="rounded-xl border border-border bg-surface-muted/30 px-3 py-2.5 text-sm text-ink">
                                {{ \Illuminate\Support\Carbon::parse($defaultDueOn)->format('d M Y') }}
                            </p>
                            <p class="mt-1 text-xs text-ink-muted">Set by the office — this date is used on your challan.</p>
                            <input type="hidden" name="due_on" value="{{ $defaultDueOn }}">
                        </div>
                    @else
                        <label class="block max-w-xs">
                            <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Payment due date</span>
                            <input type="date" name="due_on" value="{{ old('due_on', $defaultDueOn ?? '') }}" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                        </label>
                    @endif

                    <div class="flex flex-wrap gap-3 border-t border-border pt-4">
                        <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-accent-hover">
                            <x-icons name="printer" class="h-4 w-4" />
                            Print challan
                        </button>
                        <button
                            type="submit"
                            formaction="{{ route('student.challan.download') }}"
                            formtarget="_self"
                            class="inline-flex items-center gap-2 rounded-xl border border-violet-200 bg-violet-100 px-5 py-2.5 text-sm font-semibold text-violet-800 shadow-sm transition hover:bg-violet-200"
                        >
                            <x-icons name="download" class="h-4 w-4" />
                            Download challan
                        </button>
                    </div>
                </form>
            @endif
        </x-lms.data-shell>
    @endif
@endsection
