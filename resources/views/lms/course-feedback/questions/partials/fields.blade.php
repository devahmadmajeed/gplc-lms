@php
    $q = $question ?? null;
@endphp

<label class="block">
    <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Question</span>
    <textarea
        name="body"
        rows="3"
        required
        maxlength="1000"
        class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
        placeholder="e.g. The teacher explains concepts clearly."
    >{{ old('body', $q?->body) }}</textarea>
    @error('body')
        <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
    @enderror
</label>
