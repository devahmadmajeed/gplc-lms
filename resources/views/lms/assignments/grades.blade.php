@extends('layouts.app')
@section('title', 'Grade assignment — '.config('app.name'))
@section('heading', 'Submissions')
@section('content')
    @include('lms.partials.flash-alerts')
    <div class="mb-6 flex flex-wrap gap-4">
        <a href="{{ staff_route('assignments.index') }}" class="text-sm font-semibold text-accent">← Assignments</a>
        <a href="{{ staff_route('assignments.edit', $assignment) }}" class="text-sm font-semibold text-ink-muted">Edit assignment</a>
    </div>
    <x-lms.data-shell title="Student submissions">
        @if ($assignment->submissions->isEmpty())
            <p class="text-sm text-ink-muted">No submissions yet.</p>
        @else
            <div class="space-y-6">
                @foreach ($assignment->submissions->sortBy([
                    fn ($submission) => \App\Support\StudentRoll::sortKey($submission->student?->rollNoForBatch((int) $assignment->batch_id)),
                    fn ($submission) => $submission->student?->full_name ?? '',
                ]) as $submission)
                    <div class="rounded-xl border border-border p-4">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-sm font-semibold text-ink">{{ $submission->student->full_name ?? 'Student #'.$submission->student_id }}</p>
                            </div>
                            <a href="{{ \App\Support\StoredPublicPath::url($submission->file_path) }}" target="_blank" class="text-xs font-semibold text-accent">Download PDF</a>
                        </div>
                        <form method="post" action="{{ staff_route('assignment-submissions.update', $submission) }}" class="grid gap-3 md:grid-cols-[1fr_1fr_auto]">
                            @csrf @method('PUT')
                            <label class="block text-xs"><span class="mb-1 block font-semibold uppercase text-ink-muted">Marks</span>
                                <input type="number" step="0.01" min="0" inputmode="decimal" data-lms-decimal-mark="1" name="marks" value="{{ old('marks', $submission->marks) }}" placeholder="e.g. 1.5 or 100.5" class="lms-mark-input w-full rounded-lg border border-border px-2 py-2 text-sm"></label>
                            <label class="block text-xs md:col-span-2"><span class="mb-1 block font-semibold uppercase text-ink-muted">Note</span>
                                <input type="text" name="teacher_note" value="{{ old('teacher_note', $submission->teacher_note) }}" class="w-full rounded-lg border border-border px-2 py-2 text-sm"></label>
                            <div class="md:col-span-3 md:flex md:justify-end"><button type="submit" class="rounded-lg bg-accent px-4 py-2 text-sm font-semibold text-white">Save</button></div>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    </x-lms.data-shell>
@endsection
