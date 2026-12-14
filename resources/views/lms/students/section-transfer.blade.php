@extends('layouts.app')

@section('title', 'Section transfer — '.config('app.name'))
@section('heading', 'Section transfer')
@section('content')
    <div class="mb-6 flex flex-wrap gap-3 text-sm">
        <a href="{{ route('students.index') }}" class="font-semibold text-accent hover:text-accent-hover">← Students</a>
        <a href="{{ route('students.transfers') }}" class="font-semibold text-ink-muted hover:text-ink">Semester transfer (single)</a>
        <a href="{{ route('students.bulk-semester-transfer') }}" class="font-semibold text-ink-muted hover:text-ink">Whole class (semester)</a>
    </div>

    @include('lms.partials.flash-alerts')

    @if ($errors->any())
        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <p class="font-semibold">Could not complete transfer</p>
            <ul class="mt-2 list-inside list-disc">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <x-lms.data-shell title="Move students between sections">
        <div
            class="space-y-8"
            x-data="sectionTransferPage({
                batches: @js($batchesJson),
                enrollmentsUrl: @js(route('students.section-transfer.enrollments')),
                initialSourceBatch: @js(request()->integer('source_batch') ?: null),
                initialTargetBatch: @js(request()->integer('target_batch') ?: null),
            })"
            x-init="init()"
        >
            <form method="post" action="{{ route('students.section-transfer.store') }}" class="space-y-8" @submit="prepareSubmit($event)">
                @csrf

                <div class="grid gap-8 lg:grid-cols-2">
                    <div class="rounded-xl border border-border bg-surface-muted/20 p-4 sm:p-5">
                        <h3 class="mb-4 text-xs font-bold uppercase tracking-wider text-ink-muted">From (source section)</h3>
                        <div class="grid gap-3">
                            <label class="block">
                                <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Annual year</span>
                                <select x-model="srcYear" @change="onSrcYearLevel()" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm">
                                    <option value="">— Select year —</option>
                                    @foreach ($years as $y)
                                        <option value="{{ $y->id }}">{{ $y->title }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="block">
                                <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Programme semester (level)</span>
                                <select x-model="srcLevel" @change="onSrcYearLevel()" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm">
                                    <option value="">— Select semester —</option>
                                    @foreach ($levels as $l)
                                        <option value="{{ $l->id }}">{{ \App\Support\SemesterLabel::romanizeSemesterInText($l->name) }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="block">
                                <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Section (class)</span>
                                <select x-model="srcBatch" @change="onSrcBatch()" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" :disabled="!srcYear || !srcLevel">
                                    <option value="">— Select section —</option>
                                    <template x-for="b in srcBatchOptions" :key="b.id">
                                        <option :value="String(b.id)" x-text="b.label"></option>
                                    </template>
                                </select>
                            </label>
                        </div>
                    </div>

                    <div class="rounded-xl border border-border bg-surface-muted/20 p-4 sm:p-5">
                        <h3 class="mb-4 text-xs font-bold uppercase tracking-wider text-ink-muted">To (target section)</h3>
                        <div class="grid gap-3">
                            <label class="block">
                                <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Annual year</span>
                                <select x-model="tgtYear" @change="onTgtYearLevel()" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm">
                                    <option value="">— Select year —</option>
                                    @foreach ($years as $y)
                                        <option value="{{ $y->id }}">{{ $y->title }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="block">
                                <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Programme semester (level)</span>
                                <select x-model="tgtLevel" @change="onTgtYearLevel()" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm">
                                    <option value="">— Select semester —</option>
                                    @foreach ($levels as $l)
                                        <option value="{{ $l->id }}">{{ \App\Support\SemesterLabel::romanizeSemesterInText($l->name) }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="block">
                                <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Section (class)</span>
                                <select x-model="tgtBatch" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" :disabled="!tgtYear || !tgtLevel">
                                    <option value="">— Select section —</option>
                                    <template x-for="b in tgtBatchOptions" :key="b.id">
                                        <option :value="String(b.id)" x-text="b.label"></option>
                                    </template>
                                </select>
                            </label>
                        </div>
                    </div>
                </div>

                <input type="hidden" name="from_batch_id" :value="srcBatch || ''">
                <input type="hidden" name="to_batch_id" :value="tgtBatch || ''">

                <div class="rounded-xl border border-border bg-surface p-4 sm:p-5">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-ink-muted">Students in source section</h3>
                        <span class="text-xs text-ink-muted" x-show="loading">Loading…</span>
                    </div>
                    <div class="mb-3" x-show="srcBatch" x-cloak>
                        <input
                            type="search"
                            class="w-full max-w-md rounded-lg border border-border bg-surface px-3 py-2 text-sm outline-none transition focus:border-accent focus:ring-1 focus:ring-accent"
                            placeholder="Search by name or roll number…"
                            x-model="q"
                            autocomplete="off"
                        >
                    </div>
                    <template x-if="!srcBatch">
                    </template>
                    <template x-if="srcBatch && filteredRows.length === 0 && rows.length > 0 && !loading">
                        <p class="text-sm text-ink-muted">No students match this search.</p>
                    </template>
                    <template x-if="srcBatch && rows.length === 0 && !loading">
                        <p class="text-sm text-amber-800">No active students in this section.</p>
                    </template>
                    <div x-show="filteredRows.length" class="overflow-x-auto">
                        <table class="w-full min-w-[520px] text-left text-sm">
                            <thead class="border-b border-border bg-surface-muted/60 text-xs uppercase tracking-wider text-ink-muted">
                                <tr>
                                    <th class="px-3 py-2.5 w-10">
                                        <input type="checkbox" class="rounded border-border text-accent" @change="toggleAll($event)" :checked="allSelected">
                                    </th>
                                    <th class="px-3 py-2.5">Roll</th>
                                    <th class="px-3 py-2.5">Name</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                <template x-for="r in filteredRows" :key="r.student_id">
                                    <tr class="hover:bg-surface-muted/40">
                                        <td class="px-3 py-2.5">
                                            <input type="checkbox" class="rounded border-border text-accent" :value="String(r.student_id)" x-model="picked">
                                        </td>
                                        <td class="px-3 py-2.5 font-mono text-ink-muted" x-text="r.roll_display || r.roll_no"></td>
                                        <td class="px-3 py-2.5 font-medium text-ink" x-text="r.full_name"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <button
                        type="submit"
                        class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-accent-hover disabled:cursor-not-allowed disabled:opacity-50"
                        :disabled="!canSubmit"
                    >
                        Move selected to target section
                    </button>
                </div>
            </form>
        </div>
    </x-lms.data-shell>

@endsection
