@php
    /** @var \App\Models\Batch $batch */
    /** @var \App\Models\Subject $subject */
    /** @var \App\Models\CourseOutline|null $outline */
    $open = $open ?? false;
    $content = $outline?->contentOutline();
    $fileCount = $content?->attachments->count() ?? 0;
    if ($content?->book_pdf_path) {
        $fileCount++;
    }
@endphp
<details
    id="course-outline-subject-{{ $subject->id }}"
    class="overflow-hidden rounded-2xl border border-border bg-surface shadow-card"
    @if ($open) open @endif
>
    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 bg-gradient-to-r from-indigo-700 to-violet-700 px-4 py-3.5 text-white sm:px-5">
        <span class="flex min-w-0 items-center gap-2">
            <svg class="h-4 w-4 shrink-0 transition-transform duration-200 [[open]>&]:rotate-90" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M7.22 4.97a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 1 1-1.06-1.06L10.94 10 7.22 6.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
            </svg>
            <span class="truncate text-base font-semibold">{{ $subject->name }}</span>
        </span>
        <span class="flex shrink-0 items-center gap-2 text-[11px] font-semibold">
            <span class="rounded-full bg-white/20 px-2 py-0.5">{{ $fileCount }} {{ Str::plural('file', $fileCount) }}</span>
        </span>
    </summary>
    <div class="border-t border-border/80 p-4 sm:p-5">
        @include('lms.course-outline-files.partials.outline-files-panel', [
            'batch' => $batch,
            'subject' => $subject,
            'outline' => $outline,
        ])
    </div>
</details>
