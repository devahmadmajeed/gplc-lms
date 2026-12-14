@extends('layouts.app')
@section('title', 'Mid Term results — '.config('app.name'))
@section('heading', 'Mid Term results')
@section('container_class', 'max-w-[96rem]')
@section('content')
    @include('lms.partials.flash-alerts')

    <x-lms.data-shell title="Watch Mid Term exam sheet">
        <div
            x-data="{
                modal: null,
                ready: false,
                status: null,
                gender: null,
                printBase: @js($batch ? staff_route('mid-term-results.print', ['batch_id' => $batch->id]) : null),
                rows: @js($batch ? $rows : []),
                pickStatus(value) {
                    this.status = value;
                    if (this.gender === null) this.gender = 'all';
                    this.ready = true;
                },
                pickGender(value) {
                    this.gender = value;
                    if (this.status === null) this.status = 'all';
                    this.ready = true;
                },
                filtered() {
                    if (! this.ready) return [];
                    return this.rows.filter((row) => {
                        if (this.status !== 'all' && row.status !== this.status) return false;
                        if (this.gender !== 'all' && row.gender !== this.gender) return false;
                        return true;
                    });
                },
                printUrl() {
                    if (! this.printBase) return '#';
                    const params = new URLSearchParams();
                    if (this.status && this.status !== 'all') params.set('status', this.status);
                    if (this.gender && this.gender !== 'all') params.set('gender', this.gender);
                    const query = params.toString();
                    return query ? `${this.printBase}&${query}` : this.printBase;
                },
            }"
            @close-generate-modal.window="modal = null"
        >
            <div id="generate-result-cards" class="mb-6 flex flex-col gap-3 lg:flex-row lg:items-end lg:gap-4">
                <form method="get" action="{{ staff_route('mid-term-results.index') }}" class="min-w-0 flex-1 max-w-xl">
                    <label class="block">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Class section</span>
                        <select name="batch_id" required class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm" onchange="this.form.submit()">
                            <option value="">— Select section —</option>
                            @foreach ($batches as $b)
                                <option value="{{ $b->id }}" @selected((string) ($batchId ?? '') === (string) $b->id)>{{ $b->displayLabel() }}</option>
                            @endforeach
                        </select>
                    </label>
                </form>

                <div class="flex flex-wrap items-center gap-2 lg:pb-0.5">
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-xl border border-accent/30 bg-accent/10 px-3.5 py-2.5 text-sm font-semibold text-accent transition hover:bg-accent/15"
                        @click="modal = 'individual'"
                    >
                        <x-icons name="identification" class="h-4 w-4 shrink-0" />
                        <span>Generate Individual</span>
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-xl border border-accent/30 bg-accent/10 px-3.5 py-2.5 text-sm font-semibold text-accent transition hover:bg-accent/15"
                        @click="modal = 'section'"
                    >
                        <x-icons name="users" class="h-4 w-4 shrink-0" />
                        <span>Generate Section</span>
                    </button>
                    @if ($batch)
                        <a
                            :href="printUrl()"
                            target="_blank"
                            class="inline-flex items-center gap-2 rounded-xl bg-accent px-3.5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-accent-hover"
                        >
                            <x-icons name="printer" class="h-4 w-4 shrink-0" />
                            <span>Full Report</span>
                        </a>
                    @else
                        <span
                            class="inline-flex cursor-not-allowed items-center gap-2 rounded-xl bg-accent/40 px-3.5 py-2.5 text-sm font-semibold text-white"
                            title="Select a class section first"
                        >
                            <x-icons name="printer" class="h-4 w-4 shrink-0" />
                            <span>Full Report</span>
                        </span>
                    @endif
                </div>
            </div>

            @if ($batch)
                <div class="space-y-5 border-t border-border pt-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-ink">{{ $batch->displayLabel() }}</p>
                            <p class="text-sm text-ink-muted">{{ $examLabel }} · Pass mark {{ rtrim(rtrim(number_format($passMark, 2), '0'), '.') }} / {{ number_format(\App\Services\ResultCardService::MID_TERM_TOTAL, 0) }}</p>
                        </div>
                        <p class="text-sm text-ink-muted" x-show="ready" x-cloak>
                            Showing <span class="font-semibold text-ink" x-text="filtered().length"></span> students
                        </p>
                    </div>

                    <div class="flex flex-nowrap items-center gap-1.5 overflow-x-auto pb-1 [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                        <button
                            type="button"
                            class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-semibold transition sm:text-sm"
                            :class="ready && status === 'all' ? 'bg-slate-800 text-white ring-2 ring-slate-800/30' : 'bg-slate-100 text-slate-800 hover:bg-slate-200'"
                            @click="pickStatus('all')"
                        >All ({{ $counts['all'] }})</button>
                        <button
                            type="button"
                            class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-semibold transition sm:text-sm"
                            :class="ready && status === 'satisfactory' ? 'bg-emerald-700 text-white ring-2 ring-emerald-700/30' : 'bg-emerald-100 text-emerald-900 hover:bg-emerald-200'"
                            @click="pickStatus('satisfactory')"
                        >Satisfactory ({{ $counts['satisfactory'] }})</button>
                        <button
                            type="button"
                            class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-semibold transition sm:text-sm"
                            :class="ready && status === 'unsatisfactory' ? 'bg-rose-700 text-white ring-2 ring-rose-700/30' : 'bg-rose-100 text-rose-900 hover:bg-rose-200'"
                            @click="pickStatus('unsatisfactory')"
                        >Unsatisfactory ({{ $counts['unsatisfactory'] }})</button>

                        <span class="mx-0.5 h-5 w-px shrink-0 bg-border" aria-hidden="true"></span>

                        <button
                            type="button"
                            class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-semibold transition sm:text-sm"
                            :class="ready && gender === 'all' ? 'bg-indigo-700 text-white ring-2 ring-indigo-700/30' : 'bg-indigo-100 text-indigo-900 hover:bg-indigo-200'"
                            @click="pickGender('all')"
                        >All genders</button>
                        <button
                            type="button"
                            class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-semibold transition sm:text-sm"
                            :class="ready && gender === 'male' ? 'bg-sky-700 text-white ring-2 ring-sky-700/30' : 'bg-sky-100 text-sky-950 hover:bg-sky-200'"
                            @click="pickGender('male')"
                        >Male ({{ $counts['male'] }})</button>
                        <button
                            type="button"
                            class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-semibold transition sm:text-sm"
                            :class="ready && gender === 'female' ? 'bg-fuchsia-700 text-white ring-2 ring-fuchsia-700/30' : 'bg-fuchsia-100 text-fuchsia-950 hover:bg-fuchsia-200'"
                            @click="pickGender('female')"
                        >Female ({{ $counts['female'] }})</button>
                    </div>

                    <p class="text-sm text-ink-muted" x-show="!ready" x-cloak>
                        Choose a status or gender filter to view the student list.
                    </p>

                    <div class="lms-bordered-table-wrap" x-show="ready" x-cloak>
                        <table class="lms-bordered-table lms-bordered-table--flush-top min-w-[40rem] text-sm">
                            <thead>
                                <tr>
                                    <th class="w-14 text-center">Sr</th>
                                    <th class="w-28">Roll No.</th>
                                    <th>Name</th>
                                    <th class="w-24">Gender</th>
                                    <th class="w-36">Overall</th>
                                    <th class="w-28 text-center">Fails</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(row, index) in filtered()" :key="row.student_id">
                                    <tr :class="row.status === 'unsatisfactory' ? 'bg-rose-50/80' : ''">
                                        <td class="text-center tabular-nums" x-text="index + 1"></td>
                                        <td class="font-mono tabular-nums" x-text="row.roll"></td>
                                        <td class="font-medium text-ink" x-text="row.name"></td>
                                        <td class="capitalize" x-text="row.gender"></td>
                                        <td>
                                            <span
                                                class="inline-flex rounded-lg px-2 py-0.5 text-xs font-semibold"
                                                :class="row.status === 'satisfactory' ? 'bg-emerald-100 text-emerald-900' : 'bg-rose-100 text-rose-900'"
                                                x-text="row.remarks"
                                            ></span>
                                        </td>
                                        <td class="text-center tabular-nums" x-text="row.fail_count + ' / ' + row.subject_count"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                        <p class="px-4 py-6 text-sm text-ink-muted" x-show="filtered().length === 0">No students match these filters.</p>
                    </div>
                </div>
            @endif

            @include('lms.mid-term-results.partials.generate-result-cards')
        </div>
    </x-lms.data-shell>
@endsection
