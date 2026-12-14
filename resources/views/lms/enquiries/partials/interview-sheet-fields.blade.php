@php
    /** @var \App\Models\Enquiry|null $enquiry */
    $fieldClass = 'w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20';
    $labelClass = 'mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted';
    $totals = \App\Support\InstituteBranding::interviewSheetTotals();
    $markFields = [
        'inter_marks_total' => ['label' => 'Inter', 'total' => $totals['inter']],
        'english_ii_marks_total' => ['label' => 'English-II', 'total' => $totals['english_ii']],
        'english_i_marks_total' => ['label' => 'English-I', 'total' => $totals['english_i']],
        'lat_marks_total' => ['label' => 'LAT', 'total' => $totals['lat']],
    ];
@endphp
<div class="grid gap-4 sm:grid-cols-2">
    <label class="block sm:col-span-2">
        <span class="{{ $labelClass }}">Father occupation</span>
        <input
            type="text"
            name="father_occupation"
            value="{{ old('father_occupation', isset($enquiry) ? $enquiry->father_occupation : null) }}"
            maxlength="255"
            placeholder="e.g. Business, Government service"
            class="{{ $fieldClass }}"
        >
    </label>
    @foreach ($markFields as $name => $config)
        <label class="block">
            <span class="{{ $labelClass }}">{{ \App\Support\InstituteBranding::interviewSheetColumnLabel($config['label'], $config['total']) }}</span>
            <input
                type="text"
                name="{{ $name }}"
                value="{{ old($name, isset($enquiry) ? $enquiry->{$name} : null) }}"
                maxlength="32"
                inputmode="decimal"
                placeholder="{{ \App\Support\InstituteBranding::interviewSheetMarksPlaceholder($config['total'], $config['label'] !== 'Inter') }}"
                class="{{ $fieldClass }}"
            >
        </label>
    @endforeach
</div>
