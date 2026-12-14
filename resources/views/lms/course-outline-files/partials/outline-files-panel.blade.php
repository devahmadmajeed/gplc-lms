@php
    /** @var \App\Models\Batch $batch */
    /** @var \App\Models\Subject $subject */
    /** @var \App\Models\CourseOutline|null $outline */
    $workingOutline = $outline?->contentOutline();
    $attachments = $workingOutline?->attachments ?? collect();
@endphp

<div class="rounded-2xl border border-border bg-surface p-5 shadow-card">
    <p class="mb-4 text-xs leading-relaxed text-ink-muted">
        Upload PDF, Word, PowerPoint, or JPG files. Students in this class who take this subject will see them on their Courses page.
    </p>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($attachments as $attachment)
            <div class="flex flex-col rounded-xl border border-border/80 bg-white p-3 shadow-sm">
                <p class="truncate text-sm font-semibold text-ink" title="{{ $attachment->displayName() }}">{{ $attachment->displayName() }}</p>
                <p class="mt-1 text-[11px] uppercase tracking-wide text-ink-muted">{{ $attachment->kind }}</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    @if ($attachment->fileUrl())
                        <a href="{{ $attachment->fileUrl() }}" target="_blank" rel="noopener" class="text-xs font-semibold text-accent">Open</a>
                    @endif
                    <form method="post" action="{{ route('course-outline-files.attachments.destroy', $attachment) }}" onsubmit="return confirm('Remove this file?');" class="inline">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-xs font-semibold text-red-600">Remove</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="rounded-xl border border-dashed border-border bg-surface-muted/30 px-4 py-8 text-center text-sm text-ink-muted sm:col-span-2 lg:col-span-3">
                No course outline files uploaded yet.
            </p>
        @endforelse
    </div>

    <form
        method="post"
        action="{{ route('course-outline-files.attachments.store') }}"
        enctype="multipart/form-data"
        class="mt-4 grid gap-3 rounded-xl border border-sky-200 bg-sky-50/40 p-4 md:grid-cols-[1fr_1fr_auto] md:items-end"
    >
        @csrf
        <input type="hidden" name="batch_id" value="{{ $batch->id }}">
        <input type="hidden" name="subject_id" value="{{ $subject->id }}">
        <label class="block">
            <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Title (optional)</span>
            <input type="text" name="document_title" maxlength="255" placeholder="e.g. Semester outline" class="w-full rounded-xl border border-border bg-white px-3 py-2 text-sm">
        </label>
        <label class="block">
            <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Files</span>
            <input type="file" name="files[]" multiple required accept=".pdf,.doc,.docx,.jpg,.jpeg,.ppt,.pptx" class="lms-file-input-sky w-full rounded-xl px-3 py-2.5 text-sm">
        </label>
        <button type="submit" class="rounded-xl bg-sky-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-sky-800">Upload</button>
    </form>
    @error('files')
        <p class="mt-2 text-xs font-medium text-red-700">{{ $message }}</p>
    @enderror
</div>
