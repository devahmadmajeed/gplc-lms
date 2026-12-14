@php
    $checked = old('share_with_sections', '1') !== '0';
    $siblingHint = $siblingHint ?? 'Other sections where you teach the same subject will receive this content automatically.';
@endphp
<label class="flex items-start gap-3 rounded-xl border border-indigo-200 bg-indigo-50/60 px-4 py-3">
    <input type="hidden" name="share_with_sections" value="0">
    <input
        type="checkbox"
        name="share_with_sections"
        value="1"
        class="mt-0.5 rounded border-border text-accent focus:ring-accent"
        @checked($checked)
        id="share_with_sections"
    >
    <span class="text-sm leading-relaxed text-ink">
        <span class="font-semibold">Share with other sections</span>
        <span class="mt-0.5 block text-xs text-ink-muted">{{ $siblingHint }}</span>
    </span>
</label>
