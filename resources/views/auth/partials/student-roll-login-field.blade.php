@php
    $rollPrefix = $lmsRollPrefix ?? \App\Support\StudentRoll::prefix();
    $rollExample = $rollPrefix !== '' ? $rollPrefix.'101' : '101';
    $rollValue = old('roll_no');
    if ($rollPrefix !== '' && $rollValue !== null && $rollValue !== '' && ! \App\Support\StudentRoll::inputIncludesDisplayPrefix($rollValue)) {
        $rollValue = $rollPrefix.\App\Support\StudentRoll::normalize($rollValue);
    }
    $inputClass = $inputClass ?? 'block w-full rounded-lg border border-border bg-white px-3 py-2.5 text-sm text-ink shadow-sm outline-none transition placeholder:text-ink-muted/60 focus:border-maroon-700 focus:ring-2 focus:ring-maroon-700/20';
@endphp

<label for="roll_no" class="mb-1.5 block text-sm font-medium text-ink">Roll number</label>

@if ($rollPrefix !== '')
    <div class="mb-1.5 inline-flex items-center rounded-md border border-border bg-surface-muted px-2.5 py-1 font-mono text-xs font-semibold text-ink">
        Required prefix: {{ $rollPrefix }}
    </div>
@endif

<input
    id="roll_no"
    name="roll_no"
    type="text"
    value="{{ $rollValue }}"
    autocomplete="off"
    autocapitalize="none"
    autocorrect="off"
    spellcheck="false"
    required
    autofocus
    placeholder="{{ $rollExample }}"
    class="{{ $inputClass }}"
>
