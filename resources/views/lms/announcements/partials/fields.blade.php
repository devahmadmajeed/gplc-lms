@php
    $a = $announcement ?? null;
    $attachmentKind = $a?->attachmentKind();
    $attachmentUrl = $a?->attachmentUrl();
@endphp

<div class="space-y-5">
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2 lg:gap-5">
        <label class="block">
            <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Title</span>
            <input
                type="text"
                name="title"
                value="{{ old('title', $a?->title) }}"
                required
                maxlength="255"
                class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                placeholder="e.g. Mid-term fee deadline"
            >
        </label>

        <label class="block">
            <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Type</span>
            <select
                name="type"
                required
                class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
            >
                @foreach (\App\Models\Announcement::typeOptions() as $value => $label)
                    <option value="{{ $value }}" @selected(old('type', $a?->type ?? \App\Models\Announcement::TYPE_STUDENTS) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
    </div>

    <label class="block">
        <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Message <span class="font-normal normal-case text-ink-muted">(optional)</span></span>
        <textarea
            name="body"
            rows="4"
            maxlength="20000"
            class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
            placeholder="Optional text for the selected audience."
        >{{ old('body', $a?->body) }}</textarea>
    </label>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2 lg:items-start lg:gap-5">
        <label class="block">
            <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Link <span class="font-normal normal-case text-ink-muted">(optional)</span></span>
            <input
                type="url"
                name="link_url"
                value="{{ old('link_url', $a?->link_url) }}"
                maxlength="2048"
                inputmode="url"
                class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                placeholder="https://example.com/notice"
            >
            <span class="mt-1.5 block text-xs text-ink-muted">Students can open this link from the announcement.</span>
        </label>

        <label class="block">
            <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Attachment <span class="font-normal normal-case text-ink-muted">(optional — one image or PDF)</span></span>
            @if ($attachmentUrl)
                <div class="mb-2 rounded-xl border border-border bg-surface-muted/30 px-3 py-2 text-sm">
                    @if ($attachmentKind === 'image')
                        <img src="{{ $attachmentUrl }}" alt="" class="max-h-28 rounded-lg border border-border object-cover">
                    @else
                        <a href="{{ $attachmentUrl }}" target="_blank" rel="noopener" class="font-semibold text-accent hover:text-accent-hover">Current PDF</a>
                    @endif
                    <label class="mt-2 flex items-center gap-2 text-xs text-ink-muted">
                        <input type="checkbox" name="remove_attachment" value="1" class="rounded border-border"> Remove attachment
                    </label>
                </div>
            @endif
            <input type="file" name="attachment" accept="image/jpeg,image/jpg,image/png,application/pdf,.pdf" class="w-full rounded-xl border border-dashed border-border bg-surface px-3 py-2.5 text-sm text-ink-muted file:mr-3 file:rounded-lg file:border-0 file:bg-accent file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
        </label>
    </div>

    <div class="rounded-xl border border-border bg-surface-muted/20 p-4">
        <span class="mb-3 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Audience</span>
        <input type="hidden" name="audience_all" x-bind:value="audienceAll ? '1' : '0'">
        <input type="hidden" name="announcement_academic_year_id" x-bind:value="academicYearId">
        <input type="hidden" name="announcement_semester_key" x-bind:value="semesterKey">
        <template x-for="id in selectedIds" :key="id">
            <input type="hidden" name="batch_ids[]" :value="id">
        </template>

        <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-border bg-surface px-3 py-2.5">
            <input
                type="checkbox"
                class="mt-0.5 h-4 w-4 shrink-0 rounded border-border text-accent focus:ring-accent/30"
                x-model="audienceAll"
                @change="onAudienceAllChange()"
            >
            <span class="text-sm leading-snug text-ink">
                <span class="font-medium">Entire institute</span>
                <span class="mt-0.5 block text-xs font-normal text-ink-muted">All students see this announcement.</span>
            </span>
        </label>

        <div class="mt-4 space-y-4" x-show="!audienceAll">
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Academic year</span>
                    <select
                        x-model="academicYearId"
                        @change="onYearChange()"
                        class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                    >
                        <option value="">Choose year…</option>
                        <template x-for="opt in yearOptions" :key="opt.id">
                            <option :value="opt.id" x-text="opt.label"></option>
                        </template>
                    </select>
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Semester</span>
                    <select
                        x-model="semesterKey"
                        @change="onSemesterChange()"
                        class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                        :disabled="!academicYearId"
                    >
                        <option value="">Choose semester…</option>
                        <template x-for="opt in semesterOptions" :key="opt.key">
                            <option :value="opt.key" x-text="opt.label"></option>
                        </template>
                    </select>
                </label>
            </div>
            <div>
                <span class="mb-2 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Sections</span>
                <ul class="max-h-36 space-y-2 overflow-y-auto rounded-lg border border-border/80 bg-surface px-3 py-2">
                    <template x-for="b in sectionBatches" :key="'batch-' + b.id">
                        <li>
                            <div class="flex items-center gap-2 py-0.5 text-sm text-ink">
                                <input
                                    type="checkbox"
                                    class="h-4 w-4 shrink-0 rounded border-border text-accent focus:ring-accent/30"
                                    :id="'announcement-section-' + b.id"
                                    :checked="isSelected(b.id)"
                                    @change="toggleBatch(b.id)"
                                >
                                <label
                                    class="cursor-pointer leading-snug"
                                    :for="'announcement-section-' + b.id"
                                    x-text="b.label || b.section_name"
                                ></label>
                            </div>
                        </li>
                    </template>
                </ul>
                <p class="mt-2 text-xs text-ink-muted" x-show="academicYearId && semesterKey && sectionBatches.length === 0">No sections found for this year and semester.</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:gap-5">
        <label class="block">
            <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Publish at <span class="font-normal normal-case text-ink-muted">(optional)</span></span>
            <input
                type="datetime-local"
                name="published_at"
                value="{{ old('published_at', $a?->published_at?->format('Y-m-d\TH:i')) }}"
                data-lms-date-no-default="1"
                class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
            >
        </label>
        <label class="block">
            <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Expires <span class="font-normal normal-case text-ink-muted">(optional)</span></span>
            <input
                type="datetime-local"
                name="expires_at"
                value="{{ old('expires_at', $a?->expires_at?->format('Y-m-d\TH:i')) }}"
                data-lms-date-no-default="1"
                class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
            >
        </label>
    </div>
</div>
