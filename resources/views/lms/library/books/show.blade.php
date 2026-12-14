@extends('layouts.app')
@section('title', $book->displayTitle().' — Library')
@section('heading', 'Book details')
@section('content')
    @include('lms.partials.flash-alerts')

    @include('lms.library.partials.brand-tabs', [
        'libraryBrand' => $libraryBrand,
    ])

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <a href="{{ library_route('books.index', ['library' => $libraryBrand]) }}" class="text-sm font-semibold text-accent">← Back to books</a>
        @include('lms.library.books.partials.book-actions', ['book' => $book, 'includeView' => false])
    </div>

    @php
        $openCategoriesModal = $errors->has('name') || $errors->has('category');
    @endphp

    <div
        x-data="{
            categoriesOpen: @js($openCategoriesModal),
            uploading: false,
            uploadPercent: null,
            fileName: '',
            formError: '',
            onFileSelected(file) {
                this.fileName = file ? file.name : '';
                this.uploadPercent = null;
                this.formError = '';
            },
            onSubmit(event) {
                const form = event.target;
                const locationType = form.querySelector('[name=location_type]')?.value;
                const fileInput = form.querySelector('input[name=file]');
                const hasNewFile = locationType === 'file' && fileInput && fileInput.files && fileInput.files.length > 0;
                if (! hasNewFile) return;

                event.preventDefault();
                if (this.uploading) return;

                this.uploading = true;
                this.formError = '';
                this.uploadPercent = 0;
                this.fileName = fileInput.files[0].name;

                const xhr = new XMLHttpRequest();
                xhr.open('POST', form.action);
                xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                xhr.setRequestHeader('Accept', 'application/json');

                xhr.upload.onprogress = (e) => {
                    if (! e.lengthComputable || e.total <= 0) return;
                    this.uploadPercent = Math.min(99, Math.round((e.loaded / e.total) * 100));
                };

                xhr.onload = () => {
                    let payload = null;
                    try {
                        payload = JSON.parse(xhr.responseText || '');
                    } catch (e) {
                        payload = null;
                    }

                    if (xhr.status >= 200 && xhr.status < 300 && payload && payload.ok === true) {
                        this.uploadPercent = 100;
                        window.location.href = payload.redirect || window.location.href;
                        return;
                    }

                    let message = 'Could not save this book.';
                    if (payload) {
                        if (payload.message) message = payload.message;
                        else if (payload.errors) {
                            const first = Object.values(payload.errors).flat()[0];
                            if (first) message = first;
                        }
                    } else if (xhr.status >= 400) {
                        message = 'Upload failed (HTTP ' + xhr.status + ').';
                    } else {
                        message = 'Server did not confirm the save. Please try again.';
                    }

                    this.formError = message;
                    this.uploading = false;
                };

                xhr.onerror = () => {
                    this.formError = 'Network error while uploading.';
                    this.uploading = false;
                };

                xhr.send(new FormData(form));
            },
        }"
        @library-file-change="onFileSelected($event.detail)"
    >
        <x-lms.data-shell title="{{ $book->displayTitle() }}">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-ink-muted">
                    Catalog:
                    <span class="font-semibold {{ $book->is_active ? 'text-ink' : 'text-ink-muted' }}">
                        {{ $book->is_active ? 'Active' : 'Deactivated' }}
                    </span>
                    · Availability:
                    <span class="font-semibold capitalize text-ink">{{ str_replace('_', ' ', $book->availability_status) }}</span>
                </p>
                <button
                    type="button"
                    class="rounded-xl bg-accent px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-accent-hover"
                    @click="categoriesOpen = true"
                    :disabled="uploading"
                >
                    Manage categories
                </button>
            </div>
            <form
                method="post"
                action="{{ library_route('books.update', $book) }}"
                enctype="multipart/form-data"
                class="space-y-4"
                @submit="onSubmit($event)"
            >
                @csrf
                @method('PUT')
                <input type="hidden" name="library" value="{{ $libraryBrand }}">
                @include('lms.library.books.partials.form-fields')

                <div
                    class="rounded-lg border border-border/80 bg-surface-muted/50 px-3 py-2.5"
                    x-show="fileName || uploading"
                    x-cloak
                >
                    <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                        <p class="min-w-0 flex-1 truncate font-medium text-ink" x-text="fileName || 'Document'"></p>
                        <p class="shrink-0 font-semibold tabular-nums text-accent" x-text="uploadPercent === null ? 'Ready' : (uploadPercent + '%')"></p>
                    </div>
                    <div class="h-2.5 w-full overflow-hidden rounded-full bg-white/80 ring-1 ring-border/60">
                        <div
                            class="h-full rounded-full bg-accent transition-[width] duration-150 ease-out"
                            :style="'width:' + (uploadPercent === null ? 0 : uploadPercent) + '%'"
                        ></div>
                    </div>
                </div>

                <div
                    class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
                    x-show="formError"
                    x-text="formError"
                    x-cloak
                ></div>

                <button
                    type="submit"
                    class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white disabled:cursor-wait disabled:opacity-70"
                    :disabled="uploading"
                >
                    <span x-show="! uploading">Save changes</span>
                    <span x-show="uploading" x-cloak>Uploading…</span>
                </button>
            </form>
        </x-lms.data-shell>

        @include('lms.library.books.partials.manage-categories-modal')
    </div>

    <x-lms.data-shell title="Recent holds" class="mt-6">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead>
                    <tr class="border-b border-border text-xs font-semibold uppercase tracking-wider text-ink-muted">
                        <th class="pb-2 pr-3">Requester</th>
                        <th class="pb-2 pr-3">Status</th>
                        <th class="pb-2 pr-3">Requested</th>
                        <th class="pb-2">Due</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($book->holds as $hold)
                        <tr class="border-b border-border/70">
                            <td class="py-2 pr-3">{{ $hold->requester?->name ?? '—' }} <span class="text-ink-muted">({{ $hold->requester_role }})</span></td>
                            <td class="py-2 pr-3 capitalize">{{ $hold->status }}</td>
                            <td class="py-2 pr-3 tabular-nums text-ink-muted">{{ $hold->requested_at?->displayDateTime24() ?? '—' }}</td>
                            <td class="py-2 tabular-nums text-ink-muted">{{ $hold->due_at?->displayDate() ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-ink-muted">No holds yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-lms.data-shell>
@endsection
