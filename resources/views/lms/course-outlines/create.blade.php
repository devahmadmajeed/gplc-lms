@extends('layouts.app')
@section('title', 'Create syllabus breakdown — '.config('app.name'))
@section('heading', 'Create syllabus breakdown')
@section('container_class', 'max-w-xl')
@section('content')
    @include('lms.partials.flash-alerts')
    <div class="mb-5"><a href="{{ staff_route('course-outlines.index') }}" class="text-sm font-semibold text-accent">← Back to syllabus breakdown</a></div>
    <div class="rounded-2xl border border-border bg-surface p-5 shadow-card">
        <form method="post" action="{{ staff_route('course-outlines.store') }}" class="grid gap-5" id="outline-create-form">
            @csrf
            <label class="block">
                <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Class section</span>
                <select name="batch_id" id="batch_id" required class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                    <option value="">— Select class —</option>
                    @foreach ($batches as $batch)
                        <option value="{{ $batch->id }}" @selected((string) old('batch_id') === (string) $batch->id)>{{ $batch->displayLabel() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Subject</span>
                <select name="subject_id" id="subject_id" required class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm"></select>
            </label>
            @include('lms.partials.share-with-sections', [
                'siblingHint' => 'If another section already has this syllabus breakdown, you will be linked to it. Otherwise, weekly topics are shared automatically.',
            ])
            <div>
                <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white">Create syllabus</button>
            </div>
        </form>
    </div>

    <script>
        (() => {
            const subjectsByBatch = @json($subjectsByBatch);
            const batch = document.getElementById('batch_id');
            const subject = document.getElementById('subject_id');
            const oldSubject = @json((string) old('subject_id'));
            function refill() {
                const list = subjectsByBatch[batch.value] || [];
                subject.innerHTML = '';
                if (!list.length) {
                    subject.innerHTML = '<option value="">— No subjects assigned —</option>';
                    return;
                }
                subject.innerHTML = '<option value="">— Select subject —</option>' + list.map(s => `<option value="${s.id}">${s.name}</option>`).join('');
                if (oldSubject) subject.value = oldSubject;
            }
            batch.addEventListener('change', refill);
            refill();
        })();
    </script>
@endsection
