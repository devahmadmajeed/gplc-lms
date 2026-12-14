@php
    /** @var \App\Models\Enquiry|null $enquiry */
    $trackLabels = \App\Models\Enquiry::academicTrackStatusLabels();
@endphp
<div class="grid gap-4 sm:grid-cols-3">
    @foreach (['matric_status' => 'Matric', 'inter_status' => 'Inter', 'lat_status' => 'LAT'] as $field => $label)
        @php
            $selected = old($field, isset($enquiry) ? $enquiry->{$field} : null);
        @endphp
        <label class="block">
            <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">{{ $label }}</span>
            <select
                name="{{ $field }}"
                class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
            >
                <option value="" @selected($selected === null || $selected === '')>— Not set —</option>
                @foreach ($trackLabels as $value => $text)
                    <option value="{{ $value }}" @selected((string) $selected === (string) $value)>{{ $text }}</option>
                @endforeach
            </select>
        </label>
    @endforeach
</div>
