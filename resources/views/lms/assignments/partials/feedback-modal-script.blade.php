@php
    $feedbackTrigger = $feedbackTrigger ?? '.js-feedback-open';
    $studentDelegated = $studentDelegated ?? false;
    $teacherDelegated = $teacherDelegated ?? (! $studentDelegated);
@endphp
<script>
(() => {
    const modal = document.getElementById('assignment-feedback-modal');
    if (!modal) return;
    const list = modal.querySelector('[data-feedback-list]');
    const form = modal.querySelector('[data-feedback-form]');
    const title = modal.querySelector('[data-feedback-title]');
    let getUrl = '';
    let postUrl = '';

    function escapeHtml(s) {
        return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
    }

    function renderMessage(m) {
        const el = document.createElement('div');
        el.className = 'rounded-lg border border-border bg-surface-muted/30 px-3 py-2 text-sm';
        let html = '<p class="text-xs font-semibold text-ink">' + escapeHtml(m.author)
            + ' <span class="text-ink-muted">(' + escapeHtml(m.role) + ') · ' + escapeHtml(m.at) + '</span></p>';
        if (m.body) {
            html += '<p class="mt-1 whitespace-pre-wrap text-ink-muted">' + escapeHtml(m.body) + '</p>';
        }
        if (m.attachment_url) {
            html += '<p class="mt-2"><a href="' + escapeHtml(m.attachment_url) + '" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-xs font-semibold text-accent hover:underline">'
                + '<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75M19.5 14.25l-2.25 2.25m0 0-2.25 2.25m2.25-2.25H4.5" /></svg>'
                + escapeHtml(m.attachment_name || 'View attachment') + '</a></p>';
        }
        el.innerHTML = html;
        return el;
    }

    async function loadThread() {
        list.innerHTML = '<p class="text-sm text-ink-muted">Loading…</p>';
        const r = await fetch(getUrl, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
        if (!r.ok) {
            list.innerHTML = '<p class="text-sm text-red-600">Could not load feedback. Please try again.</p>';
            return;
        }
        const data = await r.json();
        list.innerHTML = '';
        (data.messages || []).forEach((m) => list.appendChild(renderMessage(m)));
        if (!data.messages?.length) list.innerHTML = '<p class="text-sm text-ink-muted">No messages yet.</p>';
    }

    function openFeedback(btn) {
        getUrl = btn.dataset.url;
        postUrl = btn.dataset.postUrl;
        title.textContent = 'Feedback — ' + (btn.dataset.student || btn.dataset.title || 'Student');
        modal.classList.remove('hidden');
        loadThread();
    }

    function bindDelegatedClick(selector, flagKey) {
        if (modal.dataset[flagKey] === '1') {
            return;
        }
        modal.dataset[flagKey] = '1';
        document.addEventListener('click', (e) => {
            const btn = e.target.closest(selector);
            if (!btn) return;
            e.preventDefault();
            openFeedback(btn);
        });
    }

    @if ($studentDelegated)
    bindDelegatedClick('.js-student-feedback-open', 'studentFeedbackDelegated');
    @elseif ($teacherDelegated)
    bindDelegatedClick(@json($feedbackTrigger), 'teacherFeedbackDelegated');
    @else
    document.querySelectorAll(@json($feedbackTrigger)).forEach((btn) => {
        btn.addEventListener('click', () => openFeedback(btn));
    });
    @endif

    modal.querySelector('[data-feedback-close]')?.addEventListener('click', () => modal.classList.add('hidden'));
    modal.querySelector('[data-feedback-backdrop]')?.addEventListener('click', () => modal.classList.add('hidden'));

    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const body = form.querySelector('[name=body]').value.trim();
        const fileInput = form.querySelector('[name=attachment]');
        const file = fileInput?.files?.[0];
        if (!body && !file) return;

        const fd = new FormData();
        if (body) fd.append('body', body);
        if (file) {
            const safeFile = typeof window.lmsSanitizeUploadFile === 'function'
                ? window.lmsSanitizeUploadFile(file)
                : file;
            fd.append('attachment', safeFile);
        }
        fd.append('_token', document.querySelector('meta[name=csrf-token]')?.content || '');

        const r = await fetch(postUrl, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: fd,
            credentials: 'same-origin',
        });
        if (r.ok) {
            form.querySelector('[name=body]').value = '';
            if (fileInput) fileInput.value = '';
            loadThread();
        }
    });
})();
</script>
