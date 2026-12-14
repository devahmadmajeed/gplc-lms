@props([
    'assignment',
    'submission' => null,
    'returnForm' => null,
    'hideSubjectLine' => false,
    'student' => null,
])
@php
    use App\Models\Student;

    $student = $student ?? Student::query()->where('user_id', auth()->id())->first();
    $due = $assignment->effectiveDueAt();
    $canSubmit = $student && $assignment->canStudentSubmit($student);
    $pastDue = $due !== null && now()->greaterThan($due);
@endphp
<div class="rounded-xl border border-border p-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0 flex-1">
            <p class="text-sm font-semibold text-ink">{{ $assignment->title }}</p>
            @unless ($hideSubjectLine)
                @if ($assignment->subject_id)
                    <p class="mt-0.5 text-xs font-medium text-accent">{{ $assignment->subject?->name }}</p>
                @else
                    <p class="mt-0.5 text-xs text-ink-muted">General</p>
                @endif
            @endunless
            <p class="mt-1 text-xs text-ink-muted">
                Due {{ $due?->displayDateTime() ?? '—' }}
                · {{ $assignment->gradingSchemeLabel() }}
                @if ($assignment->usesMarksGrading() && $assignment->max_marks)
                    · Max {{ number_format((float) $assignment->max_marks, 0) }} marks
                @endif
            </p>
            @if ($assignment->pdf_path)
                <p class="mt-2"><x-lms.download-link :href="route('student.assignments.file.download', $assignment)" label="Download assignment" /></p>
            @endif
            @if (! $hideSubjectLine && $assignment->subject_id)
                <p class="mt-2"><a href="{{ route('student.courses.show', $assignment->subject_id) }}" class="text-xs font-semibold text-ink-muted hover:text-accent">Open in course →</a></p>
            @endif
        </div>
        <x-lms.feedback-button
            variant="soft"
            class="js-student-feedback-open shrink-0"
            data-url="{{ route('student.assignments.feedback', $assignment) }}"
            data-post-url="{{ route('student.assignments.feedback.store', $assignment) }}"
            data-title="{{ $assignment->title }}"
        />
    </div>

    @if ($submission !== null)
        <div class="mt-4 rounded-lg bg-surface-muted/40 px-3 py-2 text-xs text-ink">
            <p class="font-semibold text-ink">Your submission</p>
            <p class="mt-1">Submitted {{ $submission->submitted_at?->displayDateTime() }}{{ $submission->is_late ? ' (late)' : '' }}</p>
            @if (filled($submission->file_path))
                <p class="mt-2"><x-lms.download-link :href="route('student.assignments.submission.download', $assignment)" label="Download my file" /></p>
            @endif
            <p class="mt-2">Grade:
                @php $gradeDisplay = $assignment->formatSubmissionGrade($submission); @endphp
                @if ($gradeDisplay !== null)
                    <span class="font-semibold">{{ $gradeDisplay }}</span>
                @else
                    <span class="text-ink-muted">Not graded yet</span>
                @endif
            </p>
            @if ($submission->teacher_note)
                <p class="mt-1 text-ink-muted">Teacher note: {{ $submission->teacher_note }}</p>
            @endif
        </div>
        @if ($canSubmit)
            <form method="post" action="{{ route('student.assignments.submit', $assignment) }}" enctype="multipart/form-data" class="mt-3 grid gap-2">
                @csrf
                @if ($returnForm)
                    <input type="hidden" name="return" value="{{ $returnForm }}">
                @endif
                <label class="text-xs font-semibold uppercase text-ink-muted">Replace submission</label>
                <input type="file" name="submission_file" accept="{{ config('lms.document_upload.accept') }}" required class="lms-file-input w-full rounded-lg border-2 border-indigo-300 bg-indigo-50 px-2 py-2 text-sm">
                <span class="text-[11px] text-ink-muted">{{ \App\Support\LmsDocumentUpload::hint() }}</span>
                @error('submission_file')
                    <p class="text-xs text-red-700">{{ $message }}</p>
                @enderror
                <button type="submit" class="lms-btn-prominent">Update submission</button>
            </form>
        @endif
    @elseif ($canSubmit)
        <form method="post" action="{{ route('student.assignments.submit', $assignment) }}" enctype="multipart/form-data" class="mt-4 grid gap-2">
            @csrf
            @if ($returnForm)
                <input type="hidden" name="return" value="{{ $returnForm }}">
            @endif
            <label class="text-xs font-semibold uppercase text-ink-muted">Upload submission</label>
            <input type="file" name="submission_file" accept="{{ config('lms.document_upload.accept') }}" required class="lms-file-input w-full rounded-lg border-2 border-indigo-300 bg-indigo-50 px-2 py-2 text-sm">
            <span class="text-[11px] text-ink-muted">{{ \App\Support\LmsDocumentUpload::hint() }}</span>
            @error('submission_file')
                <p class="text-xs text-red-700">{{ $message }}</p>
            @enderror
            <button type="submit" class="lms-btn-prominent w-fit">Submit assignment</button>
        </form>
    @else
        <p class="mt-4 text-xs text-red-700">
            @if ($assignment->submissions_closed)
                Submissions are closed for this assignment.
            @elseif ($pastDue)
                The due date has passed. Contact your teacher if you need late access.
            @else
                You cannot submit this assignment right now.
            @endif
        </p>
    @endif

    @if (filled($assignment->instructions))
        <div class="mt-4 rounded-lg bg-surface-muted/40 px-3 py-2">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Instructions</p>
            <p class="mt-1 whitespace-pre-wrap text-sm text-ink-muted">{{ $assignment->instructions }}</p>
        </div>
    @endif
