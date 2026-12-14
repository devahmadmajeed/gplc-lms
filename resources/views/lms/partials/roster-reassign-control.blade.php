@props([
    'action',
    'studentId' => null,
    'defaultUntil' => '',
    'studentName' => '',
])
<button
    type="button"
    class="js-roster-reassign-open cursor-pointer rounded-lg border border-border bg-surface px-2.5 py-1.5 text-xs font-semibold text-ink hover:bg-surface-muted"
    data-action="{{ $action }}"
    data-until="{{ $defaultUntil }}"
    data-student="{{ $studentName }}"
>
    Reassign
</button>
