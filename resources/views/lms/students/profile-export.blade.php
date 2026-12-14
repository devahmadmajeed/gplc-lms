@extends('layouts.app')

@section('title', 'Export profile — '.$student->full_name.' — '.config('app.name'))
@section('heading', 'Export student profile')
@section('content')
    <div class="mb-6">
        <a href="{{ route('students.show', $student) }}" class="text-sm font-semibold text-accent hover:text-accent-hover">← Back to profile</a>
    </div>

    <x-lms.data-shell title="Excel or PDF">
        @if ($errors->any())
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="post" action="{{ route('students.export.download', $student) }}" class="space-y-8" x-data="{ format: '{{ old('format', 'excel') }}' }">
            @csrf

            <fieldset>
                <legend class="mb-3 text-xs font-semibold uppercase tracking-wide text-ink-muted">File format</legend>
                <div class="flex flex-wrap gap-4 text-sm">
                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-border bg-surface px-4 py-2 shadow-sm has-[:checked]:border-accent has-[:checked]:ring-1 has-[:checked]:ring-accent/30">
                        <input type="radio" name="format" value="excel" class="text-accent" x-model="format" @checked(old('format', 'excel') === 'excel')>
                        <span class="font-medium text-ink">Excel (.xlsx)</span>
                    </label>
                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-border bg-surface px-4 py-2 shadow-sm has-[:checked]:border-accent has-[:checked]:ring-1 has-[:checked]:ring-accent/30">
                        <input type="radio" name="format" value="pdf" class="text-accent" x-model="format" @checked(old('format') === 'pdf')>
                        <span class="font-medium text-ink">PDF</span>
                    </label>
                </div>
            </fieldset>

            <div x-show="format === 'excel'" x-cloak class="rounded-xl border border-border bg-surface-muted/30 p-4">
                <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($columnLabels as $key => $label)
                        <label class="flex cursor-pointer items-start gap-2 rounded-lg border border-transparent px-2 py-1.5 text-sm hover:border-border hover:bg-surface">
                            <input
                                type="checkbox"
                                name="columns[]"
                                value="{{ $key }}"
                                class="mt-0.5 rounded border-border text-accent"
                                @checked(in_array($key, old('columns', $defaultKeys), true))
                            >
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <p x-show="format === 'pdf'" x-cloak class="text-sm text-ink-muted">
                The PDF includes all personal, placement, and fee summary columns with the college header and border.
            </p>

            <div class="flex flex-wrap gap-3">
                <button type="submit" class="rounded-xl bg-accent px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-accent-hover">
                    Generate file
                </button>
                <a href="{{ route('students.show', $student) }}" class="rounded-xl border border-border bg-surface px-6 py-2.5 text-sm font-semibold text-ink-muted shadow-sm hover:bg-surface-muted">Cancel</a>
            </div>
        </form>
    </x-lms.data-shell>
@endsection
