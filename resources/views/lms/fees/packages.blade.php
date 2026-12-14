@extends('layouts.app')
@section('title', 'Fee packages — '.config('app.name'))
@section('heading', 'Fee packages')
@section('content')
    @include('lms.partials.flash-alerts')
    <div class="grid gap-6 xl:grid-cols-3">
        <x-lms.data-shell title="Student fee setup (from registration)" class="xl:col-span-2">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead><tr class="border-b border-border text-xs font-semibold uppercase tracking-wider text-ink-muted"><th class="pb-2 pr-4">Student</th><th class="pb-2 pr-4">Total fee</th><th class="pb-2 pr-4">Concession</th><th class="pb-2 pr-4">Final fee</th></tr></thead>
                    <tbody>
                        @forelse ($students as $student)
                            <tr class="border-b border-border/70">
                                <td class="py-2 pr-4">{{ $student->full_name }}</td>
                                <td class="py-2 pr-4">{{ $student->admission_tuition_total !== null ? \App\Support\MoneyAmount::formatMoneyDisplay($student->admission_tuition_total) : '—' }}</td>
                                <td class="py-2 pr-4">@concession($student->admission_concession_amount, $student->admission_tuition_total)</td>
                                <td class="py-2 pr-4">{{ $student->admission_final_fee !== null ? \App\Support\MoneyAmount::formatMoneyDisplay($student->admission_final_fee) : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-8 text-center text-ink-muted">No students found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-lms.data-shell>
        <x-lms.data-shell title="Optional package template">
            <form method="post" action="{{ route('fees.packages.store') }}" class="space-y-3">
                @csrf
                <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Package name</span><input type="text" name="name" class="w-full rounded-xl border border-border px-3 py-2 text-sm" required></label>
                <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Batch (optional)</span>
                    <select name="batch_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm">
                        <option value="">Institute-wide</option>
                        @foreach ($batches as $batch)
                            <option value="{{ $batch->id }}">{{ $batch->displayLabel() }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Tuition amount</span><input type="number" step="1" min="0" name="tuition_amount" class="w-full rounded-xl border border-border px-3 py-2 text-sm" required></label>
                <button class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white">Save package</button>
            </form>
            <ul class="divide-y divide-border text-sm">
                @forelse ($packages as $package)
                    <li class="py-2">
                        <div class="font-medium">{{ $package->name }}</div>
                        <div class="text-ink-muted">{{ $package->batch?->displayLabel() ?? 'Institute-wide' }} · @money((float) $package->tuition_amount)</div>
                    </li>
                @empty
                    <li class="py-4 text-ink-muted">No packages yet.</li>
                @endforelse
            </ul>
        </x-lms.data-shell>
    </div>
@endsection
