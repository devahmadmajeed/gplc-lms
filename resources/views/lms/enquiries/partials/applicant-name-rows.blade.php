@php
    use App\Support\InstituteBranding;

    $fieldClass = 'w-full min-w-[5.5rem] rounded-xl border border-border bg-surface px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20';
    $labelClass = 'mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted';
    $totals = InstituteBranding::interviewSheetTotals();
    $markFields = [
        [
            'name' => 'inter_marks_total',
            'label' => InstituteBranding::interviewSheetColumnLabel('Inter', $totals['inter']),
            'placeholder' => InstituteBranding::interviewSheetMarksPlaceholder($totals['inter'], false),
        ],
        [
            'name' => 'english_ii_marks_total',
            'label' => InstituteBranding::interviewSheetColumnLabel('English-II', $totals['english_ii']),
            'placeholder' => InstituteBranding::interviewSheetMarksPlaceholder($totals['english_ii']),
        ],
        [
            'name' => 'english_i_marks_total',
            'label' => InstituteBranding::interviewSheetColumnLabel('English-I', $totals['english_i']),
            'placeholder' => InstituteBranding::interviewSheetMarksPlaceholder($totals['english_i']),
        ],
        [
            'name' => 'lat_marks_total',
            'label' => InstituteBranding::interviewSheetColumnLabel('LAT', $totals['lat']),
            'placeholder' => InstituteBranding::interviewSheetMarksPlaceholder($totals['lat']),
        ],
    ];
    $emptyApplicantRow = [
        'child_name' => '',
        'father_name' => '',
        'father_occupation' => '',
        'inter_marks_total' => '',
        'english_i_marks_total' => '',
        'english_ii_marks_total' => '',
        'lat_marks_total' => '',
    ];
    $rows = collect($applicantRows ?? [$emptyApplicantRow])
        ->values()
        ->map(fn (array $row, int $index): array => [
            'id' => $row['id'] ?? $index,
            ...array_merge($emptyApplicantRow, array_intersect_key($row, $emptyApplicantRow)),
        ])
        ->all();
@endphp
<div
    class="space-y-4"
    x-data="{
        markFields: @js($markFields),
        emptyRow: @js($emptyApplicantRow),
        rows: @js($rows),
        addRow() {
            this.rows.push({ id: Date.now(), ...this.emptyRow });
        },
        removeRow(index) {
            if (this.rows.length > 1) {
                this.rows.splice(index, 1);
            }
        },
    }"
>
    <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Applicants</p>

    <template x-for="(row, index) in rows" :key="row.id">
        <div class="rounded-xl border border-border bg-surface p-4 shadow-sm">
            <div class="mb-4 flex items-center justify-between gap-2">
                <p class="text-sm font-semibold text-ink">
                    Applicant <span x-text="index + 1"></span>
                </p>
                <button
                    type="button"
                    class="rounded-lg px-2.5 py-1 text-xs font-semibold text-red-700 transition hover:bg-red-50"
                    x-show="rows.length > 1"
                    x-cloak
                    @click="removeRow(index)"
                >
                    Remove
                </button>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="{{ $labelClass }}">Child / applicant name</span>
                    <input
                        type="text"
                        :name="'applicants[' + index + '][child_name]'"
                        x-model="row.child_name"
                        required
                        maxlength="255"
                        class="{{ $fieldClass }}"
                        placeholder="As parent gave it"
                    >
                </label>
                <label class="block">
                    <span class="{{ $labelClass }}">Father name <span class="font-normal normal-case text-ink-muted">(optional)</span></span>
                    <input
                        type="text"
                        :name="'applicants[' + index + '][father_name]'"
                        x-model="row.father_name"
                        maxlength="255"
                        class="{{ $fieldClass }}"
                    >
                </label>
            </div>

            <div class="mt-4 overflow-x-auto">
                <div class="flex min-w-[52rem] gap-3">
                    <label class="block min-w-[11rem] flex-[1.4]">
                        <span class="{{ $labelClass }}">Father occupation</span>
                        <input
                            type="text"
                            :name="'applicants[' + index + '][father_occupation]'"
                            x-model="row.father_occupation"
                            maxlength="255"
                            placeholder="e.g. Business"
                            class="{{ $fieldClass }}"
                        >
                    </label>
                    <template x-for="field in markFields" :key="field.name">
                        <label class="block min-w-[6.5rem] flex-1">
                            <span class="{{ $labelClass }}" x-text="field.label"></span>
                            <input
                                type="text"
                                :name="'applicants[' + index + '][' + field.name + ']'"
                                x-model="row[field.name]"
                                maxlength="32"
                                inputmode="decimal"
                                :placeholder="field.placeholder"
                                class="{{ $fieldClass }}"
                            >
                        </label>
                    </template>
                </div>
            </div>
        </div>
    </template>

    <div class="flex justify-end border-t border-border pt-4">
        <button
            type="button"
            class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/40"
            title="Add another applicant"
            aria-label="Add another applicant"
            @click="addRow()"
        >
            <span class="text-2xl leading-none" aria-hidden="true">+</span>
        </button>
    </div>
</div>
