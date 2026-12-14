<div id="assignment-feedback-modal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="assignment-feedback-title">
    <div class="absolute inset-0 bg-slate-900/50" data-feedback-backdrop></div>
    <div class="relative mx-auto flex min-h-full max-w-lg items-center justify-center p-4">
        <div class="flex max-h-[min(85vh,640px)] w-full flex-col rounded-2xl border border-border bg-surface shadow-float">
            <div class="flex items-center justify-between gap-3 border-b border-border px-5 py-4">
                <h2 id="assignment-feedback-title" class="text-base font-bold text-ink" data-feedback-title>Feedback</h2>
                <button type="button" data-feedback-close class="rounded-lg px-2 py-1 text-sm font-semibold text-ink-muted hover:bg-surface-muted hover:text-ink">Close</button>
            </div>
            <div class="flex-1 space-y-3 overflow-y-auto px-5 py-4" data-feedback-list></div>
            <form data-feedback-form class="border-t border-border px-5 py-4" enctype="multipart/form-data">
                <label class="mb-2 block text-xs font-semibold uppercase text-ink-muted">Your message</label>
                <textarea name="body" rows="3" maxlength="5000" class="mb-3 w-full rounded-xl border border-border px-3 py-2 text-sm" placeholder="Write feedback…"></textarea>
                <label class="mb-3 block">
                    <input type="file" name="attachment" accept="{{ config('lms.document_upload.accept') }}" class="w-full rounded-xl border border-border bg-white px-3 py-2 text-sm">
                </label>
                <button type="submit" class="rounded-xl bg-accent px-4 py-2 text-sm font-semibold text-white">Send</button>
            </form>
        </div>
    </div>
</div>
