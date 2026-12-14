@php
    $isTeacher = ($portal ?? '') === 'teacher';
    $blobA = $isTeacher ? 'bg-cyan-400/20' : 'bg-violet-500/25';
    $blobB = $isTeacher ? 'bg-blue-600/20' : 'bg-fuchsia-500/20';
    $blobC = $isTeacher ? 'bg-emerald-500/15' : 'bg-sky-400/20';
    $chartGradId = 'auth-portal-chart-grad-' . ($isTeacher ? 'teacher' : 'student');
    $chartStop0 = $isTeacher ? '#22d3ee' : '#a78bfa';
@endphp
<div class="relative flex min-h-[42vh] w-full flex-col lg:min-h-[100dvh]">
    <div class="absolute inset-0 overflow-hidden bg-slate-950" aria-hidden="true">
    <div
        class="auth-portal-grid pointer-events-none absolute inset-0 opacity-[0.14]"
        style="background-image: linear-gradient(to right, rgb(148 163 184 / 0.4) 1px, transparent 1px), linear-gradient(to bottom, rgb(148 163 184 / 0.4) 1px, transparent 1px); background-size: 48px 48px;"
    ></div>
    <div class="auth-portal-blob-a pointer-events-none absolute -left-[18%] -top-[22%] h-[min(85vw,520px)] w-[min(85vw,520px)] rounded-full {{ $blobA }} blur-3xl"></div>
    <div class="auth-portal-blob-b pointer-events-none absolute -bottom-[25%] -right-[12%] h-[min(75vw,440px)] w-[min(75vw,440px)] rounded-full {{ $blobB }} blur-3xl"></div>
    <div class="auth-portal-blob-c pointer-events-none absolute left-[35%] top-[40%] h-[min(55vw,320px)] w-[min(55vw,320px)] rounded-full {{ $blobC }} blur-3xl"></div>
    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/40 to-transparent"></div>
    </div>

    <div class="relative z-[1] flex min-h-[42vh] flex-1 flex-col items-center justify-center px-6 py-10 text-center sm:px-10 lg:min-h-0 lg:px-14">
    <div class="relative mx-auto w-full max-w-2xl">
        <div class="auth-portal-float flex flex-wrap items-stretch justify-center gap-3 sm:gap-4">
            @if ($isTeacher)
                <div class="rounded-2xl border border-white/10 bg-white/[0.06] px-4 py-3 shadow-2xl backdrop-blur-xl sm:px-5 sm:py-4">
                    <x-icons name="calendar" class="mx-auto h-9 w-9 text-cyan-300 sm:h-10 sm:w-10" />
                    <p class="mt-2 text-[10px] font-bold uppercase tracking-widest text-slate-200/90 sm:text-[11px]">Timetable</p>
                </div>
                <div class="auth-portal-float-delayed rounded-2xl border border-white/10 bg-white/[0.06] px-4 py-3 shadow-2xl backdrop-blur-xl sm:px-5 sm:py-4">
                    <x-icons name="clipboard" class="mx-auto h-9 w-9 text-sky-300 sm:h-10 sm:w-10" />
                    <p class="mt-2 text-[10px] font-bold uppercase tracking-widest text-slate-200/90 sm:text-[11px]">Assignments</p>
                </div>
                <div class="auth-portal-float-slow rounded-2xl border border-white/10 bg-white/[0.06] px-4 py-3 shadow-2xl backdrop-blur-xl sm:px-5 sm:py-4">
                    <x-icons name="users" class="mx-auto h-9 w-9 text-emerald-300 sm:h-10 sm:w-10" />
                    <p class="mt-2 text-[10px] font-bold uppercase tracking-widest text-slate-200/90 sm:text-[11px]">Classes</p>
                </div>
            @else
                <div class="rounded-2xl border border-white/10 bg-white/[0.06] px-4 py-3 shadow-2xl backdrop-blur-xl sm:px-5 sm:py-4">
                    <x-icons name="book-open" class="mx-auto h-9 w-9 text-violet-300 sm:h-10 sm:w-10" />
                    <p class="mt-2 text-[10px] font-bold uppercase tracking-widest text-slate-200/90 sm:text-[11px]">Courses</p>
                </div>
                <div class="auth-portal-float-delayed rounded-2xl border border-white/10 bg-white/[0.06] px-4 py-3 shadow-2xl backdrop-blur-xl sm:px-5 sm:py-4">
                    <x-icons name="banknotes" class="mx-auto h-9 w-9 text-fuchsia-300 sm:h-10 sm:w-10" />
                    <p class="mt-2 text-[10px] font-bold uppercase tracking-widest text-slate-200/90 sm:text-[11px]">Fees</p>
                </div>
                <div class="auth-portal-float-slow rounded-2xl border border-white/10 bg-white/[0.06] px-4 py-3 shadow-2xl backdrop-blur-xl sm:px-5 sm:py-4">
                    <x-icons name="chart" class="mx-auto h-9 w-9 text-sky-300 sm:h-10 sm:w-10" />
                    <p class="mt-2 text-[10px] font-bold uppercase tracking-widest text-slate-200/90 sm:text-[11px]">Results</p>
                </div>
            @endif
        </div>

        <div class="auth-portal-float-slow relative mx-auto mt-8 max-w-xs sm:mt-10">
            <svg class="h-24 w-full text-emerald-400/85 sm:h-28" viewBox="0 0 240 90" fill="none" aria-hidden="true">
                <defs>
                    <linearGradient id="{{ $chartGradId }}" x1="0" y1="0" x2="240" y2="0" gradientUnits="userSpaceOnUse">
                        <stop stop-color="{{ $chartStop0 }}" offset="0%" />
                        <stop stop-color="#34d399" offset="100%" />
                    </linearGradient>
                </defs>
                <path
                    class="auth-portal-line"
                    d="M12 68 C45 68 55 42 88 48 C120 54 130 22 165 32 C195 40 210 18 228 28"
                    fill="none"
                    stroke="url(#{{ $chartGradId }})"
                    stroke-width="2.5"
                    stroke-linecap="round"
                    stroke-dasharray="300"
                />
                <circle cx="12" cy="68" r="3" fill="rgb(148 163 184 / 0.9)" />
                <circle cx="228" cy="28" r="3" fill="rgb(52 211 153 / 0.95)" />
            </svg>
            <div class="pointer-events-none absolute -right-2 top-0 hidden h-14 w-24 rounded-lg border border-white/10 bg-white/[0.04] backdrop-blur sm:block"></div>
            <div class="pointer-events-none absolute -left-4 bottom-1 h-10 w-20 rounded-lg border border-white/10 bg-white/[0.04] backdrop-blur"></div>
        </div>
    </div>

    <p class="auth-portal-shimmer mt-8 max-w-lg text-balance text-xl font-semibold tracking-tight text-white sm:mt-10 sm:text-2xl">
        {{ $isTeacher ? 'Your classroom, digitised.' : 'Your campus, in one place.' }}
    </p>
    <p class="mt-3 max-w-md text-balance text-sm leading-relaxed text-slate-300/95 sm:text-base">
        @if ($isTeacher)
            Attendance, coursework, and schedules — same calm UI as the admin console, tuned for teaching staff.
        @else
            Enrolment, challans, attendance, and GPA — stay on top of every semester without digging through spreadsheets.
        @endif
    </p>

    <div class="mt-8 flex flex-wrap items-center justify-center gap-2 text-[11px] font-semibold uppercase tracking-widest text-slate-500 sm:mt-10 sm:gap-3 sm:text-xs">
        @if ($isTeacher)
            <span class="rounded-full border border-white/10 bg-white/[0.04] px-3 py-1 text-slate-300/90">Live roster</span>
            <span class="rounded-full border border-white/10 bg-white/[0.04] px-3 py-1 text-slate-300/90">Gradebook-ready</span>
            <span class="rounded-full border border-white/10 bg-white/[0.04] px-3 py-1 text-slate-300/90">Secure sign-in</span>
        @else
            <span class="rounded-full border border-white/10 bg-white/[0.04] px-3 py-1 text-slate-300/90">Roll-based login</span>
            <span class="rounded-full border border-white/10 bg-white/[0.04] px-3 py-1 text-slate-300/90">Fee visibility</span>
            <span class="rounded-full border border-white/10 bg-white/[0.04] px-3 py-1 text-slate-300/90">Portal sync</span>
        @endif
    </div>
</div>
</div>
