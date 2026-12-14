@extends('layouts.app')
@section('title', 'Assign feedback — '.config('app.name'))
@section('heading', 'Assign to semester')
@section('content')
    @include('lms.partials.flash-alerts')
    <div class="mb-6">
        <a href="{{ route('course-feedback.assignments.index') }}" class="text-sm font-semibold text-accent hover:text-accent-hover">← Assignments</a>
    </div>

    <x-lms.data-shell title="Assign feedback">
        <form method="post" action="{{ route('course-feedback.assignments.store') }}" class="mx-auto max-w-xl space-y-5">
            @csrf
            <label class="block">
                <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Active semester</span>
                <select name="semester_key" id="cf-semester-key" required class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
                    <option value="">Choose semester…</option>
                    @foreach ($semesterOptions as $opt)
                        @php $key = $opt->year_id.':'.$opt->level_id; @endphp
                        <option
                            value="{{ $key }}"
                            data-year="{{ $opt->year_id }}"
                            data-level="{{ $opt->level_id }}"
                            @selected(old('academic_year_id').':'.old('academic_level_id') === $key)
                        >{{ $opt->label }}</option>
                    @endforeach
                </select>
                <input type="hidden" name="academic_year_id" id="cf-year-id" value="{{ old('academic_year_id') }}">
                <input type="hidden" name="academic_level_id" id="cf-level-id" value="{{ old('academic_level_id') }}">
                @error('academic_year_id')
                    <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
                @enderror
                @error('academic_level_id')
                    <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
                @enderror
            </label>

            <label class="block">
                <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Title <span class="font-normal normal-case">(optional)</span></span>
                <input type="text" name="title" value="{{ old('title') }}" maxlength="255" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm" placeholder="Defaults to year · semester">
            </label>

            <label class="block">
                <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Expires at</span>
                <input
                    type="datetime-local"
                    name="expires_at"
                    value="{{ old('expires_at') }}"
                    required
                    class="w-full rounded-xl border border-border px-3 py-2.5 text-sm"
                >
                <span class="mt-1 block text-xs text-ink-muted">Students see this in Announcements and Notifications until this date.</span>
                @error('expires_at')
                    <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
                @enderror
            </label>

            <button type="submit" class="rounded-xl bg-accent px-4 py-2.5 text-sm font-semibold text-white hover:bg-accent-hover">Assign feedback</button>
        </form>
    </x-lms.data-shell>

    <script>
        (function () {
            const select = document.getElementById('cf-semester-key');
            const year = document.getElementById('cf-year-id');
            const level = document.getElementById('cf-level-id');
            if (!select || !year || !level) return;
            const sync = () => {
                const opt = select.options[select.selectedIndex];
                year.value = opt?.dataset?.year || '';
                level.value = opt?.dataset?.level || '';
            };
            select.addEventListener('change', sync);
            sync();
        })();
    </script>
@endsection
