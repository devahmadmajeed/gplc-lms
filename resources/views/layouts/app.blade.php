@php
    use App\Models\User;
    use App\Support\PortalContext;
    use App\Support\StudentRollPassword;
    use Illuminate\Support\Facades\Auth;

    $activeGuard = PortalContext::activeGuard();
    $portalUser = PortalContext::activeUser();
    $isStudent = $activeGuard === 'student';
    $studentMustSetPassword = $isStudent
        && $portalUser instanceof User
        && StudentRollPassword::mustChange($portalUser);
    $isTeacher = $activeGuard === 'teacher';
    $isStaff = in_array($activeGuard, ['admin', 'librarian'], true) && $portalUser?->isStaff();
    $logoutRoute = match ($activeGuard) {
        'student' => route('logout.student'),
        'teacher' => route('logout.teacher'),
        'librarian' => route('logout.librarian'),
        default => route('logout'),
    };
    $profileRoute = $activeGuard === 'librarian'
        ? route('librarian.profile.edit')
        : route('profile.edit');
    $navBlocks = config('lms.admin_nav', []);
    if ($navBlocks === [] && config()->has('lms.admin_nav')) {
        $navBlocks = config('lms.admin_nav');
    }
    if ($isStaff) {
        $navBlocks = \App\Support\StaffPermissions::filterNavBlocks($navBlocks, $portalUser);
    }

    $navItemIsActive = function (array $item): bool {
        if (isset($item['portal'])) {
            return request()->routeIs('login') && request()->query('portal') === $item['portal'];
        }
        if (isset($item['pattern'])) {
            $p = $item['pattern'];

            return is_array($p) ? request()->routeIs(...$p) : request()->routeIs($p);
        }

        return request()->routeIs($item['route']);
    };

    $navItemHref = function (array $item): string {
        return route($item['route'], $item['route_params'] ?? []);
    };

    $navItemOpensNewTab = fn (array $item): bool => isset($item['portal']);

    $accordionIsOpen = function (array $block): bool {
        if (($block['id'] ?? '') === 'portals') {
            return request()->routeIs('login')
                && in_array(request()->query('portal'), ['teacher', 'student'], true);
        }

        return collect($block['open_patterns'] ?? [])->contains(fn (string $pattern): bool => request()->routeIs($pattern));
    };

    $navGroupIsOpen = function (array $group) use (&$navGroupIsOpen, $navItemIsActive): bool {
        if (collect($group['open_patterns'] ?? [])->contains(fn (string $pattern): bool => request()->routeIs($pattern))) {
            return true;
        }

        foreach ($group['items'] ?? [] as $item) {
            if (($item['type'] ?? '') === 'group') {
                if ($navGroupIsOpen($item)) {
                    return true;
                }
            } elseif ($navItemIsActive($item)) {
                return true;
            }
        }

        return false;
    };
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if ($portalUser)
        <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
        <meta http-equiv="Pragma" content="no-cache">
        <meta http-equiv="Expires" content="0">
    @endif
    <title>{{ \App\Support\PageTitle::format(trim($__env->yieldContent('title'))) }}</title>
    @include('partials.favicon')
    @include('partials.poppins-font')
    <script>window.lmsRollPrefix = @json($lmsRollPrefix ?? \App\Support\StudentRoll::prefix());</script>
    <script>window.lmsDateInputPlaceholder = @json(config('lms.date_input_placeholder', 'dd/mm/yyyy'));</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body @class([
        'min-h-full bg-page text-ink',
        'lms-teacher-portal' => $isTeacher,
        'lms-student-portal' => $isStudent,
        'lms-branded-table-headers' => $portalUser !== null && ! $isStudent,
    ])>
    <div class="flex min-h-screen">
        <input type="checkbox" id="lms-drawer" class="sr-only" aria-label="Toggle navigation">

        @unless ($studentMustSetPassword)
        <button type="button" class="lms-drawer-backdrop fixed inset-0 z-30 bg-slate-900/20 transition duration-200 ease-out lg:hidden" aria-hidden="true" tabindex="-1"></button>

        <aside class="lms-sidebar fixed inset-y-0 left-0 z-40 flex w-[18rem] flex-col border-r border-border bg-surface shadow-float transition duration-200 ease-out lg:static lg:z-auto lg:translate-x-0 lg:shrink-0" aria-hidden="true">
            <div class="lms-sidebar-brand relative shrink-0 border-b border-border px-4 py-4 sm:px-5">
                <button type="button" class="lms-drawer-close absolute end-3 top-3 inline-flex h-9 w-9 items-center justify-center rounded-lg border border-border bg-surface text-lg font-bold text-ink-muted shadow-sm transition hover:bg-surface-muted hover:text-ink lg:hidden" aria-label="Close menu">
                    <span aria-hidden="true">&times;</span>
                </button>
                <div class="flex flex-col items-start gap-2 pe-10">
                    @if ($lmsBrandLogoUrl ?? null)
                        <img
                            src="{{ $lmsBrandLogoUrl }}"
                            alt="{{ config('app.name') }}"
                            class="h-12 w-auto max-w-full object-contain object-left"
                            width="192"
                            height="48"
                            decoding="async"
                            fetchpriority="high"
                        >
                    @else
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-accent text-sm font-bold text-white shadow-sm">
                            {{ mb_substr(config('app.name'), 0, 1) }}
                        </span>
                    @endif
                    <div class="min-w-0">
                        <p class="text-base font-semibold leading-tight text-ink">{{ config('app.name') }}</p>
                    </div>
                </div>
            </div>

            <nav id="lms-sidebar-nav" class="flex-1 overflow-y-auto overflow-x-hidden px-2.5 py-3">
                @if ($isStudent && $studentMustSetPassword)
                @elseif ($isStudent)
                    <ul class="space-y-0.5">
                        <li>
                            <a href="{{ route('student.dashboard') }}" @class(['group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out', 'nav-pill-active' => request()->routeIs('student.dashboard'), 'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! request()->routeIs('student.dashboard')])>
                                <x-icons name="home" @class(['h-5 w-5 shrink-0', 'text-accent' => request()->routeIs('student.dashboard'), 'text-ink-muted group-hover:text-ink' => ! request()->routeIs('student.dashboard')]) />
                                <span class="truncate">Dashboard</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('student.profile') }}" @class(['group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out', 'nav-pill-active' => request()->routeIs('student.profile'), 'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! request()->routeIs('student.profile')])>
                                <x-icons name="identification" @class(['h-5 w-5 shrink-0', 'text-accent' => request()->routeIs('student.profile'), 'text-ink-muted group-hover:text-ink' => ! request()->routeIs('student.profile')]) />
                                <span class="truncate">Profile</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('student.courses') }}" @class(['group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out', 'nav-pill-active' => request()->routeIs('student.courses') || request()->routeIs('student.courses.show'), 'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! request()->routeIs('student.courses') && ! request()->routeIs('student.courses.show')])>
                                <x-icons name="book-open" @class(['h-5 w-5 shrink-0', 'text-accent' => request()->routeIs('student.courses') || request()->routeIs('student.courses.show'), 'text-ink-muted group-hover:text-ink' => ! request()->routeIs('student.courses') && ! request()->routeIs('student.courses.show')]) />
                                <span class="truncate">Courses</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('student.important-materials.index') }}" @class(['group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out', 'nav-pill-active' => request()->routeIs('student.important-materials.*'), 'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! request()->routeIs('student.important-materials.*')])>
                                <x-icons name="academic-cap" @class(['h-5 w-5 shrink-0', 'text-accent' => request()->routeIs('student.important-materials.*'), 'text-ink-muted group-hover:text-ink' => ! request()->routeIs('student.important-materials.*')]) />
                                <span class="truncate">Important Study Material</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('student.assignments') }}" @class(['group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out', 'nav-pill-active' => request()->routeIs('student.assignments*'), 'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! request()->routeIs('student.assignments*')])>
                                <x-icons name="clipboard" @class(['h-5 w-5 shrink-0', 'text-accent' => request()->routeIs('student.assignments*'), 'text-ink-muted group-hover:text-ink' => ! request()->routeIs('student.assignments*')]) />
                                <span class="truncate">Assignments</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('student.online-classes') }}" @class(['group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out', 'nav-pill-active' => request()->routeIs('student.online-classes'), 'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! request()->routeIs('student.online-classes')])>
                                <x-icons name="presentation" @class(['h-5 w-5 shrink-0', 'text-accent' => request()->routeIs('student.online-classes'), 'text-ink-muted group-hover:text-ink' => ! request()->routeIs('student.online-classes')]) />
                                <span class="truncate">Online Classes</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('student.quizzes') }}" @class(['group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out', 'nav-pill-active' => request()->routeIs('student.quizzes*'), 'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! request()->routeIs('student.quizzes*')])>
                                <x-icons name="document-text" @class(['h-5 w-5 shrink-0', 'text-accent' => request()->routeIs('student.quizzes*'), 'text-ink-muted group-hover:text-ink' => ! request()->routeIs('student.quizzes*')]) />
                                <span class="truncate">Quizzes</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('student.attendance') }}" @class(['group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out', 'nav-pill-active' => request()->routeIs('student.attendance'), 'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! request()->routeIs('student.attendance')])>
                                <x-icons name="check-circle" @class(['h-5 w-5 shrink-0', 'text-accent' => request()->routeIs('student.attendance'), 'text-ink-muted group-hover:text-ink' => ! request()->routeIs('student.attendance')]) />
                                <span class="truncate">Attendance</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('student.academic-record') }}" @class(['group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out', 'nav-pill-active' => request()->routeIs('student.academic-record'), 'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! request()->routeIs('student.academic-record')])>
                                <x-icons name="document-text" @class(['h-5 w-5 shrink-0', 'text-accent' => request()->routeIs('student.academic-record'), 'text-ink-muted group-hover:text-ink' => ! request()->routeIs('student.academic-record')]) />
                                <span class="truncate">Academic record</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('student.archive') }}" @class(['group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out', 'nav-pill-active' => request()->routeIs('student.archive*'), 'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! request()->routeIs('student.archive*')])>
                                <x-icons name="layers" @class(['h-5 w-5 shrink-0', 'text-accent' => request()->routeIs('student.archive*'), 'text-ink-muted group-hover:text-ink' => ! request()->routeIs('student.archive*')]) />
                                <span class="truncate">Archive</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('student.exam-results') }}" @class(['group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out', 'nav-pill-active' => request()->routeIs('student.exam-results'), 'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! request()->routeIs('student.exam-results')])>
                                <x-icons name="chart" @class(['h-5 w-5 shrink-0', 'text-accent' => request()->routeIs('student.exam-results'), 'text-ink-muted group-hover:text-ink' => ! request()->routeIs('student.exam-results')]) />
                                <span class="truncate">Exam results</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('student.grades') }}" @class(['group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out', 'nav-pill-active' => request()->routeIs('student.grades*'), 'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! request()->routeIs('student.grades*')])>
                                <x-icons name="chart" @class(['h-5 w-5 shrink-0', 'text-accent' => request()->routeIs('student.grades*'), 'text-ink-muted group-hover:text-ink' => ! request()->routeIs('student.grades*')]) />
                                <span class="truncate">Grades</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('student.timetable') }}" @class(['group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out', 'nav-pill-active' => request()->routeIs('student.timetable'), 'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! request()->routeIs('student.timetable')])>
                                <x-icons name="calendar" @class(['h-5 w-5 shrink-0', 'text-accent' => request()->routeIs('student.timetable'), 'text-ink-muted group-hover:text-ink' => ! request()->routeIs('student.timetable')]) />
                                <span class="truncate">Timetable</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('student.fee-ledger') }}" @class(['group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out', 'nav-pill-active' => request()->routeIs('student.fee-ledger'), 'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! request()->routeIs('student.fee-ledger')])>
                                <x-icons name="banknotes" @class(['h-5 w-5 shrink-0', 'text-accent' => request()->routeIs('student.fee-ledger'), 'text-ink-muted group-hover:text-ink' => ! request()->routeIs('student.fee-ledger')]) />
                                <span class="truncate">Fee Ledger</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('student.challan') }}" @class(['group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out', 'nav-pill-active' => request()->routeIs('student.challan*'), 'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! request()->routeIs('student.challan*')])>
                                <x-icons name="document-text" @class(['h-5 w-5 shrink-0', 'text-accent' => request()->routeIs('student.challan*'), 'text-ink-muted group-hover:text-ink' => ! request()->routeIs('student.challan*')]) />
                                <span class="truncate">Generate challan</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('student.library.index') }}" @class(['group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out', 'nav-pill-active' => request()->routeIs('student.library.*'), 'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! request()->routeIs('student.library.*')])>
                                <x-icons name="book-open" @class(['h-5 w-5 shrink-0', 'text-accent' => request()->routeIs('student.library.*'), 'text-ink-muted group-hover:text-ink' => ! request()->routeIs('student.library.*')]) />
                                <span class="truncate">Library</span>
                            </a>
                        </li>
                        @if ($lmsShowPortalFeedbackNav ?? false)
                            <li>
                                <a
                                    href="{{ route('student.feedback.index') }}"
                                    @class([
                                        'group relative flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition duration-150 ease-out ring-1',
                                        'bg-[#800020] text-white ring-[#6b001a] shadow-sm' => request()->routeIs('student.feedback.*'),
                                        'bg-[#800020]/10 text-[#800020] ring-[#800020]/30 hover:bg-[#800020]/15' => ! request()->routeIs('student.feedback.*'),
                                    ])
                                >
                                    <x-icons name="chat" @class(['h-5 w-5 shrink-0', 'text-white' => request()->routeIs('student.feedback.*'), 'text-[#800020]' => ! request()->routeIs('student.feedback.*')]) />
                                    <span class="truncate">Feedback</span>
                                    @if (($lmsStudentPendingFeedbackCount ?? 0) > 0)
                                        <span
                                            @class([
                                                'absolute -right-1 -top-1 inline-flex min-w-[1.25rem] items-center justify-center rounded-full px-1.5 py-0.5 text-[10px] font-bold leading-none ring-2 ring-white',
                                                'bg-white text-[#800020]' => request()->routeIs('student.feedback.*'),
                                                'bg-[#800020] text-white' => ! request()->routeIs('student.feedback.*'),
                                            ])
                                        >
                                            {{ $lmsStudentPendingFeedbackCount > 99 ? '99+' : $lmsStudentPendingFeedbackCount }}
                                        </span>
                                    @endif
                                </a>
                            </li>
                        @endif
                    </ul>
                @elseif ($isTeacher)
                    <ul class="space-y-0.5">
                        <li>
                            <a href="{{ route('teacher.dashboard') }}" @class(['group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out', 'nav-pill-active' => request()->routeIs('teacher.dashboard'), 'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! request()->routeIs('teacher.dashboard')])>
                                <x-icons name="home" @class(['h-5 w-5 shrink-0', 'text-accent' => request()->routeIs('teacher.dashboard'), 'text-ink-muted group-hover:text-ink' => ! request()->routeIs('teacher.dashboard')]) />
                                <span class="truncate">Dashboard</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('teacher.profile') }}" @class(['group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out', 'nav-pill-active' => request()->routeIs('teacher.profile'), 'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! request()->routeIs('teacher.profile')])>
                                <x-icons name="identification" @class(['h-5 w-5 shrink-0', 'text-accent' => request()->routeIs('teacher.profile'), 'text-ink-muted group-hover:text-ink' => ! request()->routeIs('teacher.profile')]) />
                                <span class="truncate">Profile</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('teacher.assignments.index') }}" @class(['group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out', 'nav-pill-active' => request()->routeIs('teacher.assignments.*'), 'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! request()->routeIs('teacher.assignments.*')])>
                                <x-icons name="clipboard" @class(['h-5 w-5 shrink-0', 'text-accent' => request()->routeIs('teacher.assignments.*'), 'text-ink-muted group-hover:text-ink' => ! request()->routeIs('teacher.assignments.*')]) />
                                <span class="truncate">Assignment</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('teacher.course-outlines.index') }}" @class(['group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out', 'nav-pill-active' => request()->routeIs('teacher.course-outlines.*'), 'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! request()->routeIs('teacher.course-outlines.*')])>
                                <x-icons name="book-open" @class(['h-5 w-5 shrink-0', 'text-accent' => request()->routeIs('teacher.course-outlines.*'), 'text-ink-muted group-hover:text-ink' => ! request()->routeIs('teacher.course-outlines.*')]) />
                                <span class="truncate">Syllabus Breakdown</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('teacher.important-materials.index') }}" @class(['group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out', 'nav-pill-active' => request()->routeIs('teacher.important-materials.*'), 'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! request()->routeIs('teacher.important-materials.*')])>
                                <x-icons name="academic-cap" @class(['h-5 w-5 shrink-0', 'text-accent' => request()->routeIs('teacher.important-materials.*'), 'text-ink-muted group-hover:text-ink' => ! request()->routeIs('teacher.important-materials.*')]) />
                                <span class="truncate">Important Study Material</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('teacher.online-classes.index') }}" @class(['group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out', 'nav-pill-active' => request()->routeIs('teacher.online-classes.*'), 'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! request()->routeIs('teacher.online-classes.*')])>
                                <x-icons name="presentation" @class(['h-5 w-5 shrink-0', 'text-accent' => request()->routeIs('teacher.online-classes.*'), 'text-ink-muted group-hover:text-ink' => ! request()->routeIs('teacher.online-classes.*')]) />
                                <span class="truncate">Online Classes</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('teacher.quizzes.index') }}" @class(['group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out', 'nav-pill-active' => request()->routeIs('teacher.quizzes.*'), 'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! request()->routeIs('teacher.quizzes.*')])>
                                <x-icons name="document-text" @class(['h-5 w-5 shrink-0', 'text-accent' => request()->routeIs('teacher.quizzes.*'), 'text-ink-muted group-hover:text-ink' => ! request()->routeIs('teacher.quizzes.*')]) />
                                <span class="truncate">Quizzes</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('teacher.attendance.index') }}" @class(['group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out', 'nav-pill-active' => request()->routeIs('teacher.attendance.*'), 'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! request()->routeIs('teacher.attendance.*')])>
                                <x-icons name="check-circle" @class(['h-5 w-5 shrink-0', 'text-accent' => request()->routeIs('teacher.attendance.*'), 'text-ink-muted group-hover:text-ink' => ! request()->routeIs('teacher.attendance.*')]) />
                                <span class="truncate">Attendance</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('teacher.marksheets.index') }}" @class(['group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out', 'nav-pill-active' => request()->routeIs('teacher.marksheets.*'), 'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! request()->routeIs('teacher.marksheets.*')])>
                                <x-icons name="document-text" @class(['h-5 w-5 shrink-0', 'text-accent' => request()->routeIs('teacher.marksheets.*'), 'text-ink-muted group-hover:text-ink' => ! request()->routeIs('teacher.marksheets.*')]) />
                                <span class="truncate">Sessional &amp; Mid Sheet</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('teacher.mid-term-results.index') }}" @class(['group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out', 'nav-pill-active' => request()->routeIs('teacher.mid-term-results.*', 'teacher.result-cards.*'), 'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! request()->routeIs('teacher.mid-term-results.*', 'teacher.result-cards.*')])>
                                <x-icons name="chart" @class(['h-5 w-5 shrink-0', 'text-accent' => request()->routeIs('teacher.mid-term-results.*', 'teacher.result-cards.*'), 'text-ink-muted group-hover:text-ink' => ! request()->routeIs('teacher.mid-term-results.*', 'teacher.result-cards.*')]) />
                                <span class="truncate">Mid Term results</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('teacher.timetable') }}" @class(['group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out', 'nav-pill-active' => request()->routeIs('teacher.timetable'), 'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! request()->routeIs('teacher.timetable')])>
                                <x-icons name="calendar" @class(['h-5 w-5 shrink-0', 'text-accent' => request()->routeIs('teacher.timetable'), 'text-ink-muted group-hover:text-ink' => ! request()->routeIs('teacher.timetable')]) />
                                <span class="truncate">Timetable</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('teacher.library.index') }}" @class(['group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out', 'nav-pill-active' => request()->routeIs('teacher.library.*'), 'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! request()->routeIs('teacher.library.*')])>
                                <x-icons name="book-open" @class(['h-5 w-5 shrink-0', 'text-accent' => request()->routeIs('teacher.library.*'), 'text-ink-muted group-hover:text-ink' => ! request()->routeIs('teacher.library.*')]) />
                                <span class="truncate">Library</span>
                            </a>
                        </li>
                    </ul>
                @else
                @foreach ($navBlocks as $block)
                    @if (($block['type'] ?? '') === 'flat')
                        @if (! empty($block['heading']))
                        @endif
                        <ul class="space-y-0.5">
                            @foreach ($block['items'] ?? [] as $item)
                                @if (in_array($item['route'] ?? '', ['fees.receipts', 'fees.receipts.history'], true) && ! config('lms.show_receipts_in_admin_nav', true))
                                    @continue
                                @endif
                                @php
                                    $active = $navItemIsActive($item);
                                    $opensNewTab = $navItemOpensNewTab($item);
                                @endphp
                                <li>
                                    <a
                                        href="{{ $navItemHref($item) }}"
                                        @if ($opensNewTab) target="_blank" rel="noopener noreferrer" @endif
                                        @class([
                                            'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition duration-150 ease-out',
                                            'nav-pill-active' => $active,
                                            'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! $active,
                                        ])
                                    >
                                        <x-icons :name="$item['icon']" @class(['h-5 w-5 shrink-0', 'text-accent' => $active, 'text-ink-muted group-hover:text-ink' => ! $active]) />
                                        <span class="truncate">{{ $item['label'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @elseif (($block['type'] ?? '') === 'accordion')
                        @php
                            $sectionOpen = $accordionIsOpen($block);
                        @endphp
                        <details class="admin-nav-section mb-1 mt-3 first:mt-0" @if ($sectionOpen) open @endif>
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-2 rounded-xl px-3 py-2.5 text-sm font-semibold text-ink transition duration-150 ease-out hover:bg-surface-muted [&::-webkit-details-marker]:hidden">
                                <span class="flex min-w-0 items-center gap-3">
                                    <x-icons :name="$block['icon']" class="h-5 w-5 shrink-0 text-ink-muted" />
                                    <span class="truncate">{{ $block['label'] }}</span>
                                </span>
                                <x-icons name="chevron-down" class="admin-nav-section-chevron h-4 w-4 shrink-0 text-ink-muted transition-transform duration-200" />
                            </summary>
                            <ul class="ml-2 space-y-0.5 border-l border-border/80 py-1 pl-3">
                                @include('lms.partials.admin-nav-links', ['items' => $block['items'] ?? []])
                            </ul>
                        </details>
                    @endif
                @endforeach
                @endif
            </nav>

            <div class="shrink-0 border-t border-border p-4 space-y-3">
                @unless ($studentMustSetPassword)
                    <a href="{{ route('login') }}" class="flex items-center gap-2 rounded-lg px-2 py-2 text-xs font-medium text-ink-muted transition hover:bg-surface-muted hover:text-ink">
                        <x-icons name="arrow-left" class="h-4 w-4" />
                        Public site
                    </a>
                @endunless
            </div>
        </aside>
        @endunless

        <div class="flex min-w-0 flex-1 flex-col lg:pl-0">
            <header class="lms-top-header sticky top-0 z-20 flex h-16 items-center gap-3 overflow-visible border-b border-border bg-surface/95 px-4 backdrop-blur supports-[backdrop-filter]:bg-surface/80 sm:px-6">
                @unless ($studentMustSetPassword)
                <button
                    type="button"
                    class="lms-drawer-toggle inline-flex cursor-pointer items-center gap-2 rounded-xl border border-border bg-surface px-3 py-2 text-sm font-semibold text-ink-muted shadow-sm transition hover:border-border-strong hover:text-ink lg:hidden"
                    aria-expanded="false"
                    aria-controls="lms-sidebar-nav"
                >
                    <x-icons name="squares" class="h-5 w-5 shrink-0" />
                    <span class="lms-drawer-toggle-label">Menu</span>
                </button>
                @endunless
                <div class="min-w-0 flex-1">
                    <h1 class="truncate text-xl font-semibold tracking-tight text-ink sm:text-2xl">@yield('heading', 'Dashboard')</h1>
                </div>
                <div @class(['items-center gap-2', 'flex' => $isStudent && ! $studentMustSetPassword, 'hidden sm:flex' => ! $isStudent])>
                    @if ($isStudent && ! $studentMustSetPassword)
                        <span class="hidden max-w-[14rem] truncate rounded-full border border-border bg-surface-muted px-3 py-1 text-xs font-medium text-ink-muted md:inline-flex" title="{{ $lmsHeaderStudentAcademicYear ?? '' }}">
                            Academic year <span class="mx-1 text-ink-muted/70" aria-hidden="true">&middot;</span> {{ $lmsHeaderStudentAcademicYear ?? '—' }}
                        </span>
                        <x-lms.student-notification-bell
                            :notifications="$lmsStudentNotifications ?? []"
                            :count="$lmsStudentNotificationCount ?? 0"
                        />
                    @elseif (! $isStudent)
                        <button type="button" class="rounded-xl border border-border bg-surface p-2 text-ink-muted transition hover:border-border-strong hover:text-accent" aria-label="Notifications">
                            <x-icons name="bell" class="h-5 w-5" />
                        </button>
                    @endif
                </div>
                <div class="flex items-center gap-2">
                    @if ($portalUser)
                        @if ($portalUser->isStaff())
                            <a href="{{ $profileRoute }}" class="hidden rounded-xl border border-border bg-surface px-3 py-2 text-xs font-semibold text-ink-muted transition hover:border-border-strong hover:text-ink sm:inline">
                                My profile
                            </a>
                        @endif
                        @php
                            $headerAvatarUrl = $portalUser->avatarPublicUrl();
                            $headerDisplayName = $isStudent
                                ? ($lmsHeaderStudentName ?? $portalUser->name)
                                : $portalUser->name;
                        @endphp
                        @if ($isStudent)
                            <x-lms.portal-account-menu
                                :avatar-url="$headerAvatarUrl"
                                :name="$headerDisplayName"
                                :change-password-route="$studentMustSetPassword ? null : route('student.change-password')"
                                :logout-route="$logoutRoute"
                            />
                        @elseif ($isTeacher)
                            <x-lms.portal-account-menu
                                :avatar-url="$headerAvatarUrl"
                                :name="$headerDisplayName"
                                :profile-route="route('teacher.profile')"
                                :change-password-route="route('teacher.change-password')"
                                :logout-route="$logoutRoute"
                            />
                        @else
                            <div class="flex items-center gap-2 rounded-full border border-border bg-surface-muted py-1 pl-1 pr-2 shadow-sm">
                                @if ($headerAvatarUrl)
                                    <img src="{{ $headerAvatarUrl }}" alt="" width="32" height="32" class="h-8 w-8 shrink-0 rounded-full object-cover shadow-sm ring-2 ring-white">
                                @else
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-accent text-xs font-bold text-white">
                                        {{ mb_strtoupper(mb_substr($headerDisplayName, 0, 1)) }}
                                    </span>
                                @endif
                                <span class="hidden max-w-[10rem] truncate text-sm font-medium text-ink sm:inline">{{ $headerDisplayName }}</span>
                            </div>
                            <form method="post" action="{{ $logoutRoute }}" class="inline">
                                @csrf
                                <button type="submit" class="rounded-xl border border-border bg-surface px-3 py-2 text-xs font-semibold text-ink-muted transition hover:border-border-strong hover:text-ink">
                                    Log out
                                </button>
                            </form>
                        @endif
                    @endif
                </div>
            </header>

            <main @class([
                'min-w-0 flex-1',
                'px-4 py-6 sm:px-6 sm:py-8 lg:px-8 lg:py-10 xl:px-10' => $isTeacher,
                'px-4 py-6 sm:px-6 lg:px-10 lg:py-8' => ! $isTeacher,
            ])>
                <div @class(['mx-auto w-full min-w-0 max-w-full', trim($__env->yieldContent('container_class', $isTeacher ? 'max-w-[95rem]' : 'max-w-7xl'))])>
                    @yield('content')
                </div>
            </main>
        </div>
    </div>
    @if ($isStudent)
        <x-lms.student-pending-fees-badge
            :show="($lmsStudentShowLoginAlerts ?? false) && ($lmsStudentPendingFeeBalance ?? 0) > 0"
            :balance="$lmsStudentPendingFeeBalance ?? 0"
        />
        <x-lms.student-login-alert-modal
            :show="($lmsStudentShowLoginAlerts ?? false) && (($lmsStudentPendingAssignmentCount ?? 0) + ($lmsStudentPendingQuizCount ?? 0)) > 0"
            :assignment-count="$lmsStudentPendingAssignmentCount ?? 0"
            :quiz-count="$lmsStudentPendingQuizCount ?? 0"
        />
    @endif
    @include('lms.partials.ajax-toast')
    @if ($portalUser)
        <script>
            window.addEventListener('pageshow', (event) => {
                if (event.persisted) {
                    window.location.reload();
                }
            });
        </script>
    @endif
    @stack('scripts')
</body>
</html>
