@extends('layouts.app')
@section('title', 'Timetable — '.config('app.name'))
@section('heading', 'Timetable')
@section('container_class', 'max-w-[92rem]')
@section('content')
    @include('lms.partials.flash-alerts')
    <x-lms.data-shell title="Select batch">
        <form method="get" action="{{ portal_timetable_route() }}" class="flex flex-wrap items-end gap-3">
            <label class="block w-full min-w-0 sm:min-w-[14rem] sm:max-w-md"><span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Batch</span>
                <select name="batch_id" onchange="this.form.submit()" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                    @foreach ($batches as $b)
                        <option value="{{ $b->id }}" @selected((string) $batchId === (string) $b->id)>{{ $b->displayLabel() }}</option>
                    @endforeach
                </select></label>
        </form>
    </x-lms.data-shell>

    @if ($batchId && $batches->isNotEmpty())
        @if (! $hasTimetableDocumentsTable)
            <x-lms.data-shell title="Timetable files" class="mt-8">
            </x-lms.data-shell>
        @elseif ($canUploadDocuments)
            <x-lms.data-shell title="Upload timetable file" class="mt-8">
                <form method="post" action="{{ route('timetable.documents.store') }}" enctype="multipart/form-data" class="grid gap-3 sm:grid-cols-2" id="timetable-upload-form">
                    @csrf
                    <input type="hidden" name="batch_id" value="{{ $batchId }}">
                    <label class="block sm:col-span-2">
                        <input name="title" maxlength="255" class="w-full rounded-xl border border-border px-3 py-2 text-sm" placeholder="e.g. Spring 2026 Semester Timetable">
                    </label>
                    <label class="block sm:col-span-2">
                        <input type="file" name="timetable_file" id="timetable_file_input" accept="application/pdf,image/*" required class="w-full rounded-xl border border-border bg-white px-3 py-2 text-sm">
                    </label>
                    <div id="timetable-upload-preview" class="hidden sm:col-span-2">
                        <div class="overflow-hidden rounded-xl border border-border bg-surface-muted/30 p-2">
                            <div id="timetable-upload-preview-inner" class="flex max-h-52 items-center justify-center overflow-hidden"></div>
                        </div>
                        <p id="timetable-upload-preview-name" class="mt-1.5 truncate text-xs text-ink-muted"></p>
                    </div>
                    <div class="sm:col-span-2"><button type="submit" class="rounded-xl bg-accent px-4 py-2.5 text-sm font-semibold text-white">Upload timetable</button></div>
                </form>
            </x-lms.data-shell>
        @endif

        <x-lms.data-shell :title="'Uploaded timetables ('.$documents->count().')'" class="mt-10">
            <ul class="space-y-2 text-sm">
                @forelse ($documents as $doc)
                    @php
                        $isImage = str_starts_with((string) ($doc->file_mime ?? ''), 'image/');
                        $isPdf = str_contains((string) ($doc->file_mime ?? ''), 'pdf') || str_ends_with(strtolower((string) $doc->file_path), '.pdf');
                        $fileUrl = \App\Support\StoredPublicPath::url($doc->file_path);
                    @endphp
                    <li class="rounded-lg border border-border p-3">
                        <div class="flex flex-wrap items-start gap-3">
                            @if ($isImage || $isPdf)
                                <a href="{{ $fileUrl }}" target="_blank" rel="noopener" class="shrink-0 overflow-hidden rounded-lg border border-border bg-white">
                                    @if ($isImage)
                                        <img src="{{ $fileUrl }}" alt="" class="h-28 w-40 object-cover object-top">
                                    @else
                                        <iframe src="{{ $fileUrl }}#toolbar=0&navpanes=0" title="Timetable preview" class="pointer-events-none h-28 w-40 bg-white"></iframe>
                                    @endif
                                </a>
                            @endif
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <p class="font-semibold text-ink">{{ $doc->title ?: 'Semester timetable' }}</p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <a href="{{ $fileUrl }}" target="_blank" class="text-sm font-semibold text-accent">View full</a>
                                        @if ($canUploadDocuments)
                                            <form method="post" action="{{ route('timetable.documents.destroy', $doc) }}" onsubmit="return confirm('Remove timetable file?');">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="text-xs font-semibold text-red-700">Remove</button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="text-ink-muted">No timetable files uploaded for this semester/class yet.</li>
                @endforelse
            </ul>
        </x-lms.data-shell>
    @endif
@endsection

@if ($canUploadDocuments ?? false)
    @push('scripts')
    <script>
    (() => {
        const input = document.getElementById('timetable_file_input');
        const wrap = document.getElementById('timetable-upload-preview');
        const inner = document.getElementById('timetable-upload-preview-inner');
        const nameEl = document.getElementById('timetable-upload-preview-name');
        if (!input || !wrap || !inner) return;

        let objectUrl = null;

        function clearPreview() {
            if (objectUrl) {
                URL.revokeObjectURL(objectUrl);
                objectUrl = null;
            }
            inner.innerHTML = '';
            wrap.classList.add('hidden');
            if (nameEl) nameEl.textContent = '';
        }

        input.addEventListener('change', () => {
            clearPreview();
            const file = input.files?.[0];
            if (!file) return;

            objectUrl = URL.createObjectURL(file);
            wrap.classList.remove('hidden');
            if (nameEl) nameEl.textContent = file.name;

            if (file.type.startsWith('image/')) {
                const img = document.createElement('img');
                img.src = objectUrl;
                img.alt = 'Timetable preview';
                img.className = 'max-h-52 w-full object-contain';
                inner.appendChild(img);
            } else if (file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf')) {
                const iframe = document.createElement('iframe');
                iframe.src = objectUrl + '#toolbar=0&navpanes=0';
                iframe.title = 'Timetable preview';
                iframe.className = 'h-52 w-full max-w-md rounded border-0 bg-white';
                inner.appendChild(iframe);
            } else {
                inner.innerHTML = '<p class="px-2 py-4 text-xs text-ink-muted">Preview not available for this file type.</p>';
            }
        });

        document.getElementById('timetable-upload-form')?.addEventListener('reset', clearPreview);
    })();
    </script>
    @endpush
@endif
