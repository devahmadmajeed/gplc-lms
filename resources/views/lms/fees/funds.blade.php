@extends('layouts.app')
@section('title', 'Semester funds — '.config('app.name'))
@section('heading', 'Semester funds')
@section('content')
    @include('lms.partials.flash-alerts')
    <div class="grid gap-6 lg:grid-cols-2">
        <x-lms.data-shell title="Add / update fund type">
            <form method="post" action="{{ route('fees.funds.types.store') }}" class="space-y-3">
                @csrf
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Fund type name</span>
                    <input type="text" name="name" class="w-full rounded-xl border border-border px-3 py-2 text-sm" placeholder="e.g. College Fund" required>
                </label>
                <label class="block">
                    <input type="number" step="1" min="0" name="default_amount" class="w-full rounded-xl border border-border px-3 py-2 text-sm">
                </label>
                <label class="inline-flex items-center gap-2 text-sm text-ink">
                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-border">
                    Active (appears in fund dropdowns)
                </label>
                <button class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white">Save fund type</button>
            </form>
        </x-lms.data-shell>

        <x-lms.data-shell title="Quick post fund (single type)">
            <form method="post" action="{{ route('fees.funds.store') }}" class="space-y-3">
                @csrf
                <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Target type</span>
                    <select name="target_type" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" required>
                        <option value="student">Single student</option>
                        <option value="batch">Whole class / batch</option>
                    </select>
                </label>
                <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Student (if single)</span>
                    <select name="student_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm">
                        <option value="">— none —</option>
                        @foreach ($students as $student)
                            <option value="{{ $student->id }}">{{ $student->full_name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Bill to semester (optional — next / future section)</span>
                    <select name="billing_batch_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm">
                        <option value="">— Current section only —</option>
                        @foreach ($batches as $batch)
                            <option value="{{ $batch->id }}">{{ $batch->displayLabel() }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Batch (if whole class)</span>
                    <select name="batch_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm">
                        <option value="">— none —</option>
                        @foreach ($batches as $batch)
                            <option value="{{ $batch->id }}">{{ $batch->displayLabel() }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Fund type</span>
                    <select name="fee_fund_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" required>
                        <option value="">Select fund type</option>
                        @foreach ($funds as $fund)
                            @if ($fund->is_active)
                                <option value="{{ $fund->id }}">{{ $fund->name }}</option>
                            @endif
                        @endforeach
                    </select>
                </label>
                <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Amount override (optional)</span><input type="number" step="1" min="0" name="amount" class="w-full rounded-xl border border-border px-3 py-2 text-sm"></label>
                <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Due on</span><input type="date" name="due_on" value="{{ old('due_on', now()->toDateString()) }}" class="w-full rounded-xl border border-border px-3 py-2 text-sm"></label>
                <button class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white">Post semester fund</button>
            </form>
        </x-lms.data-shell>
        <x-lms.data-shell title="Configured fund types" class="lg:col-span-2">
            <ul class="divide-y divide-border text-sm">
                @forelse ($funds as $fund)
                    <li class="py-3">
                        <form method="post" action="{{ route('fees.funds.types.update', $fund) }}" class="grid gap-2 md:grid-cols-12 md:items-end">
                            @csrf
                            @method('PUT')
                            <label class="md:col-span-5">
                                <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Fund type</span>
                                <input type="text" name="name" value="{{ $fund->name }}" class="w-full rounded-xl border border-border px-3 py-2 text-sm" required>
                            </label>
                            <label class="md:col-span-3">
                                <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Default amount</span>
                                <input type="number" step="1" min="0" name="default_amount" value="{{ (int) round((float) $fund->default_amount) }}" class="w-full rounded-xl border border-border px-3 py-2 text-sm" required>
                            </label>
                            <label class="md:col-span-2 inline-flex items-center gap-2 pb-2 text-sm text-ink">
                                <input type="checkbox" name="is_active" value="1" @checked($fund->is_active) class="rounded border-border">
                                Active
                            </label>
                            <div class="md:col-span-2">
                                <button class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-xs font-semibold text-ink hover:bg-surface-muted">Update</button>
                            </div>
                        </form>
                    </li>
                @empty
                    <li class="py-4 text-ink-muted">No fund types configured yet.</li>
                @endforelse
            </ul>
        </x-lms.data-shell>
    </div>
@endsection
