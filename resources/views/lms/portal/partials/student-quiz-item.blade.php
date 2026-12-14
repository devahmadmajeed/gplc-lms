@props([
    'quiz',
    'submission' => null,
    'returnForm' => null,
    'hideSubjectLine' => false,
])
@php
    use App\Models\Student;

    $student = $student ?? Student::query()->where('user_id', auth()->id())->first();
    $canSubmit = $student && $quiz->canStudentSubmit($student);
    $extension = $student ? $quiz->studentResubmitUntil($student) : null;
@endphp
<div class="rounded-xl border border-border p-4">
    <div>
        <p class="text-sm font-semibold text-ink">{{ $quiz->title }}</p>
        @unless ($hideSubjectLine)
            @if ($quiz->subject_id)
                <p class="mt-0.5 text-xs font-medium text-accent">{{ $quiz->subject?->name }}</p>
            @else
                <p class="mt-0.5 text-xs text-ink-muted">General</p>
            @endif
        @endunless
        <p class="mt-1 text-xs text-ink-muted">Submit before: {{ $quiz->scheduled_at?->displayDateTime() }} ({{ \App\Support\LmsDueDate::timezoneLabel() }})</p>
        @if ($extension)
            <p class="mt-1 text-xs font-semibold text-amber-800">Extended until {{ $extension->displayDateTime() }}</p>
        @endif
        @if ($quiz->usesLinkResource() && $quiz->link_url)
            <p class="mt-2"><a href="{{ $quiz->link_url }}" target="_blank" rel="noopener" class="lms-btn-prominent inline-flex text-xs">Open quiz link</a></p>
        @elseif ($quiz->pdf_path)
            <p class="mt-2"><x-lms.download-link :href="route('student.quizzes.file.download', $quiz)" label="Download quiz" /></p>
        @endif
        @if (! $hideSubjectLine && $quiz->subject_id)
            <p class="mt-2"><a href="{{ route('student.courses.show', $quiz->subject_id) }}" class="text-xs font-semibold text-ink-muted hover:text-accent">Open in course →</a></p>
        @endif
    </div>

    @if ($submission !== null)
        <div class="mt-4 rounded-lg bg-surface-muted/40 px-3 py-2 text-xs text-ink">
            <p class="font-semibold text-ink">Your submission</p>
            <p class="mt-1">Uploaded {{ $submission->submitted_at?->displayDateTime() }}</p>
            @if (filled($submission->file_path))
                <p class="mt-2"><x-lms.download-link :href="route('student.quizzes.submission.download', $quiz)" label="Download my file" /></p>
            @endif
            <p class="mt-2">Grade:
                @if ($grade = $quiz->formatSubmissionGrade($submission))
                    <span class="font-semibold">{{ $grade }}</span>
                @else
                    <span class="text-ink-muted">Not graded yet</span>
                @endif
            </p>
            @if ($submission->teacher_note)
                <p class="mt-1 text-ink-muted">Teacher note: {{ $submission->teacher_note }}</p>
            @endif
        </div>
        @if ($canSubmit)
            <form method="post" action="{{ route('student.quizzes.submit', $quiz) }}" enctype="multipart/form-data" class="mt-3 grid gap-2">
                @csrf
                @if ($returnForm)
                    <input type="hidden" name="return" value="{{ $returnForm }}">
                @endif
                <label class="text-xs font-semibold uppercase text-ink-muted">Replace quiz file</label>
                <input type="file" name="submission_file" accept="{{ config('lms.document_upload.accept') }}" required class="lms-file-input w-full rounded-lg border-2 border-indigo-300 bg-indigo-50 px-2 py-2 text-sm">
                <span class="text-[11px] text-ink-muted">{{ \App\Support\LmsDocumentUpload::hint() }}</span>
                @error('submission_file')
                    <p class="text-xs text-red-700">{{ $message }}</p>
                @enderror
                <button type="submit" class="lms-btn-prominent w-fit">Update submission</button>
            </form>
        @endif
    @elseif ($canSubmit)
        <form method="post" action="{{ route('student.quizzes.submit', $quiz) }}" enctype="multipart/form-data" class="mt-4 grid gap-2">
            @csrf
            @if ($returnForm)
                <input type="hidden" name="return" value="{{ $returnForm }}">
            @endif
            <label class="text-xs font-semibold uppercase text-ink-muted">Upload quiz attempt</label>
            <input type="file" name="submission_file" accept="{{ config('lms.document_upload.accept') }}" required class="lms-file-input w-full rounded-lg border-2 border-indigo-300 bg-indigo-50 px-2 py-2 text-sm">
            <span class="text-[11px] text-ink-muted">{{ \App\Support\LmsDocumentUpload::hint() }}</span>
            @error('submission_file')
                <p class="text-xs text-red-700">{{ $message }}</p>
            @enderror
            <button type="submit" class="lms-btn-prominent w-fit">Submit quiz</button>
        </form>
    @else
        <p class="mt-4 text-xs text-red-700">The deadline for this quiz has passed. Contact your teacher if you need an extension.</p>
    @endif

    @if (filled($quiz->instructions))
        <div class="mt-4 rounded-lg bg-surface-muted/40 px-3 py-2">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Instructions</p>
            <p class="mt-1 whitespace-pre-wrap text-sm text-ink-muted">{{ $quiz->instructions }}</p>
        </div>
    @endif
</div>
