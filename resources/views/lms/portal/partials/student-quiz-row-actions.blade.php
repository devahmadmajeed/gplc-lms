@php
    /** @var \App\Models\Quiz $quiz */
    /** @var \App\Models\QuizSubmission|null $submission */
    /** @var \App\Models\Student $student */
    $canSubmit = $quiz->canStudentSubmit($student);
    $hasSubmission = $submission !== null;
@endphp
<div class="relative z-10 flex justify-end" x-data="studentAssignmentActionsMenu()">
    <button
        type="button"
        x-ref="trigger"
        @click="toggleMenu()"
        class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-border bg-surface text-ink-muted hover:bg-surface-muted hover:text-ink"
        :aria-expanded="menuOpen"
        aria-haspopup="true"
        aria-label="Actions"
    >
        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path d="M3 10a1.5 1.5 0 1 1 3 0 1.5 1.5 0 0 1-3 0Zm5.5 0a1.5 1.5 0 1 1 3 0 1.5 1.5 0 0 1-3 0ZM13 10a1.5 1.5 0 1 1 3 0 1.5 1.5 0 0 1-3 0Z" />
        </svg>
    </button>
    <template x-teleport="body">
        <div
            x-show="menuOpen"
            x-cloak
            @click.outside="closeMenu()"
            :style="menuStyle"
            class="rounded-xl border border-border bg-surface py-1 shadow-xl ring-1 ring-black/5"
            role="menu"
        >
            @if (! $quiz->usesLinkResource() && $quiz->pdf_path)
                <a href="{{ route('student.quizzes.file.download', $quiz) }}" role="menuitem" class="lms-assignment-menu-item" @click="closeMenu()">
                    <x-icons name="download" class="h-4 w-4 shrink-0 text-accent" aria-hidden="true" />
                    <span>Download</span>
                </a>
            @endif
            @if ($hasSubmission && filled($submission->file_path))
                <a href="{{ route('student.quizzes.submission.download', $quiz) }}" role="menuitem" class="lms-assignment-menu-item" @click="closeMenu()">
                    <x-icons name="download" class="h-4 w-4 shrink-0 text-accent" aria-hidden="true" />
                    <span>Download my file</span>
                </a>
            @endif
            @if ($canSubmit)
                <button
                    type="button"
                    role="menuitem"
                    class="lms-assignment-menu-item"
                    @click="closeMenu(); window.dispatchEvent(new CustomEvent('student-quiz-resubmit', { detail: { quizId: {{ $quiz->id }}, title: @js($quiz->title), hasSubmission: @js($hasSubmission) } }))"
                >
                    <x-icons name="upload" class="h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true" />
                    <span>{{ $hasSubmission ? 'Re-submission' : 'Submit quiz' }}</span>
                </button>
            @endif
            <x-lms.feedback-button
                variant="menu"
                class="js-student-feedback-open"
                data-url="{{ route('student.quizzes.feedback', $quiz) }}"
                data-post-url="{{ route('student.quizzes.feedback.store', $quiz) }}"
                data-title="{{ $quiz->title }}"
            />
        </div>
    </template>
</div>
