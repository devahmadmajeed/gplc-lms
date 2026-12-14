@php
    /** @var \App\Models\LibraryBook $book */
    /** @var \Illuminate\Support\Collection<int, \App\Models\LibraryCategory> $categories */
@endphp
<div
    class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-6"
    x-data="{ locationType: @js(old('location_type', $book->location_type ?: 'physical')) }"
>
    <div class="sm:col-span-2 lg:col-span-1">
        <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Sr No</span>
        <p class="rounded-lg border border-border bg-surface-muted px-2.5 py-2 font-mono text-sm text-ink">{{ $book->sr_no }}</p>
    </div>
    <label class="block">
        <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Year</span>
        <input type="number" name="publish_year" value="{{ old('publish_year', $book->publish_year) }}" min="1000" max="2100" class="w-full rounded-lg border border-border px-2.5 py-2 text-sm">
        @error('publish_year')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </label>
    <div class="grid gap-3 sm:col-span-2 sm:grid-cols-2 lg:col-span-4 xl:col-span-4">
        <label class="block">
            <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Title</span>
            <input type="text" name="title" value="{{ old('title', $book->title) }}" required class="w-full rounded-lg border border-border px-2.5 py-2 text-sm">
            @error('title')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </label>
        <label class="block">
            <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Subtitle</span>
            <input type="text" name="title_remainder" value="{{ old('title_remainder', $book->title_remainder) }}" class="w-full rounded-lg border border-border px-2.5 py-2 text-sm" placeholder="Subtitle">
            @error('title_remainder')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </label>
    </div>
    <label class="block sm:col-span-2 lg:col-span-2">
        <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Category</span>
        <select name="library_category_id" class="w-full rounded-lg border border-border px-2.5 py-2 text-sm">
            <option value="">No category</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('library_category_id', $book->library_category_id) === (string) $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
        @error('library_category_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </label>
    <label class="block">
        <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Publisher</span>
        <input type="text" name="publisher" value="{{ old('publisher', $book->publisher) }}" class="w-full rounded-lg border border-border px-2.5 py-2 text-sm">
        @error('publisher')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </label>
    <label class="block">
        <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Artist</span>
        <input type="text" name="artist_name" value="{{ old('artist_name', $book->artist_name) }}" class="w-full rounded-lg border border-border px-2.5 py-2 text-sm" placeholder="Author">
        @error('artist_name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </label>
    <label class="block">
        <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Location type</span>
        <select name="location_type" class="w-full rounded-lg border border-border px-2.5 py-2 text-sm" x-model="locationType">
            <option value="physical">Physical / shelf</option>
            <option value="online">Link</option>
            <option value="file">Online (PDF / DOC)</option>
        </select>
        @error('location_type')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </label>
    <label class="block sm:col-span-2 lg:col-span-2" x-show="locationType !== 'file'" x-cloak>
        <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-ink-muted" x-text="locationType === 'online' ? 'URL' : 'Location'"></span>
        <input type="text" name="location_value" value="{{ old('location_value', $book->location_value) }}" class="w-full rounded-lg border border-border px-2.5 py-2 text-sm" :placeholder="locationType === 'online' ? 'https://…' : 'e.g. Rack A-12'">
        @error('location_value')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </label>
    <div class="block sm:col-span-2 lg:col-span-2" x-show="locationType === 'file'" x-cloak>
        <span class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-ink-muted">Book file</span>
        @if ($book->hasDownloadableFile())
            <p class="mb-2 text-xs text-ink-muted">
                Current file:
                <a href="{{ $book->openUrl() }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-accent hover:text-accent-hover">
                    {{ $book->fileDisplayName() ?? 'Open file' }}
                </a>
                — upload a new file to replace it.
            </p>
        @endif
        <input
            type="file"
            name="file"
            accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
            class="w-full rounded-lg border border-border px-2.5 py-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-surface-muted file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-ink"
            @change="$dispatch('library-file-change', $event.target.files && $event.target.files[0] ? $event.target.files[0] : null)"
        >
        <p class="mt-1 text-[11px] text-ink-muted">PDF, DOC, or DOCX.</p>
        @error('file')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
    </div>
</div>
