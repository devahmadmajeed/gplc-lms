<div
    x-data="lmsConfirmModal()"
    x-show="open"
    x-cloak
    x-on:keydown.escape.window="close()"
    class="fixed inset-0 z-[250] flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    :aria-labelledby="titleId"
>
    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-[2px]" @click="close()"></div>
    <div
        class="relative w-full max-w-md overflow-hidden rounded-2xl border border-border bg-surface shadow-2xl ring-1 ring-black/5"
        @click.stop
    >
        <div class="flex items-start gap-4 px-5 pt-5">
            <div
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-100 text-red-700"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                </svg>
            </div>
            <div class="min-w-0 pt-0.5">
                <h2 :id="titleId" class="text-lg font-semibold text-ink" x-text="title"></h2>
                <p class="mt-2 text-sm leading-relaxed text-ink-muted" x-text="message"></p>
            </div>
        </div>
        <div class="mt-5 flex flex-wrap justify-end gap-2 border-t border-border bg-surface-muted/40 px-5 py-4">
            <button
                type="button"
                class="rounded-xl border border-border bg-surface px-4 py-2 text-sm font-semibold text-ink shadow-sm transition hover:bg-surface-muted"
                @click="close()"
            >
                Cancel
            </button>
            <button
                type="button"
                class="rounded-xl px-4 py-2 text-sm font-semibold text-white shadow-sm transition"
                :class="variant === 'danger' ? 'bg-red-600 hover:bg-red-700' : 'bg-amber-600 hover:bg-amber-700'"
                @click="confirm()"
                x-text="confirmLabel"
            ></button>
        </div>
    </div>
</div>
