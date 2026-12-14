{{-- Result-card generate modals (opened from Mid Term results filter row). --}}

{{-- Individual student --}}
<div
    x-show="modal === 'individual'"
    x-cloak
    class="fixed inset-0 z-[60] flex items-end justify-center p-0 sm:items-center sm:p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="generate-individual-title"
    @keydown.escape.window="if (modal === 'individual') modal = null"
>
    <div class="absolute inset-0 bg-black/45" @click="modal = null"></div>
    <div class="relative flex max-h-[92vh] w-full max-w-lg flex-col overflow-hidden rounded-t-2xl border border-border bg-surface shadow-float sm:rounded-2xl" @click.stop>
        <header class="flex shrink-0 items-start justify-between gap-3 border-b border-border px-5 py-4">
            <h2 id="generate-individual-title" class="text-lg font-semibold text-ink">Generate Individual</h2>
            <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-border text-ink-muted transition hover:bg-surface-muted hover:text-ink" @click="modal = null" aria-label="Close">
                <span class="text-lg leading-none" aria-hidden="true">&times;</span>
            </button>
        </header>
        <div class="overflow-y-auto px-5 py-4">
            <form
                method="get"
                action="{{ staff_route('result-cards.print') }}"
                target="_blank"
                class="grid gap-4"
                x-data="challansStudentPicker(@js([
                    'studentsUrl' => staff_route('result-cards.students'),
                    'batchId' => $batchId ?? '',
                    'studentId' => $studentId ?? '',
                    'selectedLabel' => $selectedLabel ?? '',
                ]))"
                x-init="if (selectedLabel) { q = selectedLabel; }"
                @keydown.escape.window="closeDropdown()"
            >
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Class section</span>
                    <select name="batch_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm" x-model="batchId" @change="onBatchChange()" required>
                        <option value="">— Select —</option>
                        @foreach ($batches as $b)
                            <option value="{{ $b->id }}">{{ $b->displayLabel() }}</option>
                        @endforeach
                    </select>
                </label>

                <div class="relative" @click.outside="closeDropdown()">
                    <label class="block">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Student</span>
                        <input type="hidden" name="student_id" :value="studentId || ''">
                        <div class="relative">
                            <input
                                type="search"
                                class="w-full rounded-xl border border-border bg-surface py-2.5 pl-3 text-sm text-ink shadow-sm outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/25"
                                :class="studentId ? 'pr-10' : 'pr-3'"
                                placeholder="Search by roll no. or name…"
                                x-model="q"
                                @input="onSearchInput()"
                                @focus="onFocus()"
                                @keydown.enter.prevent
                                autocomplete="off"
                            >
                            <button
                                type="button"
                                x-show="studentId"
                                x-cloak
                                class="absolute inset-y-0 right-0 flex w-10 items-center justify-center rounded-r-xl text-lg leading-none text-ink-muted transition hover:bg-surface-muted hover:text-ink"
                                aria-label="Clear selected student"
                                @click="clearStudent()"
                            >&times;</button>
                        </div>
                    </label>

                    <div
                        x-show="open"
                        x-cloak
                        class="absolute z-30 mt-1 max-h-60 w-full overflow-y-auto rounded-xl border border-border bg-surface py-1 shadow-lg ring-1 ring-black/5"
                    >
                        <template x-for="row in students" :key="row.student_id + '-' + row.batch_id">
                            <button
                                type="button"
                                class="flex w-full px-3 py-2.5 text-left text-sm transition hover:bg-surface-muted"
                                :class="{ 'bg-accent/10 font-semibold text-ink': String(studentId) === String(row.student_id) }"
                                @mousedown.prevent="pick(row)"
                                x-text="rowLabel(row)"
                            ></button>
                        </template>
                        <p x-show="loading" class="px-3 py-2.5 text-center text-xs text-ink-muted">Searching…</p>
                        <p x-show="!loading && ((q || '').trim() !== '' || batchId) && students.length === 0" x-cloak class="px-3 py-2.5 text-center text-xs text-ink-muted">
                            No students match your search.
                        </p>
                    </div>

                    <p x-show="selectedLabel && studentId" x-cloak class="mt-2 text-xs text-ink-muted">
                        Selected: <span class="font-semibold text-ink" x-text="selectedLabel"></span>
                        <button type="button" class="ml-2 font-semibold text-accent hover:text-accent-hover" @click="clearStudent()">Clear</button>
                    </p>
                </div>

                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Exam title on card</span>
                    <input
                        type="text"
                        name="exam_label"
                        value="{{ old('exam_label', $suggestedExamLabel ?? '') }}"
                        placeholder="Mid Term Spring 2026"
                        maxlength="120"
                        class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm"
                    >
                </label>

                <div class="flex flex-wrap items-center justify-end gap-2 pt-1">
                    <button type="button" class="rounded-xl border border-border px-4 py-2.5 text-sm font-semibold text-ink-muted hover:bg-surface-muted hover:text-ink" @click="$dispatch('close-generate-modal')">Cancel</button>
                    <button
                        type="submit"
                        class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50"
                        :disabled="!studentId || !batchId"
                    >
                        Generate result card
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Whole section --}}
<div
    x-show="modal === 'section'"
    x-cloak
    class="fixed inset-0 z-[60] flex items-end justify-center p-0 sm:items-center sm:p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="generate-section-title"
    @keydown.escape.window="if (modal === 'section') modal = null"
>
    <div class="absolute inset-0 bg-black/45" @click="modal = null"></div>
    <div class="relative flex max-h-[92vh] w-full max-w-lg flex-col overflow-hidden rounded-t-2xl border border-border bg-surface shadow-float sm:rounded-2xl" @click.stop>
        <header class="flex shrink-0 items-start justify-between gap-3 border-b border-border px-5 py-4">
            <h2 id="generate-section-title" class="text-lg font-semibold text-ink">Generate Section</h2>
            <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-border text-ink-muted transition hover:bg-surface-muted hover:text-ink" @click="modal = null" aria-label="Close">
                <span class="text-lg leading-none" aria-hidden="true">&times;</span>
            </button>
        </header>
        <div class="overflow-y-auto px-5 py-4">
            <form method="get" action="{{ staff_route('result-cards.print') }}" target="_blank" class="grid gap-4">
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Class section</span>
                    <select name="batch_id" required class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                        <option value="">— Select —</option>
                        @foreach ($batches as $b)
                            <option value="{{ $b->id }}" @selected((string) ($batchId ?? '') === (string) $b->id)>{{ $b->displayLabel() }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Exam title on card</span>
                    <input
                        type="text"
                        name="exam_label"
                        value="{{ old('exam_label', $suggestedExamLabel ?? '') }}"
                        placeholder="Mid Term Spring 2026"
                        maxlength="120"
                        class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm"
                    >
                </label>

                <div class="flex flex-wrap items-center justify-end gap-2 pt-1">
                    <button type="button" class="rounded-xl border border-border px-4 py-2.5 text-sm font-semibold text-ink-muted hover:bg-surface-muted hover:text-ink" @click="modal = null">Cancel</button>
                    <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white">
                        Generate all result cards
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
