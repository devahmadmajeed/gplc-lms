@extends('layouts.app')
@section('title', 'Challan Setting — '.config('app.name'))
@section('heading', 'Challan Setting')
@section('content')
    @include('lms.partials.flash-alerts')

    <form
        method="post"
        action="{{ staff_route('fees.challan-settings.update') }}"
        class="space-y-6"
        x-data="{ mode: @js(old('student_challan_due_mode', $institute->student_challan_due_mode ?? 'student_choice')) }"
    >
        @csrf
        @method('PUT')

        <x-lms.data-shell title="Student portal due date">
            <p class="mb-4 text-sm text-ink-muted">
                Controls how students pick the payment due date when they generate a challan on their portal.
                Admin challan printing is not affected.
            </p>

            <div class="grid gap-4">
                <fieldset class="space-y-3">
                    <legend class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Due date mode</legend>
                    @foreach ($modes as $value => $label)
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-border bg-surface px-4 py-3 shadow-sm transition hover:border-accent/40">
                            <input
                                type="radio"
                                name="student_challan_due_mode"
                                value="{{ $value }}"
                                class="mt-1"
                                x-model="mode"
                                @checked(old('student_challan_due_mode', $institute->student_challan_due_mode ?? 'student_choice') === $value)
                            >
                            <span>
                                <span class="block text-sm font-semibold text-ink">{{ $label }}</span>
                                @if ($value === 'student_choice')
                                    <span class="mt-0.5 block text-xs text-ink-muted">Students can pick any due date (current behaviour).</span>
                                @else
                                    <span class="mt-0.5 block text-xs text-ink-muted">Every student challan uses the fixed date you set below.</span>
                                @endif
                            </span>
                        </label>
                    @endforeach
                    @error('student_challan_due_mode')
                        <p class="text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </fieldset>

                <div x-show="mode === 'fixed'" x-cloak class="max-w-xs">
                    <label class="block">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Fixed due date</span>
                        <input
                            type="date"
                            name="student_challan_fixed_due_on"
                            value="{{ old('student_challan_fixed_due_on', optional($institute->student_challan_fixed_due_on)->format('Y-m-d') ?? '') }}"
                            class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                        >
                        @error('student_challan_fixed_due_on')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </label>
                </div>
            </div>
        </x-lms.data-shell>

        <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white shadow-card transition hover:bg-accent-hover">
            Save challan settings
        </button>
    </form>
@endsection
