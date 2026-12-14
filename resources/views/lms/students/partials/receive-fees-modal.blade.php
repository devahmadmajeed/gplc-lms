<div
    x-show="open"
    x-cloak
    class="fixed inset-0 z-[60] flex items-end justify-center p-0 sm:items-center sm:p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="receive-fees-modal-title"
    @receive-fees-close.window="close()"
    @keydown.escape.window="if (open) close()"
>
    <div class="absolute inset-0 bg-black/45" @click="close()"></div>

    <div class="relative flex max-h-[92vh] w-full max-w-4xl flex-col overflow-hidden rounded-t-2xl border border-border bg-surface shadow-float sm:rounded-2xl">
        <header class="flex shrink-0 flex-col gap-4 border-b border-border px-4 py-4 sm:px-6">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2 id="receive-fees-modal-title" class="text-lg font-semibold text-ink">Receive fees</h2>
                    <p x-show="studentName" x-cloak class="mt-0.5 truncate text-sm text-ink-muted" x-text="studentName"></p>
                </div>
                <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-border text-ink-muted transition hover:bg-surface-muted hover:text-ink" @click="close()" aria-label="Close">
                    <span class="text-lg leading-none" aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="relative" @click.outside="closePicker()">
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Search registered student</span>
                    <input
                        type="search"
                        class="lms-select w-full rounded-xl border-2 border-accent/50 bg-white py-3 pl-4 pr-4 text-sm font-medium text-ink shadow-sm outline-none transition placeholder:font-normal placeholder:text-ink-muted/80 focus:border-accent focus:ring-4 focus:ring-accent/20"
                        placeholder="Type roll no. or student name (min. 2 characters)…"
                        x-model="q"
                        @input="onSearchInput()"
                        @focus="onSearchFocus()"
                        autocomplete="off"
                    >
                </label>

                <div
                    x-show="pickerOpen"
                    x-cloak
                    class="absolute z-20 mt-2 max-h-72 w-full overflow-y-auto rounded-xl border-2 border-accent/30 bg-surface py-1 shadow-float ring-1 ring-black/5"
                >
                    <template x-for="row in students" :key="row.student_id">
                        <button
                            type="button"
                            class="flex w-full flex-col gap-0.5 px-4 py-3 text-left transition hover:bg-accent-soft"
                            :class="{ 'bg-accent/15': String(studentId) === String(row.student_id) }"
                            @mousedown.prevent="pick(row)"
                        >
                            <span class="text-sm font-medium text-ink" x-text="rowPrimary(row)"></span>
                            <span
                                x-show="rowOutstanding(row)"
                                class="text-xs font-semibold tabular-nums text-amber-800"
                                x-text="rowOutstanding(row)"
                            ></span>
                            <span
                                x-show="row.section_label"
                                class="text-xs text-ink-muted"
                                x-text="row.section_label"
                            ></span>
                        </button>
                    </template>
                    <p x-show="searchLoading" class="px-4 py-3 text-center text-sm text-ink-muted">Searching…</p>
                    <p x-show="!searchLoading && (q || '').trim().length >= 2 && students.length === 0" x-cloak class="px-4 py-3 text-center text-sm text-ink-muted">
                        No students match your search.
                    </p>
                </div>
            </div>
        </header>

        <div class="min-h-0 flex-1 overflow-y-auto px-4 py-4 sm:px-6 sm:py-5">
            <p x-show="loading" class="py-12 text-center text-sm text-ink-muted">Loading fee lines…</p>
            <p x-show="errorMessage" x-cloak class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" x-text="errorMessage"></p>
            <p x-show="!loading && !errorMessage && !studentId" x-cloak class="py-8 text-center text-sm text-ink-muted">
                Search for a student above to load unpaid fee lines.
            </p>
            <div x-show="!loading && !errorMessage && studentId" x-ref="modalBody" data-receive-fees-body></div>
        </div>
    </div>
</div>
