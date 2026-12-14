@extends('layouts.app')
@section('title', 'Semester fee challan — '.config('app.name'))
@section('heading', 'Semester fee challan')
@section('content')
    @include('lms.partials.flash-alerts')
    <x-lms.data-shell title="Generate semester fee (installments)">
        <form method="post" action="{{ route('fees.monthly-challan.store') }}" class="grid gap-4 md:grid-cols-3">
            @csrf
            <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Student (single)</span>
                <select name="student_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm">
                    <option value="">— none —</option>
                    @foreach ($students as $student)
                        <option value="{{ $student->id }}">{{ $student->full_name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Batch (bulk)</span>
                <select name="batch_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm">
                    <option value="">— none —</option>
                    @foreach ($batches as $batch)
                        <option value="{{ $batch->id }}">{{ $batch->displayLabel() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Reference month</span><input type="month" name="month" class="w-full rounded-xl border border-border px-3 py-2 text-sm" required><span class="mt-1 block text-[11px] text-ink-muted">Used for the challan title and first due date only (full amount is the semester tuition).</span></label>
            <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Semester tuition (total)</span><input type="number" step="1" min="0" name="amount" class="w-full rounded-xl border border-border px-3 py-2 text-sm" required></label>
            <div class="md:col-span-3">
                <button class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white">Generate semester fee</button>
            </div>
        </form>
    </x-lms.data-shell>
@endsection
