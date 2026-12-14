<div
    id="roster-reassign-modal"
    class="fixed inset-0 z-[60] hidden items-center justify-center bg-black/50 p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="roster-reassign-title"
>
    <div class="w-full max-w-md rounded-2xl border border-border bg-surface p-5 shadow-xl">
        <div class="mb-4 flex items-start justify-between gap-3">
            <div>
                <h2 id="roster-reassign-title" class="text-lg font-semibold text-ink">Allow resubmit</h2>
                <p class="mt-1 text-sm text-ink-muted" data-reassign-student></p>
            </div>
            <button type="button" data-reassign-close class="text-ink-muted hover:text-ink" aria-label="Close">×</button>
        </div>
        <form id="roster-reassign-form" method="post" onsubmit="return confirm('Clear this submission and allow resubmit until the chosen date and time?');">
            @csrf
            <label class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Resubmit until (PKT)</label>
            <input
                type="datetime-local"
                name="resubmit_until"
                required
                class="lms-select mb-4 w-full rounded-xl border border-border px-3 py-2.5 text-sm"
            >
            <div class="flex justify-end gap-2">
                <button type="button" data-reassign-close class="rounded-lg border border-border px-4 py-2 text-sm font-semibold text-ink-muted">Cancel</button>
                <button type="submit" class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white">Confirm reassign</button>
            </div>
        </form>
    </div>
</div>

<script>
(() => {
    const modal = document.getElementById('roster-reassign-modal');
    const form = document.getElementById('roster-reassign-form');
    const studentEl = modal?.querySelector('[data-reassign-student]');
    const untilInput = form?.querySelector('[name=resubmit_until]');
    if (!modal || !form || !untilInput) return;

    function closeModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function openModal({ action, until, student }) {
        form.action = action || '';
        untilInput.value = until || '';
        if (studentEl) {
            studentEl.textContent = student ? 'Student: ' + student : '';
        }
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        untilInput.focus();
    }

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.js-roster-reassign-open');
        if (!btn) return;
        const details = btn.closest('details');
        if (details) {
            details.open = false;
        }
        openModal({
            action: btn.dataset.action,
            until: btn.dataset.until,
            student: btn.dataset.student,
        });
    });

    modal.querySelectorAll('[data-reassign-close]').forEach((btn) => {
        btn.addEventListener('click', closeModal);
    });

    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal.classList.contains('flex')) {
            closeModal();
        }
    });
})();
</script>
