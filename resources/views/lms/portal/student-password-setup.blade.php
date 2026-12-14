@extends('layouts.app')
@section('title', 'Change password — '.config('app.name'))
@section('heading', 'Change password')
@section('container_class', 'flex min-h-[calc(100dvh-8rem)] items-center justify-center')
@section('content')
    <div class="w-full max-w-md">
        @include('lms.partials.flash-alerts')

        <div class="rounded-3xl border border-border bg-surface px-6 py-8 shadow-float sm:px-8">
            <div class="mb-6 text-center">
                <span class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-accent-soft text-accent">
                    <x-icons name="shield" class="h-6 w-6" />
                </span>
                <p class="text-lg font-semibold text-ink">Change your password and continue.</p>
            </div>

            @if (! $hasDateOfBirth)
                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                    Your date of birth is not on file. Ask the office to add it.
                </div>
            @else
                <form method="post" action="{{ route('student.password-setup.update') }}" class="grid gap-4">
                    @csrf
                    @method('PUT')
                    <label class="block">
                        <span class="mb-1.5 block text-sm font-medium text-ink">Your Date of Birth</span>
                        <input
                            type="date"
                            name="date_of_birth"
                            value="{{ old('date_of_birth') }}"
                            required
                            autocomplete="bday"
                            data-lms-date-no-default="1"
                            class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20"
                        >
                    </label>
                    <label class="block" x-data="{ show: false }">
                        <span class="mb-1.5 block text-sm font-medium text-ink">New password</span>
                        <div class="relative">
                            <input :type="show ? 'text' : 'password'" name="password" required autocomplete="new-password" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 pe-10 text-sm outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20">
                            <button type="button" class="absolute inset-y-0 end-0 flex items-center px-3 text-ink-muted transition hover:text-ink" @click="show = !show" :aria-label="show ? 'Hide password' : 'Show password'">
                                <span x-show="!show"><x-icons name="eye" class="h-4 w-4" /></span>
                                <span x-show="show" x-cloak><x-icons name="eye-slash" class="h-4 w-4" /></span>
                            </button>
                        </div>
                    </label>
                    <label class="block" x-data="{ show: false }">
                        <span class="mb-1.5 block text-sm font-medium text-ink">Confirm new password</span>
                        <div class="relative">
                            <input :type="show ? 'text' : 'password'" name="password_confirmation" required autocomplete="new-password" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 pe-10 text-sm outline-none transition focus:border-accent focus:ring-2 focus:ring-accent/20">
                            <button type="button" class="absolute inset-y-0 end-0 flex items-center px-3 text-ink-muted transition hover:text-ink" @click="show = !show" :aria-label="show ? 'Hide password' : 'Show password'">
                                <span x-show="!show"><x-icons name="eye" class="h-4 w-4" /></span>
                                <span x-show="show" x-cloak><x-icons name="eye-slash" class="h-4 w-4" /></span>
                            </button>
                        </div>
                    </label>
                    <button type="submit" class="mt-2 w-full rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-accent-hover">Continue</button>
                </form>
            @endif
        </div>
    </div>
@endsection
