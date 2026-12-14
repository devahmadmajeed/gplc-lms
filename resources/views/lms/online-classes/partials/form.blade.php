@props(['onlineClass' => null, 'batches', 'subjects'])

<label class="block">
    <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Class section</span>
    <select name="batch_id" required class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
        @foreach ($batches as $batch)
            <option value="{{ $batch->id }}" @selected((string) old('batch_id', $onlineClass?->batch_id) === (string) $batch->id)>
                {{ $batch->displayLabel() }}
            </option>
        @endforeach
    </select>
</label>

<label class="block">
    <select name="subject_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
        <option value="">All subjects in section</option>
        @foreach ($subjects as $subject)
            <option value="{{ $subject->id }}" @selected((string) old('subject_id', $onlineClass?->subject_id) === (string) $subject->id)>{{ $subject->name }}</option>
        @endforeach
    </select>
</label>

<label class="block">
    <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Title</span>
    <input type="text" name="title" value="{{ old('title', $onlineClass?->title) }}" required maxlength="255" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm">
</label>

<label class="block">
    <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Zoom / meeting link</span>
    <input type="url" name="zoom_url" value="{{ old('zoom_url', $onlineClass?->zoom_url) }}" required maxlength="512" placeholder="https://zoom.us/j/…" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm">
</label>

<label class="block">
    <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Scheduled at</span>
    <input type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at', $onlineClass?->scheduled_at?->format('Y-m-d\TH:i') ?: now()->format('Y-m-d\TH:i')) }}" required class="w-full rounded-xl border border-border px-3 py-2.5 text-sm">
</label>

<label class="block">
    <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Duration (minutes)</span>
    <input type="number" name="duration_minutes" min="5" max="600" value="{{ old('duration_minutes', $onlineClass?->duration_minutes ?? 60) }}" class="w-full max-w-xs rounded-xl border border-border px-3 py-2.5 text-sm">
</label>

<label class="block">
    <textarea name="notes" rows="3" maxlength="5000" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm">{{ old('notes', $onlineClass?->notes) }}</textarea>
</label>

<label class="flex items-center gap-2 text-sm">
    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $onlineClass?->is_active ?? true)) class="rounded border-border">
    Visible to students
</label>
