@php
    /** @var \App\Models\ImportantStudyMaterialAttachment $attachment */
    $readOnly = $readOnly ?? false;
@endphp
<div
    id="attachment-tile-{{ $attachment->id }}"
    class="ism-file-tile flex h-auto flex-col overflow-hidden rounded-xl border border-border/80 bg-white shadow-sm sm:h-[17.5rem]"
    @if (! $readOnly) x-data="{ editing: false }" @endif
>
    <div class="relative min-h-40 flex-1 overflow-hidden bg-slate-100 sm:min-h-0">
        @if ($attachment->isVideo() && $attachment->youtubeThumbnailUrl())
            <a href="{{ $attachment->video_url }}" target="_blank" rel="noopener" class="block h-full">
                <img src="{{ $attachment->youtubeThumbnailUrl() }}" alt="" class="h-full w-full object-cover" loading="lazy">
                <span class="absolute inset-0 flex items-center justify-center bg-black/20">
                    <span class="rounded-full bg-white/95 px-3 py-1 text-xs font-semibold text-ink">Play on YouTube</span>
                </span>
            </a>
        @elseif ($attachment->isPdf() && $attachment->fileUrl())
            <iframe src="{{ $attachment->fileUrl() }}#toolbar=0&navpanes=0" title="{{ $attachment->displayName() }}" class="h-full w-full border-0" loading="lazy"></iframe>
        @elseif ($attachment->isImage() && $attachment->fileUrl())
            <a href="{{ $attachment->fileUrl() }}" target="_blank" rel="noopener" class="block h-full">
                <img src="{{ $attachment->fileUrl() }}" alt="{{ $attachment->displayName() }}" class="h-full w-full object-cover" loading="lazy">
            </a>
        @elseif ($attachment->isPptx())
            <a href="{{ $attachment->fileUrl() }}" target="_blank" rel="noopener" class="flex h-full flex-col items-center justify-center gap-2 bg-violet-50 p-4">
                <span class="flex h-16 w-16 items-center justify-center rounded-2xl bg-violet-600 text-xl font-bold text-white">PPT</span>
                <span class="text-xs font-semibold text-violet-900">Open presentation</span>
            </a>
        @elseif ($attachment->fileUrl())
            <a href="{{ $attachment->fileUrl() }}" target="_blank" rel="noopener" class="flex h-full flex-col items-center justify-center gap-2 bg-sky-50 p-4">
                <span class="flex h-16 w-16 items-center justify-center rounded-2xl bg-sky-600 text-xl font-bold text-white">DOC</span>
                <span class="text-xs font-semibold text-sky-900">Open file</span>
            </a>
        @endif
    </div>

    <div class="shrink-0 border-t border-border/60 bg-surface px-3 py-2.5">
        <p class="truncate text-sm font-semibold text-ink" title="{{ $attachment->displayName() }}">{{ $attachment->displayName() }}</p>
        @if ($readOnly)
            <div class="mt-2">
                @if ($attachment->fileUrl() && ! $attachment->isVideo())
                    <x-lms.download-link :href="route('student.important-materials.download', $attachment)" />
                @elseif ($attachment->video_url)
                    <a href="{{ $attachment->video_url }}" target="_blank" rel="noopener" class="text-xs font-semibold text-accent hover:text-accent-hover">Watch video</a>
                @endif
            </div>
        @else
            <div class="mt-2 flex flex-wrap items-center gap-2" x-show="!editing">
                @if ($attachment->fileUrl())
                    <a href="{{ $attachment->fileUrl() }}" target="_blank" rel="noopener" class="text-xs font-semibold text-accent">Open</a>
                @elseif ($attachment->video_url)
                    <a href="{{ $attachment->video_url }}" target="_blank" rel="noopener" class="text-xs font-semibold text-accent">Watch</a>
                @endif
                <button type="button" @click="editing = true" class="text-xs font-semibold text-indigo-700 hover:text-indigo-900">Edit</button>
                <form method="post" action="{{ staff_route('important-materials.attachments.destroy', $attachment) }}" data-no-reload data-confirm="Remove this item?" class="inline">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-xs font-semibold text-red-600 hover:text-red-700">Remove</button>
                </form>
            </div>
            <form
                x-show="editing"
                x-cloak
                method="post"
                action="{{ staff_route('important-materials.attachments.update', $attachment) }}"
                enctype="multipart/form-data"
                data-no-reload
                data-ajax-reset="false"
                class="mt-2 space-y-2"
                @submit="editing = false"
            >
                @csrf @method('PUT')
                <input type="text" name="title" value="{{ $attachment->title ?? $attachment->displayName() }}" required maxlength="255" class="w-full rounded-lg border border-border px-2 py-1.5 text-xs">
                @if ($attachment->isVideo())
                    <input type="url" name="video_url" value="{{ $attachment->video_url }}" maxlength="512" class="w-full rounded-lg border border-border px-2 py-1.5 text-xs" placeholder="YouTube URL">
                @else
                    <input type="file" name="file" class="w-full text-[11px] text-ink-muted file:mr-2 file:rounded file:border-0 file:bg-indigo-600 file:px-2 file:py-1 file:text-[10px] file:font-semibold file:text-white">
                @endif
                <div class="flex gap-2">
                    <button type="submit" data-ajax-loading-label="Saving…" class="rounded-md bg-indigo-600 px-2.5 py-1 text-[11px] font-semibold text-white">Save</button>
                    <button type="button" @click="editing = false" class="rounded-md border border-border px-2.5 py-1 text-[11px] font-semibold text-ink-muted">Cancel</button>
                </div>
            </form>
        @endif
    </div>
</div>
