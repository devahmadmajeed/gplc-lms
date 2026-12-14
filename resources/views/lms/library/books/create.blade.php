@extends('layouts.app')
@section('title', 'Add book — '.config('app.name'))
@section('heading', 'Add book')
@section('container_class', 'max-w-[95rem]')
@section('content')
    @include('lms.partials.flash-alerts')

    @include('lms.library.partials.brand-tabs', [
        'libraryBrand' => $libraryBrand,
    ])

    <div class="mb-6"><a href="{{ library_route('books.index', ['library' => $libraryBrand]) }}" class="text-sm font-semibold text-accent">← Back to books</a></div>

    @php
        $emptyBook = [
            'title' => '',
            'title_remainder' => '',
            'publish_year' => '',
            'publisher' => '',
            'artist_name' => '',
            'location_type' => 'physical',
            'location_value' => '',
            'library_category_id' => '',
            'quantity' => 1,
            'fileName' => '',
            'uploadPercent' => null,
            'uploadStatus' => 'idle',
            'uploadError' => '',
        ];
        $oldBooks = old('books');
        if (is_array($oldBooks) && $oldBooks !== []) {
            $initialBooks = collect($oldBooks)
                ->values()
                ->map(fn (array $row, int $index): array => array_merge($emptyBook, $row, [
                    'uid' => 'old-'.$index,
                    'quantity' => max(1, (int) ($row['quantity'] ?? 1)),
                    'library_category_id' => (string) ($row['library_category_id'] ?? ''),
                    'fileName' => '',
                    'uploadPercent' => null,
                    'uploadStatus' => 'idle',
                    'uploadError' => '',
                ]))
                ->all();
        } else {
            $initialBooks = [array_merge($emptyBook, ['uid' => 'new-0'])];
        }
        $fieldClass = 'w-full min-w-0 rounded-lg border border-border bg-surface px-2.5 py-1.5 text-sm outline-none focus:border-accent focus:ring-1 focus:ring-accent/20';
        $labelClass = 'mb-0.5 block text-[10px] font-semibold uppercase tracking-wide text-ink-muted';
        $openCategoriesModal = $errors->has('name') || $errors->has('category');
        $booksIndexUrl = library_route('books.index', ['library' => $libraryBrand]);
    @endphp

    <div
        x-data="{
            categoriesOpen: @js($openCategoriesModal),
            emptyBook: @js($emptyBook),
            books: @js($initialBooks),
            uploading: false,
            formError: '',
            successUrl: @js($booksIndexUrl),
            formEl: null,
            addBook() {
                this.books.push({
                    uid: 'new-' + Date.now() + '-' + this.books.length,
                    ...this.emptyBook,
                    fileName: '',
                    uploadPercent: null,
                    uploadStatus: 'idle',
                    uploadError: '',
                });
            },
            removeBook(index) {
                if (this.uploading || this.books.length <= 1) return;
                this.books.splice(index, 1);
            },
            onFileChange(book, event) {
                const file = event.target.files && event.target.files[0] ? event.target.files[0] : null;
                book.fileName = file ? file.name : '';
                book.uploadPercent = null;
                book.uploadStatus = 'idle';
                book.uploadError = '';
            },
            fileInputFor(book) {
                const root = this.formEl || this.$root;
                return root.querySelector('input[type=file][data-book-uid=\'' + book.uid + '\']');
            },
            fileFor(book) {
                const input = this.fileInputFor(book);
                return input && input.files && input.files[0] ? input.files[0] : null;
            },
            needsLiveUpload() {
                return this.books.some((book) => book.location_type === 'file');
            },
            resetUploadState() {
                this.books.forEach((book) => {
                    book.uploadPercent = null;
                    book.uploadStatus = 'idle';
                    book.uploadError = '';
                });
                this.formError = '';
            },
            async onSubmit(event) {
                if (! this.needsLiveUpload()) {
                    event.target.submit();
                    return;
                }

                if (this.uploading) return;

                this.formEl = event.target;
                this.resetUploadState();

                for (const book of this.books) {
                    if (! String(book.title || '').trim()) {
                        this.formError = 'Each book needs a title.';
                        return;
                    }
                    if (book.location_type === 'file' && ! this.fileFor(book)) {
                        book.uploadStatus = 'error';
                        book.uploadError = 'Please choose a PDF or Word document.';
                        this.formError = 'Upload-type books need a file selected.';
                        return;
                    }
                }

                this.uploading = true;
                const form = event.target;
                const action = form.action;
                const csrf = form.querySelector('[name=_token]')?.value || '';
                const library = form.querySelector('[name=library]')?.value || '';

                try {
                    for (const book of this.books) {
                        await this.uploadOneBook(book, action, csrf, library);
                    }
                    window.location.href = this.successUrl;
                } catch (error) {
                    this.formError = error?.message || 'Upload failed. Please try again.';
                    this.uploading = false;
                }
            },
            uploadOneBook(book, action, csrf, library) {
                return new Promise((resolve, reject) => {
                    const fd = new FormData();
                    fd.append('_token', csrf);
                    fd.append('library', library);
                    fd.append('books[0][title]', String(book.title || '').trim());
                    fd.append('books[0][title_remainder]', String(book.title_remainder || ''));
                    fd.append('books[0][publish_year]', book.publish_year === '' || book.publish_year === null ? '' : String(book.publish_year));
                    fd.append('books[0][publisher]', String(book.publisher || ''));
                    fd.append('books[0][artist_name]', String(book.artist_name || ''));
                    fd.append('books[0][location_type]', String(book.location_type || 'physical'));
                    fd.append('books[0][location_value]', book.location_type === 'file' ? '' : String(book.location_value || ''));
                    fd.append('books[0][library_category_id]', String(book.library_category_id || ''));
                    fd.append('books[0][quantity]', book.location_type === 'file' ? '1' : String(Math.max(1, Number(book.quantity) || 1)));

                    const file = this.fileFor(book);
                    const isFileUpload = book.location_type === 'file' && file;
                    if (isFileUpload) {
                        fd.append('books[0][file]', file, file.name);
                    }

                    book.uploadStatus = 'uploading';
                    book.uploadError = '';
                    book.uploadPercent = isFileUpload ? 0 : 100;

                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', action);
                    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                    xhr.setRequestHeader('Accept', 'application/json');

                    xhr.upload.onprogress = (event) => {
                        if (! isFileUpload || ! event.lengthComputable || event.total <= 0) return;
                        book.uploadPercent = Math.min(99, Math.round((event.loaded / event.total) * 100));
                    };

                    xhr.onload = () => {
                        let payload = null;
                        try {
                            payload = JSON.parse(xhr.responseText || '');
                        } catch (e) {
                            payload = null;
                        }

                        if (xhr.status >= 200 && xhr.status < 300 && payload && payload.ok === true) {
                            book.uploadPercent = 100;
                            book.uploadStatus = 'done';
                            if (payload.redirect) {
                                this.successUrl = payload.redirect;
                            }
                            resolve();
                            return;
                        }

                        let message = 'Could not save this book.';
                        if (payload) {
                            if (payload.message) {
                                message = payload.message;
                            } else if (payload.errors) {
                                const first = Object.values(payload.errors).flat()[0];
                                if (first) message = first;
                            }
                        } else if (xhr.status >= 400) {
                            message = 'Upload failed (HTTP ' + xhr.status + ').';
                        } else {
                            message = 'Server did not confirm the save. Please try again.';
                        }

                        book.uploadStatus = 'error';
                        book.uploadError = message;
                        reject(new Error(message));
                    };

                    xhr.onerror = () => {
                        const message = 'Network error while uploading.';
                        book.uploadStatus = 'error';
                        book.uploadError = message;
                        reject(new Error(message));
                    };

                    xhr.send(fd);
                });
            },
        }"
    >
        <x-lms.data-shell :title="'New items — '.\App\Support\LibraryBrand::shortLabel($libraryBrand)">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-ink-muted">Categories listed here belong only to this library.</p>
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
                action="{{ library_route('books.store') }}"
                enctype="multipart/form-data"
                class="space-y-3"
                @submit.prevent="onSubmit($event)"
            >
                @csrf
                <input type="hidden" name="library" value="{{ $libraryBrand }}">

                <div class="space-y-3">
                    <template x-for="(book, index) in books" :key="book.uid">
                        <div
                            class="rounded-xl border border-border bg-surface p-3 shadow-sm"
                            :class="{
                                'ring-2 ring-accent/30': book.uploadStatus === 'uploading',
                                'ring-2 ring-emerald-300/60': book.uploadStatus === 'done',
                                'ring-2 ring-red-300/60': book.uploadStatus === 'error',
                            }"
                        >
                            <div class="mb-2 flex items-center justify-between gap-2">
                                <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">
                                    Book <span x-text="index + 1"></span>
                                </p>
                                <button
                                    type="button"
                                    class="rounded-lg px-2 py-1 text-xs font-semibold text-red-700 transition hover:bg-red-50 disabled:opacity-40"
                                    x-show="books.length > 1"
                                    x-cloak
                                    :disabled="uploading"
                                    @click="removeBook(index)"
                                >
                                    Remove
                                </button>
                            </div>

                            <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                                <label class="block sm:col-span-2">
                                    <span class="{{ $labelClass }}">Title</span>
                                    <input
                                        type="text"
                                        :name="'books[' + index + '][title]'"
                                        x-model="book.title"
                                        required
                                        :disabled="uploading"
                                        class="{{ $fieldClass }}"
                                        placeholder="Title"
                                    >
                                </label>
                                <label class="block">
                                    <span class="{{ $labelClass }}">Category</span>
                                    <select
                                        :name="'books[' + index + '][library_category_id]'"
                                        x-model="book.library_category_id"
                                        :disabled="uploading"
                                        class="{{ $fieldClass }}"
                                    >
                                        <option value="">No category</option>
                                        @foreach ($categories as $category)
                                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="block sm:col-span-2 lg:col-span-3">
                                    <span class="{{ $labelClass }}">Subtitle</span>
                                    <input
                                        type="text"
                                        :name="'books[' + index + '][title_remainder]'"
                                        x-model="book.title_remainder"
                                        :disabled="uploading"
                                        class="{{ $fieldClass }}"
                                        placeholder="Subtitle"
                                    >
                                </label>
                            </div>

                            <div class="mt-2 grid gap-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
                                <label class="block">
                                    <span class="{{ $labelClass }}">Year</span>
                                    <input
                                        type="number"
                                        :name="'books[' + index + '][publish_year]'"
                                        x-model="book.publish_year"
                                        min="1000"
                                        max="2100"
                                        :disabled="uploading"
                                        class="{{ $fieldClass }}"
                                        placeholder="Year"
                                    >
                                </label>
                                <label class="block">
                                    <span class="{{ $labelClass }}">Publisher</span>
                                    <input
                                        type="text"
                                        :name="'books[' + index + '][publisher]'"
                                        x-model="book.publisher"
                                        :disabled="uploading"
                                        class="{{ $fieldClass }}"
                                        placeholder="Publisher"
                                    >
                                </label>
                                <label class="block">
                                    <span class="{{ $labelClass }}">Artist</span>
                                    <input
                                        type="text"
                                        :name="'books[' + index + '][artist_name]'"
                                        x-model="book.artist_name"
                                        :disabled="uploading"
                                        class="{{ $fieldClass }}"
                                        placeholder="Author"
                                    >
                                </label>
                                <label class="block">
                                    <span class="{{ $labelClass }}">Type</span>
                                    <select
                                        :name="'books[' + index + '][location_type]'"
                                        x-model="book.location_type"
                                        :disabled="uploading"
                                        class="{{ $fieldClass }}"
                                    >
                                        <option value="physical">Physical / shelf</option>
                                        <option value="online">Link</option>
                                        <option value="file">Online (PDF / DOC)</option>
                                    </select>
                                </label>
                                <label class="block sm:col-span-2 lg:col-span-1 xl:col-span-1" x-show="book.location_type !== 'file'" x-cloak>
                                    <span class="{{ $labelClass }}" x-text="book.location_type === 'online' ? 'URL' : 'Location'"></span>
                                    <input
                                        type="text"
                                        :name="'books[' + index + '][location_value]'"
                                        x-model="book.location_value"
                                        :disabled="uploading"
                                        class="{{ $fieldClass }}"
                                        :placeholder="book.location_type === 'online' ? 'https://…' : 'Rack / shelf'"
                                    >
                                </label>
                                <label class="block sm:col-span-2 lg:col-span-2 xl:col-span-2" x-show="book.location_type === 'file'" x-cloak>
                                    <span class="{{ $labelClass }}">File</span>
                                    <input
                                        type="file"
                                        :name="'books[' + index + '][file]'"
                                        :data-book-uid="book.uid"
                                        accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                                        :disabled="uploading"
                                        class="{{ $fieldClass }} file:mr-2 file:rounded-md file:border-0 file:bg-surface-muted file:px-2 file:py-1 file:text-[10px] file:font-semibold"
                                        @change="onFileChange(book, $event)"
                                    >
                                    <p class="mt-1 truncate text-[11px] text-ink-muted" x-show="book.fileName" x-cloak>
                                        Selected: <span class="font-medium text-ink" x-text="book.fileName"></span>
                                    </p>
                                </label>
                                <label class="block" x-show="book.location_type !== 'file'" x-cloak>
                                    <span class="{{ $labelClass }}">Qty</span>
                                    <input
                                        type="number"
                                        :name="'books[' + index + '][quantity]'"
                                        x-model.number="book.quantity"
                                        min="1"
                                        max="100"
                                        :disabled="uploading"
                                        class="{{ $fieldClass }}"
                                    >
                                </label>
                            </div>

                            <div
                                class="mt-3 rounded-lg border border-border/80 bg-surface-muted/50 px-3 py-2.5"
                                x-show="book.location_type === 'file' && (book.uploadStatus === 'uploading' || book.uploadStatus === 'done' || book.uploadStatus === 'error' || book.fileName)"
                                x-cloak
                            >
                                <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                    <p class="min-w-0 flex-1 truncate font-medium text-ink">
                                        <span x-text="book.fileName || 'Document'"></span>
                                    </p>
                                    <p
                                        class="shrink-0 font-semibold tabular-nums"
                                        :class="{
                                            'text-accent': book.uploadStatus === 'uploading',
                                            'text-emerald-700': book.uploadStatus === 'done',
                                            'text-red-700': book.uploadStatus === 'error',
                                            'text-ink-muted': book.uploadStatus === 'idle',
                                        }"
                                        x-text="book.uploadStatus === 'done'
                                            ? 'Done'
                                            : (book.uploadStatus === 'error'
                                                ? 'Failed'
                                                : (book.uploadPercent === null ? 'Ready' : (book.uploadPercent + '%')))"
                                    ></p>
                                </div>
                                <div class="h-2.5 w-full overflow-hidden rounded-full bg-white/80 ring-1 ring-border/60">
                                    <div
                                        class="h-full rounded-full transition-[width] duration-150 ease-out"
                                        :class="{
                                            'bg-accent': book.uploadStatus === 'uploading' || book.uploadStatus === 'idle',
                                            'bg-emerald-500': book.uploadStatus === 'done',
                                            'bg-red-500': book.uploadStatus === 'error',
                                        }"
                                        :style="'width:' + (book.uploadPercent === null ? 0 : book.uploadPercent) + '%'"
                                    ></div>
                                </div>
                                <p class="mt-1.5 text-[11px] text-red-700" x-show="book.uploadError" x-text="book.uploadError" x-cloak></p>
                            </div>
                        </div>
                    </template>
                </div>

                @if ($errors->any() && ! $errors->has('name') && ! $errors->has('category'))
                    <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                        <ul class="list-inside list-disc">
                            @foreach ($errors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div
                    class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
                    x-show="formError"
                    x-text="formError"
                    x-cloak
                ></div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border pt-4">
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-dashed border-border bg-surface px-4 py-2 text-sm font-semibold text-ink shadow-sm transition hover:border-accent hover:text-accent disabled:opacity-40"
                        :disabled="uploading"
                        @click="addBook()"
                    >
                        <span class="text-lg leading-none" aria-hidden="true">+</span>
                        Add another book
                    </button>
                    <button
                        type="submit"
                        class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-accent-hover disabled:cursor-wait disabled:opacity-70"
                        :disabled="uploading"
                    >
                        <span x-show="! uploading">Save books</span>
                        <span x-show="uploading" x-cloak>Uploading…</span>
                    </button>
                </div>
            </form>
        </x-lms.data-shell>

        @include('lms.library.books.partials.manage-categories-modal')
    </div>
@endsection
