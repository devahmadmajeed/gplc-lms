<div class="relative flex min-h-[42vh] w-full flex-col lg:min-h-[100dvh]">
    <div
        class="absolute inset-0 overflow-hidden bg-gradient-to-br from-sky-100/95 via-slate-50 to-indigo-100/80"
        aria-hidden="true"
    ></div>
    <div
        class="landing-hero-grid absolute inset-0 opacity-[0.42]"
        style="background-image: linear-gradient(rgb(99 102 241 / 0.07) 1px, transparent 1px), linear-gradient(90deg, rgb(14 165 233 / 0.065) 1px, transparent 1px); background-size: 40px 40px, 40px 40px;"
    ></div>
    <div class="landing-hero-blob-a absolute -left-[14%] -top-[22%] h-[min(88vw,500px)] w-[min(88vw,500px)] rounded-full bg-sky-300/40 blur-3xl"></div>
    <div class="landing-hero-blob-b absolute -bottom-[26%] -right-[10%] h-[min(92vw,540px)] w-[min(92vw,540px)] rounded-full bg-indigo-300/32 blur-3xl"></div>
    <div class="landing-hero-blob-c absolute left-[32%] top-[38%] h-[min(58vw,360px)] w-[min(58vw,360px)] rounded-full bg-violet-200/38 blur-3xl"></div>
    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_95%_72%_at_50%_-8%,rgb(255_255_255/0.72),transparent_58%)]"></div>
    <div class="pointer-events-none absolute inset-0 bg-slate-400/8"></div>
    <div class="landing-hero-shine pointer-events-none absolute inset-0 overflow-hidden opacity-85">
        <div
            class="absolute -left-1/2 top-[14%] h-[78%] w-[42%] bg-gradient-to-r from-transparent via-white/48 to-transparent blur-xl"
        ></div>
    </div>

    <div class="relative z-[1] flex min-h-[42vh] flex-1 flex-col items-center justify-center px-6 py-10 text-center sm:px-10 lg:min-h-0 lg:px-14">
        <div class="pointer-events-none absolute left-1/2 top-[18%] h-56 w-56 -translate-x-1/2 rounded-full bg-gradient-to-br from-accent/12 to-indigo-400/18 blur-3xl"></div>

        <div class="relative mx-auto flex h-[min(56vw,260px)] w-[min(56vw,260px)] items-center justify-center sm:h-[300px] sm:w-[300px]">
            <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
                <div class="auth-admin-ring absolute h-[82%] w-[82%] rounded-full border-2 border-sky-200/55"></div>
                <div class="auth-admin-ring auth-admin-ring-delay-a absolute h-[82%] w-[82%] rounded-full border-2 border-indigo-200/45"></div>
                <div class="auth-admin-ring auth-admin-ring-delay-b absolute h-[82%] w-[82%] rounded-full border border-violet-200/40"></div>
            </div>

            <svg
                class="auth-admin-orbit pointer-events-none absolute inset-[4%] text-indigo-400/32"
                viewBox="0 0 100 100"
                fill="none"
                aria-hidden="true"
            >
                <circle cx="50" cy="50" r="47" stroke="currentColor" stroke-width="0.4" stroke-dasharray="4 6" />
            </svg>
            <svg
                class="auth-admin-orbit-reverse pointer-events-none absolute inset-[12%] text-sky-500/35"
                viewBox="0 0 100 100"
                fill="none"
                aria-hidden="true"
            >
                <circle cx="50" cy="50" r="47" stroke="currentColor" stroke-width="0.5" stroke-dasharray="2 5" />
            </svg>

            <div
                class="auth-portal-float-slow relative z-10 rounded-3xl border border-white/85 bg-white/72 px-7 py-6 shadow-[0_22px_55px_-22px_rgb(99_102_241/0.22)] backdrop-blur-xl ring-1 ring-indigo-100/70 sm:px-9 sm:py-7"
            >
                <span
                    class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-accent to-indigo-600 text-white shadow-lg shadow-indigo-600/25 sm:h-[4.5rem] sm:w-[4.5rem]"
                >
                    <x-icons name="shield" class="h-9 w-9 sm:h-10 sm:w-10" />
                </span>
                <p class="mt-3 text-[10px] font-bold uppercase tracking-[0.2em] text-indigo-700 sm:text-[11px]">Administrator</p>
            </div>
        </div>

        <div class="relative mt-10 flex flex-wrap items-stretch justify-center gap-3 sm:mt-12 sm:gap-4">
            <div
                class="auth-portal-float rounded-2xl border border-white/75 bg-white/62 px-4 py-3 shadow-lg shadow-sky-500/8 backdrop-blur-md sm:px-5 sm:py-4"
            >
                <x-icons name="document-text" class="mx-auto h-9 w-9 text-sky-600 sm:h-10 sm:w-10" />
                <p class="mt-2 text-[10px] font-bold uppercase tracking-widest text-slate-700 sm:text-[11px]">Records</p>
            </div>
            <div
                class="auth-portal-float-delayed rounded-2xl border border-white/75 bg-white/62 px-4 py-3 shadow-lg shadow-violet-500/8 backdrop-blur-md sm:px-5 sm:py-4"
            >
                <x-icons name="cog" class="mx-auto h-9 w-9 text-violet-600 sm:h-10 sm:w-10" />
                <p class="mt-2 text-[10px] font-bold uppercase tracking-widest text-slate-700 sm:text-[11px]">Settings</p>
            </div>
            <div
                class="auth-portal-float-slow rounded-2xl border border-white/75 bg-white/62 px-4 py-3 shadow-lg shadow-indigo-500/8 backdrop-blur-md sm:px-5 sm:py-4"
            >
                <x-icons name="table-cells" class="mx-auto h-9 w-9 text-indigo-600 sm:h-10 sm:w-10" />
                <p class="mt-2 text-[10px] font-bold uppercase tracking-widest text-slate-700 sm:text-[11px]">Operations</p>
            </div>
        </div>

        <p class="auth-portal-shimmer mt-9 max-w-lg text-balance bg-gradient-to-r from-slate-900 via-indigo-800 to-sky-700 bg-clip-text text-xl font-semibold tracking-tight text-transparent sm:mt-11 sm:text-2xl">
            Balanced control for your campus.
        </p>
        <p class="mt-3 max-w-md text-balance text-sm leading-relaxed text-slate-600 sm:text-base">
            Admissions, finance, academics, and portals — sign in with your staff email to manage everything in one place.
        </p>

        <div class="mt-8 flex flex-wrap items-center justify-center gap-2 text-[11px] font-semibold uppercase tracking-widest text-slate-500 sm:mt-10 sm:gap-3 sm:text-xs">
            <span class="rounded-full border border-sky-200/90 bg-sky-100/70 px-3 py-1 text-sky-900">Secure</span>
            <span class="rounded-full border border-indigo-200/90 bg-indigo-50/90 px-3 py-1 text-indigo-900">Role-based</span>
            <span class="rounded-full border border-violet-200/90 bg-violet-50/90 px-3 py-1 text-violet-900">Audited</span>
        </div>
    </div>
</div>
