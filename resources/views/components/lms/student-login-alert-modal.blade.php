@props([
    'show' => false,
    'assignmentCount' => 0,
    'quizCount' => 0,
])
@if ($show && ($assignmentCount > 0 || $quizCount > 0))
    <div
        x-data="studentLoginAlert()"
        x-show="open"
        x-cloak
        class="fixed inset-0 z-[60] flex items-center justify-center p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="student-login-alert-title"
    >
        <div class="absolute inset-0 bg-slate-900/55" @click="close()"></div>
        <div class="relative w-full max-w-xs overflow-hidden rounded-2xl text-white shadow-2xl" style="background-color: #006fab;">
            <div class="flex items-start justify-between gap-3 px-4 py-4">
                <div class="min-w-0">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-white/80">Action needed</p>
                    <h2 id="student-login-alert-title" class="mt-1 text-base font-bold">Pending work</h2>
                </div>
                <button
                    type="button"
                    class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-white/15 text-white transition hover:bg-white/25"
                    aria-label="Close alert"
                    @click="close()"
                >
                    <x-icons name="x-mark" class="h-4 w-4" />
                </button>
            </div>
            <div class="space-y-2 px-4 pb-4">
                @if ($assignmentCount > 0)
                    <p class="rounded-xl bg-white/10 px-3 py-2.5 text-sm font-semibold">
                        <span class="text-2xl font-bold leading-none">{{ $assignmentCount }}</span>
                        <span class="ml-2 text-white/90">assignment{{ $assignmentCount === 1 ? '' : 's' }} pending</span>
                    </p>
                @endif
                @if ($quizCount > 0)
                    <p class="rounded-xl bg-white/10 px-3 py-2.5 text-sm font-semibold">
                        <span class="text-2xl font-bold leading-none">{{ $quizCount }}</span>
                        <span class="ml-2 text-white/90">{{ $quizCount === 1 ? 'quiz' : 'quizzes' }} pending</span>
                    </p>
                @endif
            </div>
            <div class="flex gap-2 border-t border-white/20 px-4 py-3">
                <a href="{{ route('student.assignments') }}" class="flex-1 rounded-lg bg-white/15 px-3 py-2 text-center text-xs font-semibold text-white transition hover:bg-white/25">Assignments</a>
                <a href="{{ route('student.quizzes') }}" class="flex-1 rounded-lg bg-white px-3 py-2 text-center text-xs font-semibold transition hover:bg-sky-50" style="color: #006fab;">Quizzes</a>
            </div>
        </div>
    </div>
@endif
