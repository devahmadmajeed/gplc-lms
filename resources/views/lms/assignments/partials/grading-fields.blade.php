@php
    $gradable = $gradable ?? $assignment;
    $scheme = old('grading_scheme', $gradable->grading_scheme ?? 'marks');
@endphp
<label class="block">
    <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Grading scheme</span>
    <select name="grading_scheme" id="grading_scheme" required class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
        @foreach ($gradable::gradingSchemeOptions() as $value => $label)
            <option value="{{ $value }}" @selected($scheme === $value)>{{ $label }}</option>
        @endforeach
    </select>
</label>
<label class="block" id="max_marks_wrap">
    <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Maximum marks</span>
    <input
        type="number"
        step="0.01"
        min="0"
        inputmode="decimal"
        data-lms-decimal-mark="1"
        name="max_marks"
        id="max_marks"
        value="{{ old('max_marks', $gradable->max_marks ?? '') }}"
        class="lms-mark-input w-full rounded-xl border border-border px-3 py-2.5 text-sm"
    >
</label>
<script>
    (() => {
        const scheme = document.getElementById('grading_scheme');
        const wrap = document.getElementById('max_marks_wrap');
        const input = document.getElementById('max_marks');
        if (!scheme || !wrap || !input) return;
        const sync = () => {
            const marks = scheme.value === 'marks';
            wrap.classList.toggle('hidden', !marks);
            input.required = marks;
            if (!marks) input.removeAttribute('required');
        };
        scheme.addEventListener('change', sync);
        sync();
    })();
</script>
