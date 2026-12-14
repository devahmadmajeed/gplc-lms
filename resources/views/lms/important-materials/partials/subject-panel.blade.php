@php
    /** @var \App\Models\Batch|null $batch */
    /** @var \App\Models\Subject $subject */
    /** @var \App\Models\ImportantStudyMaterial|null $hub */
    $readOnly = $readOnly ?? false;
    $attachments = $hub?->contentMaterial()->attachments ?? collect();
    $docAttachments = $attachments->filter(fn ($a) => ! $a->isVideo())->values();
    $videoAttachments = $attachments->filter(fn ($a) => $a->isVideo())->values();
@endphp

<div class="grid gap-4 lg:grid-cols-2">
    {{-- Documents column --}}
    <section class="ism-material-column flex min-h-0 flex-col rounded-xl border border-sky-200/80 bg-sky-50/30 p-4 sm:min-h-[20rem]">
        <h4 class="mb-3 text-xs font-bold uppercase tracking-wider text-sky-800">Documents &amp; files</h4>
        <div class="min-h-0 flex-1 space-y-3">
            @forelse ($docAttachments as $attachment)
                @include('lms.important-materials.partials.attachment-tile', ['attachment' => $attachment, 'readOnly' => $readOnly])
            @empty
                <p class="rounded-lg border border-dashed border-sky-200 bg-white/80 px-3 py-8 text-center text-sm text-ink-muted">No documents yet.</p>
            @endforelse
        </div>
        @if (! $readOnly && $batch)
            <form
                method="post"
                action="{{ staff_route('important-materials.attachments.store') }}"
                enctype="multipart/form-data"
                data-no-reload
                data-ajax-reset="false"
                class="mt-4 space-y-2 rounded-lg border border-sky-300/80 bg-white p-3"
            >
                @csrf
                <input type="hidden" name="batch_id" value="{{ $batch->id }}">
                <input type="hidden" name="subject_id" value="{{ $subject->id }}">
                <input type="hidden" name="upload_type" value="documents">
                <label class="block">
                    <span class="mb-1 block text-[11px] font-semibold text-ink-muted">Title</span>
                    <input type="text" name="document_title" maxlength="255" placeholder="e.g. Chapter 3 notes" class="w-full rounded-lg border border-border px-2.5 py-1.5 text-xs">
                </label>
                <label class="block">
                    <input type="file" name="files[]" multiple accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.ppt,.pptx" class="w-full text-[11px] file:rounded file:border-0 file:bg-sky-600 file:px-2 file:py-1 file:text-[10px] file:font-semibold file:text-white">
                </label>
                <button type="submit" data-ajax-loading-label="Uploading…" class="w-full rounded-lg bg-sky-700 px-3 py-2 text-xs font-semibold text-white">Add documents</button>
            </form>
        @endif
    </section>

    {{-- Videos column --}}
    <section class="ism-material-column flex min-h-0 flex-col rounded-xl border border-violet-200/80 bg-violet-50/30 p-4 sm:min-h-[20rem]" @if (! $readOnly) x-data="{ videoRows: [{ title: '', url: '' }] }" @endif>
        <h4 class="mb-3 text-xs font-bold uppercase tracking-wider text-violet-800">YouTube videos</h4>
        <div class="min-h-0 flex-1 space-y-3">
            @forelse ($videoAttachments as $attachment)
                @include('lms.important-materials.partials.attachment-tile', ['attachment' => $attachment, 'readOnly' => $readOnly])
            @empty
                <p class="rounded-lg border border-dashed border-violet-200 bg-white/80 px-3 py-8 text-center text-sm text-ink-muted">No videos yet.</p>
            @endforelse
        </div>
        @if (! $readOnly && $batch)
            <form
                method="post"
                action="{{ staff_route('important-materials.attachments.store') }}"
                data-no-reload
                data-ajax-reset="false"
                class="mt-4 space-y-2 rounded-lg border border-violet-300/80 bg-white p-3"
            >
                @csrf
                <input type="hidden" name="batch_id" value="{{ $batch->id }}">
                <input type="hidden" name="subject_id" value="{{ $subject->id }}">
                <input type="hidden" name="upload_type" value="videos">
                <template x-for="(row, index) in videoRows" :key="index">
                    <div class="space-y-1.5 rounded-lg border border-violet-100 bg-violet-50/50 p-2">
                        <input type="text" :name="'video_titles[' + index + ']'" x-model="row.title" maxlength="255" placeholder="Video title" class="w-full rounded-lg border border-border px-2.5 py-1.5 text-xs">
                        <div class="flex gap-1">
                            <input type="url" :name="'video_urls[' + index + ']'" x-model="row.url" maxlength="512" placeholder="YouTube URL" class="min-w-0 flex-1 rounded-lg border border-border px-2.5 py-1.5 text-xs">
                            <button type="button" x-show="videoRows.length > 1" @click="videoRows.splice(index, 1)" class="shrink-0 px-2 text-[11px] font-semibold text-red-600">×</button>
                        </div>
                    </div>
                </template>
                <button type="button" @click="videoRows.push({ title: '', url: '' })" class="text-[11px] font-semibold text-violet-700">+ Add another video</button>
                <button type="submit" data-ajax-loading-label="Saving…" class="w-full rounded-lg bg-violet-700 px-3 py-2 text-xs font-semibold text-white">Add videos</button>
            </form>
        @endif
    </section>
</div>
