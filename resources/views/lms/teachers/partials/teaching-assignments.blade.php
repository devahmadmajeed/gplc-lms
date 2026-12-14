@php
    $teachingRows = old('teaching', $teachingRows ?? []);
    if (! is_array($teachingRows) || $teachingRows === []) {
        $teachingRows = [['batch_id' => '', 'subject_id' => '']];
    } else {
        $teachingRows = array_map(static function ($row): array {
            return [
                'batch_id' => (string) ($row['batch_id'] ?? ''),
                'subject_id' => (string) ($row['subject_id'] ?? ''),
            ];
        }, $teachingRows);
    }
    $batches = $batches ?? collect();
    $subjectsByBatch = $subjectsByBatch ?? [];
@endphp

<div
    class="mt-6 rounded-xl border border-border bg-surface-muted/30 p-4"
    x-data="{
        rows: @js($teachingRows),
        subjectsByBatch: @js($subjectsByBatch),
        subjectsFor(batchId) {
            if (batchId === null || batchId === undefined || batchId === '') {
                return [];
            }

            return this.subjectsByBatch[String(batchId)] ?? [];
        },
        fillSubjectSelect(selectEl, batchId, selectedId) {
            if (! selectEl) {
                return;
            }

            const list = this.subjectsFor(batchId);
            const keep = selectedId !== null && selectedId !== undefined && selectedId !== ''
                ? String(selectedId)
                : '';

            selectEl.innerHTML = '';

            const blank = document.createElement('option');
            blank.value = '';
            blank.textContent = batchId
                ? (list.length ? '— Select —' : '— No subjects on this class —')
                : '— Select —';
            selectEl.appendChild(blank);

            list.forEach((subject) => {
                const opt = document.createElement('option');
                opt.value = String(subject.id);
                opt.textContent = subject.name;
                selectEl.appendChild(opt);
            });

            if (keep && list.some((subject) => String(subject.id) === keep)) {
                selectEl.value = keep;
            } else {
                selectEl.value = '';
            }
        },
        addRow() {
            this.rows.push({ batch_id: '', subject_id: '' });
        },
        removeRow(index) {
            if (this.rows.length > 1) {
                this.rows.splice(index, 1);
            }
        },
    }"
>
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Teaching assignments</p>
            <p class="mt-1 text-xs text-ink-muted">Assign class + subject here. Existing batch assignments for this teacher load automatically.</p>
        <button type="button" class="shrink-0 rounded-lg border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-accent hover:bg-surface-muted" @click="addRow()">+ Add class/subject</button>
    </div>

    <div class="space-y-3">
        <template x-for="(row, index) in rows" :key="index">
            <div class="grid gap-3 rounded-xl border border-border bg-surface p-3 sm:grid-cols-[1fr_1fr_auto]">
                <label class="block">
                    <span class="mb-1 block text-[11px] font-semibold uppercase text-ink-muted">Class</span>
                    <select
                        :name="'teaching[' + index + '][batch_id]'"
                        class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm"
                        x-model="row.batch_id"
                    >
                        <option value="">— Select —</option>
                        @foreach ($batches as $batch)
                            <option value="{{ $batch->id }}">{{ $batch->displayLabel() }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="mb-1 block text-[11px] font-semibold uppercase text-ink-muted">Subject</span>
                    <select
                        :name="'teaching[' + index + '][subject_id]'"
                        class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm"
                        x-model="row.subject_id"
                        x-init="
                            fillSubjectSelect($el, row.batch_id, row.subject_id);
                            $watch(() => row.batch_id, (id) => {
                                row.subject_id = '';
                                fillSubjectSelect($el, id, '');
                            });
                        "
                    >
                        <option value="">— Select —</option>
                    </select>
                </label>
                <div class="flex items-end">
                    <button
                        type="button"
                        class="rounded-lg px-3 py-2 text-xs font-semibold text-red-700 hover:bg-red-50"
                        x-show="rows.length > 1"
                        @click="removeRow(index)"
                    >Remove</button>
                </div>
            </div>
        </template>
    </div>
</div>
