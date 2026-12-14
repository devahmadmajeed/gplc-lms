@php
    /** @var object $row */
    /** @var \Illuminate\Support\Collection<int, \App\Models\CourseOutline>|\App\Models\CourseOutline|null $outlines */
    /** @var \App\Models\CourseOutline|null $outline */
    $subjectOutlines = collect($outlines ?? ($outline ? [$outline] : []))
        ->filter()
        ->values();
    $sid = (int) $row->id;
    $due = $dueBySubject->get($sid, [
        'assignment_next' => null,
        'quiz_next' => null,
        'assignment_count' => 0,
        'quiz_count' => 0,
    ]);
    $outlinesWithFiles = $subjectOutlines->filter(fn ($o) => $o->hasOutlineFiles());
    $showOutlineFiles = $outlinesWithFiles->isNotEmpty();
    $fileCount = $outlinesWithFiles->sum(function ($o) {
        return $o->attachments->count() + (filled($o->book_pdf_path) ? 1 : 0);
    });
@endphp
<details
    id="course-subject-{{ $sid }}"
    class="student-course-toggle overflow-hidden rounded-2xl border border-border bg-surface shadow-card"
    @if ($loop->first ?? false) open @endif
>
    <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-2 bg-gradient-to-r from-indigo-700 to-violet-700 px-4 py-3.5 text-white sm:gap-3 sm:px-5">
        <span class="flex min-w-0 items-center gap-2">
            <svg class="student-course-chevron h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M7.22 4.97a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 1 1-1.06-1.06L10.94 10 7.22 6.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
            </svg>
            <span class="truncate text-base font-semibold">{{ $row->name }}</span>
        </span>
        <span class="flex shrink-0 flex-wrap items-center gap-2 text-[11px] font-semibold">
            @if ($showOutlineFiles)
                <span class="rounded-full bg-white/20 px-2 py-0.5">{{ $fileCount }} outline {{ Str::plural('file', $fileCount) }}</span>
            @endif
            <span class="rounded-full bg-white/20 px-2 py-0.5">{{ $due['assignment_count'] }} assignments</span>
            <span class="rounded-full bg-white/20 px-2 py-0.5">{{ $due['quiz_count'] }} quizzes</span>
        </span>
    </summary>
    <div class="border-t border-border/80 p-4 sm:p-5">
        @if ($showOutlineFiles)
            <div class="mb-5 space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-ink-muted">Course outline</h3>
                @foreach ($outlinesWithFiles as $teacherOutline)
                    <div>
                        @if ($outlinesWithFiles->count() > 1)
                            <p class="mb-2 text-sm font-semibold text-ink">
                                {{ $teacherOutline->teacher?->name ?? 'Teacher' }}
                            </p>
                        @endif
                        @include('lms.portal.partials.student-outline-files', [
                            'attachments' => $teacherOutline->attachments,
                            'bookPdfPath' => $teacherOutline->book_pdf_path,
                            'bookTitle' => $teacherOutline->book_title,
                            'bookOutline' => $teacherOutline,
                        ])
                    </div>
                @endforeach
            </div>
        @endif

        <div class="space-y-1 text-xs text-ink-muted">
            <p>Assignments due ahead: {{ $due['assignment_count'] }}@if ($due['assignment_next']) · next {{ $due['assignment_next']->due_at?->displayDateTime() }} @endif</p>
            <p>Quizzes ahead: {{ $due['quiz_count'] }}@if ($due['quiz_next']) · next {{ $due['quiz_next']->scheduled_at?->displayDateTime() }} @endif</p>
        </div>

        <a href="{{ route('student.courses.show', $sid) }}" class="mt-4 inline-flex text-sm font-semibold text-accent hover:text-accent-hover">
            Open full course →
        </a>
    </div>
</details>
