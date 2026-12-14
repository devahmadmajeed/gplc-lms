@extends('layouts.app')
@section('title', 'Whole class semester funds — '.config('app.name'))
@section('heading', 'Whole class semester funds')
@section('content')
    @include('lms.partials.flash-alerts')
    <div class="grid gap-6 lg:grid-cols-3">
        <x-lms.data-shell title="Add fund type" class="lg:col-span-1">
            <form method="post" action="{{ route('fees.funds.types.store') }}" class="space-y-3">
                @csrf
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Fund type name</span>
                    <input type="text" name="name" class="w-full rounded-xl border border-border px-3 py-2 text-sm" required>
                </label>
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Default amount</span>
                    <input type="number" step="1" min="0" name="default_amount" class="w-full rounded-xl border border-border px-3 py-2 text-sm">
                </label>
                <label class="inline-flex items-center gap-2 text-sm text-ink">
                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-border">
                    Active
                </label>
                <button class="rounded-xl bg-accent px-4 py-2 text-sm font-semibold text-white">Save fund type</button>
            </form>
        </x-lms.data-shell>

        <div
            class="space-y-6 lg:col-span-2"
            x-data="{
                    studentsUrl: @js(route('fees.challans.students')),
                    allBatches: @js($batches->map(fn ($b) => [
                        'id' => $b->id,
                        'name' => $b->name,
                        'label' => $b->displayLabel(),
                        'year_id' => $b->academic_year_id,
                        'level_id' => $b->academic_level_id,
                        'level_sort' => (int) ($b->academicLevel?->sort_order ?? 0),
                        'level_name' => $b->academicLevel?->name ?? '',
                    ])->values()->all()),
                    students: [],
                    loadingStudents: false,
                    academicYearId: @js((string) old('academic_year_id', '')),
                    academicLevelId: @js((string) old('academic_level_id', '')),
                    batchId: @js((string) old('batch_id', '')),
                    studentId: @js((string) old('student_id', '')),
                    targetType: @js((string) old('target_type', 'batch')),
                    fundRows: @js(old('fund_rows', [['fee_fund_id' => '', 'amount' => '']])),
                    removalFundRows: @js(old('removal_fund_rows', [['fee_fund_id' => '']])),
                    get levelOptions() {
                        if (!this.academicYearId) return [];
                        const seen = new Map();
                        for (const b of this.allBatches) {
                            if (String(b.year_id) !== String(this.academicYearId)) continue;
                            const lid = String(b.level_id ?? '');
                            if (lid === '' || lid === '0') continue;
                            const nm = (b.level_name && String(b.level_name).trim()) ? String(b.level_name).trim() : ('Programme #' + lid);
                            if (!seen.has(lid)) seen.set(lid, { name: nm, sort: Number(b.level_sort ?? 0) });
                        }
                        return [...seen.entries()]
                            .map(([id, row]) => ({ id, name: row.name, sort: row.sort }))
                            .sort((a, b) => (a.sort - b.sort) || String(a.name).localeCompare(String(b.name)));
                    },
                    get filteredBatches() {
                        if (!this.academicYearId || !this.academicLevelId) return [];
                        return this.allBatches
                            .filter((b) => String(b.year_id) === String(this.academicYearId) && String(b.level_id) === String(this.academicLevelId))
                            .slice()
                            .sort((a, b) => String(a.name || '').localeCompare(String(b.name || '')));
                    },
                    batchLabel(id) {
                        const row = this.allBatches.find(b => String(b.id) === String(id));
                        return row ? row.label : '';
                    },
                    async fetchStudents() {
                        this.students = [];
                        this.studentId = '';
                        if (!this.batchId) return;
                        this.loadingStudents = true;
                        try {
                            const url = new URL(this.studentsUrl, window.location.origin);
                            url.searchParams.set('batch_id', this.batchId);
                            const r = await fetch(url.toString(), { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
                            this.students = r.ok ? await r.json() : [];
                        } catch (e) {
                            this.students = [];
                        } finally {
                            this.loadingStudents = false;
                        }
                    },
                    onYearChange() {
                        this.academicLevelId = '';
                        this.batchId = '';
                        this.studentId = '';
                        this.students = [];
                    },
                    onLevelChange() {
                        this.batchId = '';
                        this.studentId = '';
                        this.students = [];
                    },
                    addRow() { this.fundRows.push({ fee_fund_id: '', amount: '' }); },
                    removeRow(idx) { if (this.fundRows.length > 1) this.fundRows.splice(idx, 1); },
                    addRemovalRow() { this.removalFundRows.push({ fee_fund_id: '' }); },
                    removeRemovalRow(idx) { if (this.removalFundRows.length > 1) this.removalFundRows.splice(idx, 1); },
                    init() {
                        if (this.batchId && !this.academicLevelId) {
                            const b = this.allBatches.find((x) => String(x.id) === String(this.batchId));
                            if (b) this.academicLevelId = String(b.level_id ?? '');
                        }
                        if (this.batchId) {
                            this.fetchStudents();
                        }
                    },
                }"
        >
        <x-lms.data-shell title="Assign funds (multiple at once)">
            <form
                method="post"
                action="{{ route('fees.class-funds.store') }}"
                class="space-y-5"
            >
                @csrf
                <div class="grid gap-4 md:grid-cols-2">
                    <label class="block">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Target</span>
                        <select name="target_type" x-model="targetType" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" required>
                            <option value="batch">Complete semester / batch</option>
                            <option value="student">Single student in semester</option>
                        </select>
                    </label>
                    <label class="block">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Academic year</span>
                        <select name="academic_year_id" x-model="academicYearId" @change="onYearChange()" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" required>
                            <option value="">Select year</option>
                            @foreach ($academicYears as $year)
                                <option value="{{ $year->id }}">{{ $year->title }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Programme / semester</span>
                        <select name="academic_level_id" x-model="academicLevelId" @change="onLevelChange()" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" required>
                            <option value="">Select programme</option>
                            <template x-for="lv in levelOptions" :key="lv.id">
                                <option :value="lv.id" x-text="lv.name"></option>
                            </template>
                        </select>
                    </label>
                    <label class="block">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Section</span>
                        <select name="batch_id" x-model="batchId" @change="fetchStudents()" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" required>
                            <option value="">Select section</option>
                            <template x-for="b in filteredBatches" :key="b.id">
                                <option :value="b.id" x-text="b.label"></option>
                            </template>
                        </select>
                    </label>
                    <label class="block" x-show="targetType === 'student'">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Student</span>
                        <select name="student_id" x-model="studentId" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" :required="targetType === 'student'">
                            <option value="">Select student</option>
                            <template x-for="s in students" :key="s.student_id">
                                <option :value="s.student_id" x-text="(() => { const r = s.roll_display || (s.roll_no ? (window.lmsRollPrefix || '') + s.roll_no : ''); return (r ? r + ' — ' : '') + (s.full_name ?? ''); })()"></option>
                            </template>
                        </select>
                        <p class="mt-1 text-[11px] text-ink-muted" x-show="loadingStudents">Loading students…</p>
                    </label>
                </div>

                <div class="rounded-xl border border-border/80 bg-surface-muted/30 p-3">
                    <div class="mb-3 flex items-center justify-between">
                        <button type="button" @click="addRow()" class="rounded-lg border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-ink hover:bg-surface-muted">+ Add another fund</button>
                    </div>
                    <div class="space-y-2">
                        <template x-for="(row, idx) in fundRows" :key="idx">
                            <div class="grid gap-2 md:grid-cols-12 md:items-end">
                                <label class="md:col-span-7">
                                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Fund type</span>
                                    <select :name="'fund_rows['+idx+'][fee_fund_id]'" x-model="row.fee_fund_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" required>
                                        <option value="">Select fund type</option>
                                        @foreach ($funds as $fund)
                                            <option value="{{ $fund->id }}">{{ $fund->name }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="md:col-span-4">
                                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Amount override</span>
                                    <input :name="'fund_rows['+idx+'][amount]'" x-model="row.amount" type="number" step="1" min="0" class="w-full rounded-xl border border-border px-3 py-2 text-sm" placeholder="optional">
                                </label>
                                <div class="md:col-span-1">
                                    <button type="button" @click="removeRow(idx)" class="w-full rounded-xl border border-border px-3 py-2 text-xs font-semibold text-ink-muted hover:bg-surface">Remove</button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <label class="block md:max-w-xs">
                    <input type="date" name="due_on" value="{{ old('due_on', now()->toDateString()) }}" class="w-full rounded-xl border border-border px-3 py-2 text-sm">
                </label>

                <div>
                    <button class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white">Post fund charges</button>
                </div>
            </form>
        </x-lms.data-shell>

        <x-lms.data-shell title="Remove posted fund charges">
            <form method="post" action="{{ route('fees.class-funds.remove') }}" class="space-y-5">
                @csrf

                <div class="grid gap-4 md:grid-cols-2">
                    <label class="block">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Target</span>
                        <select name="target_type" x-model="targetType" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" required>
                            <option value="batch">Complete semester / batch</option>
                            <option value="student">Single student in semester</option>
                        </select>
                    </label>
                    <label class="block">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Academic year</span>
                        <select name="academic_year_id" x-model="academicYearId" @change="onYearChange()" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" required>
                            <option value="">Select year</option>
                            @foreach ($academicYears as $year)
                                <option value="{{ $year->id }}">{{ $year->title }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Programme / semester</span>
                        <select name="academic_level_id" x-model="academicLevelId" @change="onLevelChange()" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" required>
                            <option value="">Select programme</option>
                            <template x-for="lv in levelOptions" :key="lv.id">
                                <option :value="lv.id" x-text="lv.name"></option>
                            </template>
                        </select>
                    </label>
                    <label class="block">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Section</span>
                        <select name="batch_id" x-model="batchId" @change="fetchStudents()" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" required>
                            <option value="">Select section</option>
                            <template x-for="b in filteredBatches" :key="b.id">
                                <option :value="b.id" x-text="b.label"></option>
                            </template>
                        </select>
                    </label>
                    <label class="block" x-show="targetType === 'student'">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Student</span>
                        <select name="student_id" x-model="studentId" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" :required="targetType === 'student'">
                            <option value="">Select student</option>
                            <template x-for="s in students" :key="s.student_id">
                                <option :value="s.student_id" x-text="(() => { const r = s.roll_display || (s.roll_no ? (window.lmsRollPrefix || '') + s.roll_no : ''); return (r ? r + ' — ' : '') + (s.full_name ?? ''); })()"></option>
                            </template>
                        </select>
                        <p class="mt-1 text-[11px] text-ink-muted" x-show="loadingStudents">Loading students…</p>
                    </label>
                </div>

                <div class="rounded-xl border border-border/80 bg-surface-muted/30 p-3">
                    <div class="mb-3 flex items-center justify-between">
                        <button type="button" @click="addRemovalRow()" class="rounded-lg border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-ink hover:bg-surface-muted">+ Add another fund</button>
                    </div>
                    <div class="space-y-2">
                        <template x-for="(row, idx) in removalFundRows" :key="idx">
                            <div class="grid gap-2 md:grid-cols-12 md:items-end">
                                <label class="md:col-span-11">
                                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Fund type</span>
                                    <select :name="'removal_fund_rows['+idx+'][fee_fund_id]'" x-model="row.fee_fund_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" required>
                                        <option value="">Select fund type</option>
                                        @foreach ($funds as $fund)
                                            <option value="{{ $fund->id }}">{{ $fund->name }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <div class="md:col-span-1">
                                    <button type="button" @click="removeRemovalRow(idx)" class="w-full rounded-xl border border-border px-3 py-2 text-xs font-semibold text-ink-muted hover:bg-surface">Remove</button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <div>
                    <button type="submit" class="rounded-xl border border-rose-200 bg-rose-50 px-5 py-2.5 text-sm font-semibold text-rose-900 hover:bg-rose-100">Remove unpaid fund charges</button>
                </div>
            </form>
        </x-lms.data-shell>
        </div>

        <x-lms.data-shell title="Available fund types" class="lg:col-span-3">
            <div class="overflow-x-auto rounded-xl border border-border">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-border bg-surface-muted/70 text-xs uppercase tracking-wide text-ink-muted">
                            <th class="px-3 py-2">Fund type</th>
                            <th class="px-3 py-2 text-right">Default amount</th>
                            <th class="px-3 py-2 text-center">Active</th>
                            <th class="px-3 py-2 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/70">
                        @forelse ($funds as $fund)
                            <tr>
                                <td colspan="4" class="px-3 py-2">
                                    <form method="post" action="{{ route('fees.funds.types.update', $fund) }}" class="grid gap-2 md:grid-cols-12 md:items-end">
                                        @csrf
                                        @method('PUT')
                                        <label class="md:col-span-5">
                                            <input type="text" name="name" value="{{ $fund->name }}" class="w-full rounded-xl border border-border px-3 py-2 text-sm" required>
                                        </label>
                                        <label class="md:col-span-3">
                                            <input type="number" step="1" min="0" name="default_amount" value="{{ (int) round((float) $fund->default_amount) }}" class="w-full rounded-xl border border-border px-3 py-2 text-right font-mono text-sm" required>
                                        </label>
                                        <label class="md:col-span-2 inline-flex items-center justify-center gap-2 pb-2 text-sm text-ink">
                                            <input type="checkbox" name="is_active" value="1" @checked($fund->is_active) class="rounded border-border">
                                            Active
                                        </label>
                                        <div class="md:col-span-2">
                                            <button class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-xs font-semibold text-ink hover:bg-surface-muted">Update</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-3 py-6 text-center text-ink-muted">No active fund types. Add one first.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-lms.data-shell>
    </div>
@endsection
