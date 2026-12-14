@extends('layouts.app')
@section('title', 'New assignment — '.config('app.name'))
@section('heading', 'New assignment')
@section('container_class', 'max-w-3xl')
@section('content')
    @include('lms.partials.flash-alerts')
    <div class="mb-6"><a href="{{ staff_route('assignments.index') }}" class="text-sm font-semibold text-accent">← List</a></div>
    <x-lms.data-shell title="Details">
        <form method="post" action="{{ staff_route('assignments.store') }}" enctype="multipart/form-data" class="grid max-w-xl gap-4">
            @csrf
            <label class="block"><span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Batch</span>
                <select name="batch_id" id="batch_id" required class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                    @foreach ($batches as $b)
                        <option value="{{ $b->id }}" @selected((string) old('batch_id') === (string) $b->id)>{{ $b->displayLabel() }}</option>
                    @endforeach
                </select></label>
            <label class="block"><span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Subject (optional)</span>
                <select name="subject_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                    <option value="">—</option>
                    @foreach ($subjects as $s)
                        <option value="{{ $s->id }}" @selected((string) old('subject_id') === (string) $s->id)>{{ $s->name }}</option>
                    @endforeach
                </select></label>
            <label class="block"><span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Assign to student (optional)</span>
                <select name="student_id" id="student_id" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm"></select></label>
            <label class="block"><span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Title</span>
                <input name="title" value="{{ old('title') }}" required class="w-full rounded-xl border border-border px-3 py-2.5 text-sm"></label>
            @include('lms.assignments.partials.grading-fields', ['assignment' => new \App\Models\Assignment(['grading_scheme' => 'marks'])])
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block"><span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Due date</span>
                    <input type="date" name="due_on" value="{{ old('due_on', now()->toDateString()) }}" class="lms-select w-full rounded-xl border border-border px-3 py-2.5 text-sm"></label>
                <label class="block"><span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Due time ({{ \App\Support\LmsDueDate::timezoneLabel() }})</span>
                    <input type="time" name="due_time" value="{{ old('due_time', '23:59') }}" class="lms-select w-full rounded-xl border border-border px-3 py-2.5 text-sm"></label>
            </div>
            <label class="block"><span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Assignment file (optional)</span>
                <input type="file" name="pdf" accept="{{ config('lms.document_upload.accept') }}" class="lms-file-input w-full rounded-xl border-2 border-indigo-300 bg-indigo-50 px-3 py-2.5 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
            <label class="block"><span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Instructions</span>
                <textarea name="instructions" rows="4" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm">{{ old('instructions') }}</textarea></label>
            @include('lms.partials.share-with-sections')
            <div class="flex gap-3"><button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white">Save</button>
                <a href="{{ staff_route('assignments.index') }}" class="rounded-xl border border-border px-5 py-2.5 text-sm font-semibold">Cancel</a></div>
        </form>
    </x-lms.data-shell>
    <script>
        (() => {
            const studentsByBatch = @json($studentsByBatch);
            const oldStudent = @json((string) old('student_id'));
            const batch = document.getElementById('batch_id');
            const student = document.getElementById('student_id');
            const refillStudents = () => {
                const list = studentsByBatch[batch.value] || [];
                student.innerHTML = '<option value="">Whole class</option>' + list.map(s => `<option value="${s.id}">${s.name}</option>`).join('');
                if (oldStudent) student.value = oldStudent;
            };
            batch.addEventListener('change', refillStudents);
            refillStudents();
        })();
    </script>
@endsection
