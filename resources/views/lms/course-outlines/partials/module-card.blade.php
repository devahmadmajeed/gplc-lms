@php
    /** @var \App\Models\CourseOutline $outline */
    /** @var \App\Models\CourseOutlineTopic $topic */
    /** @var \App\Models\CourseOutlineModule $module */
@endphp
<div class="js-module-wrap" id="module-wrap-{{ $module->id }}">
    <details class="overflow-hidden rounded-xl border border-violet-200 bg-violet-50/50 p-3" open>
        <summary class="js-module-summary cursor-pointer list-none text-sm font-semibold text-slate-800">{{ $module->title }}</summary>
        <form method="post" action="{{ staff_route('course-outlines.modules.update', [$outline, $topic, $module]) }}" enctype="multipart/form-data" data-no-reload data-ajax-reset="false" class="mt-3 grid gap-3 rounded-xl border border-violet-200 bg-white p-4 md:grid-cols-2">
            @csrf @method('PUT')
            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase text-violet-700">Module title</span>
                <input name="title" value="{{ $module->title }}" required maxlength="255" class="w-full rounded-xl border border-violet-200 px-3 py-2.5 text-sm">
            </label>
            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase text-violet-700">Week</span>
                <select name="week_number" class="w-full rounded-xl border border-violet-200 px-3 py-2.5 text-sm">
                    @for ($wn = 1; $wn <= 16; $wn++)
                        <option value="{{ $wn }}" @selected((int) ($module->week_number ?: $topic->week_number) === $wn)>Week {{ $wn }}</option>
                    @endfor
                </select>
            </label>
            <label class="block">
                <span class="mb-1 block text-xs font-semibold uppercase text-violet-700">Video link</span>
                <input type="url" name="video_url" value="{{ $module->video_url }}" maxlength="512" class="w-full rounded-xl border border-violet-200 px-3 py-2.5 text-sm">
            </label>
            <div class="js-module-pdf text-xs text-slate-600">
                @if ($module->pdf_path)
                    <a href="{{ \App\Support\StoredPublicPath::url($module->pdf_path) }}" target="_blank" class="font-semibold text-violet-700">Current file</a>
                    <label class="ml-2 inline-flex items-center gap-1"><input type="checkbox" name="remove_pdf" value="1" class="rounded border-violet-200 text-violet-600"> remove</label>
                @else
                    No file
                @endif
                <input type="file" name="pdf" accept="{{ config('lms.document_upload.accept') }}" class="mt-1 w-full rounded-xl border border-violet-200 bg-white px-3 py-2 text-sm">
            </div>
            <div class="js-module-pptx text-xs text-slate-600">
                @if ($module->pptx_path)
                    <a href="{{ \App\Support\StoredPublicPath::url($module->pptx_path) }}" target="_blank" class="font-semibold text-violet-700">Current PPTX</a>
                    <label class="ml-2 inline-flex items-center gap-1"><input type="checkbox" name="remove_pptx" value="1" class="rounded border-violet-200 text-violet-600"> remove</label>
                @else
                    No PPTX
                @endif
                <input type="file" name="pptx" accept=".ppt,.pptx,application/vnd.openxmlformats-officedocument.presentationml.presentation,application/vnd.ms-powerpoint" class="mt-1 w-full rounded-xl border border-violet-200 bg-white px-3 py-2 text-sm">
            </div>
            <label class="block md:col-span-2">
                <span class="mb-1 block text-xs font-semibold uppercase text-violet-700">Module notes</span>
                <textarea name="notes" rows="2" maxlength="5000" class="w-full rounded-xl border border-violet-200 px-3 py-2.5 text-sm">{{ $module->notes }}</textarea>
            </label>
            <div class="md:col-span-2 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="rounded-xl border border-violet-300 px-4 py-2 text-sm font-semibold text-slate-700">Update module</button>
                    <span class="js-ajax-form-status hidden text-sm font-semibold text-emerald-700"></span>
                </div>
                <button type="submit" form="delete-module-{{ $module->id }}" class="text-xs font-semibold text-red-700">Delete module</button>
            </div>
        </form>
    </details>
    <form id="delete-module-{{ $module->id }}" method="post" action="{{ staff_route('course-outlines.modules.destroy', [$outline, $topic, $module]) }}" class="hidden" data-no-reload data-confirm="Delete module?" data-ajax-remove="#module-wrap-{{ $module->id }}">
        @csrf @method('DELETE')
    </form>
</div>
