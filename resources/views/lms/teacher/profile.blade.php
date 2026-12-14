@extends('layouts.app')
@section('title', 'My profile — '.config('app.name'))
@section('heading', 'My profile')
@section('container_class', 'max-w-6xl')
@section('content')
    @include('lms.partials.flash-alerts')

    @include('lms.partials.announcements-marquee', ['portalAnnouncements' => $portalAnnouncements])

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('teacher.dashboard') }}" class="text-sm font-semibold text-accent hover:text-accent-hover">← Dashboard</a>
        <a href="{{ route('teacher.change-password') }}" class="rounded-xl border border-border bg-surface px-3 py-2 text-xs font-semibold text-ink shadow-sm transition hover:bg-surface-muted">
            Change password
        </a>
    </div>

    @php
        $photoUrl = $user->picturePublicUrl();
        $assignmentCount = $assignments->count();
    @endphp

    <div class="relative mb-8 overflow-hidden rounded-3xl border border-border bg-surface shadow-card">
        <div class="h-32 bg-gradient-to-br from-violet-600/20 via-indigo-500/15 to-sky-400/20 sm:h-36"></div>
        <div class="relative px-5 pb-6 pt-0 sm:px-8 sm:pb-8">
            <div class="-mt-14 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                <div class="flex min-w-0 items-end gap-4">
                    @if ($photoUrl)
                        <img
                            src="{{ $photoUrl }}"
                            alt=""
                            class="h-28 w-28 shrink-0 rounded-3xl border-4 border-surface bg-surface object-cover shadow-float ring-2 ring-border/70 sm:h-32 sm:w-32"
                            width="128"
                            height="128"
                        >
                    @else
                        <div class="flex h-28 w-28 shrink-0 items-center justify-center rounded-3xl border-4 border-surface bg-gradient-to-br from-surface-muted to-surface-muted/50 text-2xl font-bold text-accent shadow-float ring-2 ring-border/70 sm:h-32 sm:w-32" aria-hidden="true">
                            {{ mb_substr(trim($user->name), 0, 1) }}
                        </div>
                    @endif
                    <div class="min-w-0 space-y-1 pb-1">
                        <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Teacher profile</p>
                        <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">{{ $user->name }}</h1>
                        <p class="text-sm text-ink-muted">
                            {{ $user->email ?: 'No email on file' }}
                            @if ($assignmentCount > 0)
                                <span class="text-ink-muted/50" aria-hidden="true">&middot;</span>
                                {{ $assignmentCount }} {{ Str::plural('assignment', $assignmentCount) }}
                            @endif
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <x-lms.data-shell title="Edit profile" :contentOverflow="true">
        <p class="mb-6 max-w-3xl text-sm leading-relaxed text-ink-muted">
            Update your contact details, photo, and academic background. Your sign-in name is fixed by the office.
        </p>

        <form method="post" action="{{ route('teacher.profile.update') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="rounded-xl border border-border bg-surface-muted/30 p-4 sm:p-5">
                <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-ink-muted">Profile photo</p>
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                    @if ($photoUrl)
                        <img src="{{ $photoUrl }}" alt="" class="h-20 w-20 shrink-0 rounded-2xl border border-border object-cover shadow-sm">
                    @else
                        <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl border border-dashed border-border bg-surface text-lg font-bold text-accent">
                            {{ mb_substr(trim($user->name), 0, 1) }}
                        </div>
                    @endif
                    <div class="min-w-0 flex-1 space-y-3">
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-medium text-ink-muted">{{ $photoUrl ? 'Replace photo' : 'Upload photo' }}</span>
                            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/jpg" class="w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-accent-soft file:px-3 file:py-2 file:text-sm file:font-semibold file:text-accent">
                        </label>
                        @if ($photoUrl)
                            <label class="inline-flex items-center gap-2 text-sm text-ink">
                                <input type="checkbox" name="remove_photo" value="1" class="rounded border-border text-accent">
                                Remove current photo
                            </label>
                        @endif
                    </div>
                </div>
            </div>

            @include('lms.teachers.partials.form-fields', ['user' => $user, 'lockName' => true])

            <div class="flex flex-wrap gap-3 border-t border-border pt-5">
                <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-accent-hover">
                    Save profile
                </button>
                <a href="{{ route('teacher.dashboard') }}" class="rounded-xl border border-border px-5 py-2.5 text-sm font-semibold text-ink transition hover:bg-surface-muted">
                    Cancel
                </a>
            </div>
        </form>
    </x-lms.data-shell>

    <section class="mt-8">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 class="text-lg font-semibold text-ink">Teaching assignments</h2>
            @if ($assignmentCount > 0)
                <span class="rounded-full bg-surface-muted px-2.5 py-1 text-xs font-semibold text-ink-muted">{{ $assignmentCount }} total</span>
            @endif
        </div>

        @if ($assignments->isEmpty())
            <div class="rounded-2xl border border-dashed border-border bg-surface-muted/30 px-4 py-10 text-center text-sm text-ink-muted">
                No class assignments on file yet.
            </div>
        @else
            <div class="lms-teacher-table-card overflow-hidden rounded-2xl border border-border bg-surface shadow-card">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[640px] text-sm">
                        <thead class="border-b border-border bg-surface-muted/80 text-xs font-semibold uppercase tracking-wider text-ink-muted">
                            <tr>
                                <th class="px-4 py-3 text-left">Class section</th>
                                <th class="px-4 py-3 text-left">Subject</th>
                                <th class="px-4 py-3 text-left">Label</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/80">
                            @foreach ($assignments as $row)
                                <tr class="transition hover:bg-surface-muted/40">
                                    <td class="px-4 py-3 font-medium text-ink">{{ $row->class_label ?? '—' }}</td>
                                    <td class="px-4 py-3 font-medium text-ink">{{ $row->subject_name }}</td>
                                    <td class="px-4 py-3 text-ink-muted">{{ $row->teacher_name ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </section>
@endsection
