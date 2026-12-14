@php
    /** @var \App\Models\User $teacher */
    $photoUrl = $teacher->picturePublicUrl();
    $assignmentCount = (int) ($teachingAssignmentCount ?? 0);
@endphp

<div class="relative mb-6 overflow-hidden rounded-3xl border border-violet-200/80 bg-gradient-to-br from-violet-600 via-indigo-600 to-sky-600 p-6 text-white shadow-[0_24px_60px_-20px_rgb(79_70_229/0.45)] sm:p-8">
    <div class="pointer-events-none absolute -right-10 -top-10 h-40 w-40 rounded-full bg-white/15 blur-3xl" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-12 left-1/4 h-36 w-36 rounded-full bg-fuchsia-400/20 blur-2xl" aria-hidden="true"></div>
    <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex min-w-0 items-center gap-4">
            @if ($photoUrl)
                <img
                    src="{{ $photoUrl }}"
                    alt=""
                    class="h-16 w-16 shrink-0 rounded-2xl border-2 border-white/40 object-cover shadow-md sm:h-20 sm:w-20"
                    width="80"
                    height="80"
                >
            @else
                <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl border-2 border-white/40 bg-white/15 text-xl font-bold text-white shadow-md sm:h-20 sm:w-20" aria-hidden="true">
                    {{ mb_substr(trim($teacher->name), 0, 1) }}
                </div>
            @endif
            <div class="min-w-0">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-white/80">Welcome back</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight sm:text-3xl">{{ $teacher->name }}</h1>
                <p class="mt-2 max-w-xl text-sm leading-relaxed text-white/90">
                    {{ $teacher->email }}
                    @if ($assignmentCount > 0)
                        <span class="text-white/50" aria-hidden="true">&middot;</span>
                        {{ $assignmentCount }} {{ Str::plural('class subject', $assignmentCount) }}
                    @endif
                </p>
            </div>
        </div>
        <div class="flex flex-wrap gap-2 sm:shrink-0">
            <a href="{{ route('teacher.profile') }}" class="inline-flex items-center gap-2 rounded-xl bg-white/15 px-4 py-2.5 text-sm font-semibold text-white ring-1 ring-white/30 backdrop-blur transition hover:bg-white/25">
                <x-icons name="users" class="h-4 w-4 shrink-0 text-white" />
                My profile
            </a>
            <a href="{{ route('teacher.attendance.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-indigo-700 shadow-md transition hover:bg-violet-50">
                <x-icons name="check-circle" class="h-4 w-4 shrink-0 text-indigo-700" />
                Attendance
            </a>
        </div>
    </div>
</div>
