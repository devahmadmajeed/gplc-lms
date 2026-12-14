@extends('layouts.app')
@section('title', 'Assignments — '.config('app.name'))
@section('heading', 'Assignments')
@section('container_class', 'max-w-[95rem]')
@section('content')
    @include('lms.important-materials.partials.toggle-styles')
    @include('lms.partials.flash-alerts')

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('student.courses') }}" class="text-sm font-semibold text-accent hover:text-accent-hover">← All courses</a>
        <a href="{{ route('student.quizzes') }}" class="text-sm font-semibold text-ink-muted hover:text-accent">Quizzes</a>
    </div>

    @if (! $student || ! $batch)
        <x-lms.data-shell title="Portal setup pending">
            <p class="text-sm text-ink-muted">Your student account is not linked to an active class yet.</p>
        </x-lms.data-shell>
    @else
        <div class="mb-6 rounded-2xl border border-border bg-gradient-to-br from-accent-soft via-surface to-surface-muted/40 p-5 shadow-card sm:p-6">
            <p class="mt-1 text-xl font-bold text-ink">{{ $batch->displayLabel() }}</p>
            <p class="mt-2 text-sm font-medium text-ink">{{ $assignments->count() }} {{ Str::plural('assignment', $assignments->count()) }}</p>
        </div>

        @if ($assignments->isEmpty())
            <x-lms.data-shell title="No assignments">
                <p class="text-sm text-ink-muted">There are no assignments posted for your class right now.</p>
            </x-lms.data-shell>
        @else
            <div class="space-y-3">
                @foreach ($assignmentGroups as $group)
                    @include('lms.portal.partials.student-assignments-subject-toggle', [
                        'group' => $group,
                        'student' => $student,
                        'assignmentSubmissions' => $assignmentSubmissions,
                        'open' => true,
                    ])
                @endforeach
            </div>
        @endif
    @endif

    <div
        id="student-assignment-resubmit-modal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="student-assignment-resubmit-title"
    >
        <div class="w-full max-w-md rounded-2xl border border-border bg-surface p-5 shadow-xl">
            <div class="mb-4 flex items-start justify-between gap-3">
                <h2 id="student-assignment-resubmit-title" class="text-lg font-semibold text-ink">Upload submission</h2>
                <button type="button" data-resubmit-close class="text-ink-muted hover:text-ink" aria-label="Close">×</button>
            </div>
            <p class="mb-3 text-sm text-ink-muted" data-resubmit-assignment-title></p>
            <form id="student-assignment-resubmit-form" method="post" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <input type="hidden" name="return" value="assignments">
                <label class="block">
                    <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Submission file</span>
                    <input type="file" name="submission_file" accept="{{ config('lms.document_upload.accept') }}" required class="w-full rounded-xl border border-border bg-white px-3 py-2 text-sm">
                </label>
                @error('submission_file')
                    <p class="text-xs text-red-700">{{ $message }}</p>
                @enderror
                <div class="flex justify-end gap-2">
                    <button type="button" data-resubmit-close class="rounded-lg border border-border px-4 py-2 text-sm font-semibold text-ink-muted">Cancel</button>
                    <button type="submit" class="rounded-lg bg-accent px-4 py-2 text-sm font-semibold text-white">Upload</button>
                </div>
            </form>
        </div>
    </div>

    @include('lms.assignments.partials.feedback-modal')

    @push('scripts')
    @include('lms.assignments.partials.feedback-modal-script', ['studentDelegated' => true])
    <script>
    (() => {
        const modal = document.getElementById('student-assignment-resubmit-modal');
        const form = document.getElementById('student-assignment-resubmit-form');
        const titleEl = modal?.querySelector('[data-resubmit-assignment-title]');
        if (!modal || !form) return;

        const submitUrlBase = @json(url('/student/assignments'));

        window.addEventListener('student-assignment-resubmit', (e) => {
            const { assignmentId, title, hasSubmission } = e.detail || {};
            form.action = submitUrlBase + '/' + String(assignmentId) + '/submit';
            if (titleEl) {
                titleEl.textContent = (hasSubmission ? 'Replace your file for: ' : 'Submit file for: ') + (title || 'Assignment');
            }
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        });

        modal.querySelectorAll('[data-resubmit-close]').forEach((btn) => {
            btn.addEventListener('click', () => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            });
        });

        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        });

    })();
    </script>
    @endpush
@endsection
