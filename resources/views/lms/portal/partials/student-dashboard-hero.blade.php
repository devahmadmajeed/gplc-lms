@php
    $roll = \App\Support\StudentRoll::display($student->currentEnrollment->roll_no ?? '');
@endphp

{{-- Welcome strip (original dashboard header) --}}
<div class="relative mb-6 overflow-hidden rounded-3xl border border-violet-200/80 bg-gradient-to-br from-violet-600 via-indigo-600 to-sky-600 p-6 text-white shadow-[0_24px_60px_-20px_rgb(79_70_229/0.45)] sm:p-8">
    <div class="pointer-events-none absolute -right-10 -top-10 h-40 w-40 rounded-full bg-white/15 blur-3xl" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-12 left-1/4 h-36 w-36 rounded-full bg-fuchsia-400/20 blur-2xl" aria-hidden="true"></div>
    <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-white/80">Welcome back</p>
            <h1 class="mt-1 break-words text-2xl font-bold tracking-tight sm:text-3xl">{{ $student->full_name }}</h1>
            <p class="mt-2 max-w-xl break-words text-sm leading-relaxed text-white/90">
                {{ $batch->displayLabel() }}
                @if ($roll !== '')
                    <span class="text-white/50" aria-hidden="true">&middot;</span>
                    Roll {{ $roll }}
                @endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('student.grades') }}" class="inline-flex items-center gap-2 rounded-xl bg-white/15 px-4 py-2.5 text-sm font-semibold text-white ring-1 ring-white/30 backdrop-blur transition hover:bg-white/25">
                <x-icons name="chart" class="h-4 w-4 shrink-0 text-white" />
                Grades
            </a>
            <a href="{{ route('student.courses') }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-indigo-700 shadow-md transition hover:bg-violet-50">
                <x-icons name="book-open" class="h-4 w-4 shrink-0 text-indigo-700" />
                Courses
            </a>
        </div>
    </div>
</div>
