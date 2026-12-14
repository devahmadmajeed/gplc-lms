@extends('layouts.app')
@section('title', 'Print attendance sheets — '.config('app.name'))
@section('heading', 'Print attendance sheets')
@section('container_class', 'max-w-[92rem]')
@section('content')
    @include('lms.partials.flash-alerts')

    <div class="mb-6 flex flex-wrap gap-3">
        <a href="{{ staff_route('attendance.index') }}" class="text-sm font-semibold text-accent">← Mark attendance</a>
        <a href="{{ staff_route('attendance.report') }}" class="text-sm font-semibold text-ink-muted hover:text-accent">Attendance reports</a>
    </div>

    <x-lms.data-shell title="Sheet options" class="mb-6">
        <form method="get" action="{{ route('attendance.sheets') }}" class="mb-6 grid gap-4 md:grid-cols-2">
            <label class="block md:col-span-2">
                <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Class section</span>
                <select name="batch_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                    @foreach ($batches as $b)
                        <option value="{{ $b->id }}" @selected((string) $batchId === (string) $b->id)>{{ $b->displayLabel() }}</option>
                    @endforeach
                </select>
            </label>
            <div class="md:col-span-2">
                <button type="submit" class="rounded-xl border border-border bg-surface px-4 py-2.5 text-sm font-semibold text-ink hover:bg-surface-muted">Load subjects</button>
            </div>
        </form>

        <form method="get" action="{{ route('attendance.sheets.print') }}" target="_blank" class="grid gap-4 md:grid-cols-2">
            <input type="hidden" name="batch_id" value="{{ $batchId }}">

            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Month</span>
                <input type="month" name="month" value="{{ $month }}" required class="w-full rounded-xl border border-border px-3 py-2.5 text-sm">
            </label>

            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Sheet type</span>
                <select name="sheet_type" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                    <option value="blank" @selected($sheetType === 'blank')>Blank (no marks)</option>
                    <option value="marked" @selected($sheetType === 'marked')>Marked (from saved attendance)</option>
                </select>
            </label>

            <label class="block md:col-span-2">
                <select name="subject_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm" @disabled(! $batchId)>
                    <option value="">All subjects</option>
                    @foreach ($subjects as $sub)
                        <option value="{{ $sub->id }}" @selected((string) $subjectId === (string) $sub->id)>{{ $sub->name }}</option>
                    @endforeach
                </select>
            </label>

            <div class="md:col-span-2">
                <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white" @disabled(! $batchId)>Open printable sheet</button>
            </div>
        </form>
    </x-lms.data-shell>
@endsection