</div>

@once
    @include('lms.assignments.partials.feedback-modal')
    @push('scripts')
    <script>
    (() => {
        const modal = document.getElementById('assignment-feedback-modal');
        if (!modal || modal.dataset.studentBound) return;
        modal.dataset.studentBound = '1';
        const list = modal.querySelector('[data-feedback-list]');
        const form = modal.querySelector('[data-feedback-form]');
        const title = modal.querySelector('[data-feedback-title]');
        let getUrl = '';
        let postUrl = '';

        document.addEventListener('click', (e) => {
            const btn = e.target.closest('.js-student-feedback-open');
            if (!btn) return;
            getUrl = btn.dataset.url;
            postUrl = btn.dataset.postUrl;
            title.textContent = 'Feedback — ' + (btn.dataset.title || 'Assignment');
            modal.classList.remove('hidden');
            loadThread();
        });

        modal.querySelector('[data-feedback-close]')?.addEventListener('click', () => modal.classList.add('hidden'));
        modal.querySelector('[data-feedback-backdrop]')?.addEventListener('click', () => modal.classList.add('hidden'));

        async function loadThread() {
            list.innerHTML = '<p class="text-sm text-ink-muted">Loading…</p>';
            const r = await fetch(getUrl, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
            const data = await r.json();
            list.innerHTML = '';
            (data.messages || []).forEach((m) => {
                const el = document.createElement('div');
                el.className = 'rounded-lg border border-border bg-surface-muted/30 px-3 py-2 text-sm';
                el.innerHTML = '<p class="text-xs font-semibold text-ink">' + escapeHtml(m.author) + ' <span class="text-ink-muted">(' + escapeHtml(m.role) + ') · ' + escapeHtml(m.at) + '</span></p><p class="mt-1 whitespace-pre-wrap text-ink-muted">' + escapeHtml(m.body) + '</p>';
                list.appendChild(el);
            });
            if (!data.messages?.length) list.innerHTML = '<p class="text-sm text-ink-muted">No messages yet.</p>';
        }

        function escapeHtml(s) {
            return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
        }

        form?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const body = form.querySelector('[name=body]').value.trim();
            if (!body) return;
            const fd = new FormData();
            fd.append('body', body);
            fd.append('_token', document.querySelector('meta[name=csrf-token]')?.content || '');
            const r = await fetch(postUrl, { method: 'POST', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: fd, credentials: 'same-origin' });
            if (r.ok) {
                form.querySelector('[name=body]').value = '';
                loadThread();
            }
        });
    })();
    </script>
    @endpush
@endonce
