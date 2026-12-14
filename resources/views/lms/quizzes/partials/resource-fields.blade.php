@php
    $quiz = $quiz ?? null;
    $mode = old('resource_mode', $quiz->resource_mode ?? \App\Models\Quiz::RESOURCE_FILE);
@endphp
<fieldset class="grid gap-3 rounded-xl border border-border bg-surface-muted/30 p-4">
    <legend class="px-1 text-xs font-semibold uppercase text-ink-muted">Quiz material (choose one)</legend>
    <div class="flex flex-wrap gap-4 text-sm">
        <label class="inline-flex items-center gap-2 font-medium">
            <input type="radio" name="resource_mode" value="file" @checked($mode === 'file') class="resource-mode-radio rounded border-border text-accent">
            Upload file
        </label>
        <label class="inline-flex items-center gap-2 font-medium">
            <input type="radio" name="resource_mode" value="link" @checked($mode === 'link') class="resource-mode-radio rounded border-border text-accent">
            External link
        </label>
    </div>
    <div id="quiz-resource-file" class="grid gap-2 @if($mode === 'link') hidden @endif">
        @if ($quiz?->pdf_path && $mode !== 'link')
        @endif
        <label class="block text-xs font-semibold uppercase text-ink-muted">Quiz file</label>
        <input type="file" name="pdf" accept="{{ config('lms.document_upload.accept') }}" class="lms-file-input w-full rounded-xl border-2 border-indigo-300 bg-indigo-50 px-3 py-2.5 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
    </div>
    <div id="quiz-resource-link" class="grid gap-2 @if($mode !== 'link') hidden @endif">
        <label class="block text-xs font-semibold uppercase text-ink-muted">Quiz link URL</label>
        <input type="url" name="link_url" value="{{ old('link_url', $quiz->link_url ?? '') }}" placeholder="https://..." class="lms-select w-full rounded-xl border border-border px-3 py-2.5 text-sm">
    </div>
</fieldset>
<script>
    (() => {
        const radios = document.querySelectorAll('.resource-mode-radio');
        const fileWrap = document.getElementById('quiz-resource-file');
        const linkWrap = document.getElementById('quiz-resource-link');
        if (!radios.length || !fileWrap || !linkWrap) return;
        const sync = () => {
            const link = [...radios].find(r => r.checked)?.value === 'link';
            fileWrap.classList.toggle('hidden', link);
            linkWrap.classList.toggle('hidden', !link);
        };
        radios.forEach(r => r.addEventListener('change', sync));
        sync();
    })();
</script>
