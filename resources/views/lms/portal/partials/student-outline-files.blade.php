@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\CourseOutlineAttachment> $attachments */
    /** @var \App\Models\CourseOutline|null $bookOutline */
    $bookOutline = $bookOutline ?? null;
    $bookTitle = filled($bookTitle ?? null) ? $bookTitle : 'Course outline';
    $bookDownloadUrl = $bookOutline !== null && filled($bookPdfPath ?? null)
        ? route('student.course-outlines.book.download', $bookOutline)
        : null;
@endphp

@if ($bookDownloadUrl || $attachments->isNotEmpty())
    <div class="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @if ($bookDownloadUrl)
            <div class="flex flex-col rounded-xl border border-border bg-surface-muted/30 p-4">
                <span class="text-xs font-bold uppercase tracking-wide text-accent">PDF</span>
                <span class="mt-2 break-words text-sm font-semibold text-ink">{{ $bookTitle }}</span>
                <div class="mt-3">
                    <x-lms.download-link :href="$bookDownloadUrl" />
                </div>
            </div>
        @endif
        @foreach ($attachments as $attachment)
            <div class="flex flex-col rounded-xl border border-border bg-surface-muted/30 p-4">
                <span class="text-xs font-bold uppercase tracking-wide text-ink-muted">{{ strtoupper($attachment->kind) }}</span>
                <span class="mt-2 break-words text-sm font-semibold text-ink">{{ $attachment->displayName() }}</span>
                @if ($attachment->fileUrl())
                    <div class="mt-3">
                        <x-lms.download-link :href="route('student.course-files.download', $attachment)" />
                    </div>
                @endif
            </div>
        @endforeach
    </div>
@endif
