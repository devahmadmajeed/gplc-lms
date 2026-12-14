@php
    $portal = $portal ?? 'teacher';
    $landing = $lmsLanding ?? \App\Support\InstituteBranding::landingPage();
    $isStudent = $portal === 'student';
@endphp

<div class="landing-hero w-full max-w-md text-center">
    @if ($landing['logo_url'])
        <img
            src="{{ $landing['logo_url'] }}"
            alt="{{ config('app.name') }}"
            class="landing-hero__logo mx-auto h-auto object-contain"
            style="width: {{ $landing['logo_width_px'] }}px; max-width: min(92vw, {{ $landing['logo_width_px'] }}px);"
        >
    @else
        <span class="landing-hero__logo-fallback mx-auto flex h-20 w-20 items-center justify-center rounded-2xl bg-white/90 text-2xl font-bold text-maroon-900 shadow-lg">
            {{ mb_substr(config('app.name'), 0, 1) }}
        </span>
    @endif

    <h1 class="landing-hero__title mt-6 text-balance text-white drop-shadow-md">
        Learning Management System
    </h1>
</div>

<div class="landing-card mt-8 w-full max-w-md rounded-2xl bg-white p-6 shadow-[0_24px_60px_-20px_rgb(0_0_0/0.45)] sm:p-8">
    @if (session('status'))
        <div @class([
            'mb-5 rounded-lg px-3.5 py-2.5 text-sm',
            'border border-amber-200 bg-amber-50 text-amber-950' => session('session_expired'),
            'border border-emerald-200 bg-emerald-50 text-emerald-900' => ! session('session_expired'),
        ])>
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm text-red-800">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="post" action="{{ $formAction }}" class="space-y-4" novalidate id="landing-login-form">
        @csrf

        <div id="landing-field-name" @class(['hidden' => $isStudent])>
            <label for="name" class="mb-1.5 block text-sm font-medium text-ink">Full name</label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name') }}"
                autocomplete="username"
                @disabled($isStudent)
                @if (! $isStudent) required autofocus @endif
                placeholder="Your name as registered"
                class="block w-full rounded-lg border border-border bg-white px-3 py-2.5 text-sm text-ink shadow-sm outline-none transition placeholder:text-ink-muted/60 focus:border-maroon-700 focus:ring-2 focus:ring-maroon-700/20"
            >
            @if (! $isStudent)
            @endif
        </div>

        <div id="landing-field-roll" @class(['hidden' => ! $isStudent])>
            @include('auth.partials.student-roll-login-field')
        </div>

        <div>
            <label for="password" class="mb-1.5 block text-sm font-medium text-ink">Password</label>
            <input
                id="password"
                name="password"
                type="password"
                autocomplete="current-password"
                required
                placeholder="••••••••"
                class="block w-full rounded-lg border border-border bg-white px-3 py-2.5 text-sm text-ink shadow-sm outline-none transition placeholder:text-ink-muted/60 focus:border-maroon-700 focus:ring-2 focus:ring-maroon-700/20"
            >
        </div>

        <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-ink-muted">
            <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-border text-maroon-800 focus:ring-maroon-700/30" @checked(old('remember'))>
            Remember me
        </label>

        <button type="submit" class="landing-submit-btn">
            Sign in
        </button>
    </form>
</div>

@if (($portal ?? '') === 'admin')
    <div class="mt-5 grid w-full max-w-md grid-cols-2 gap-3">
        <a href="{{ route('login', ['portal' => 'teacher']) }}" class="landing-portal-btn text-center">
            Teacher login
        </a>
        <a href="{{ route('login', ['portal' => 'student']) }}" class="landing-portal-btn text-center">
            Student login
        </a>
    </div>
@endif

@env('local')
    <p class="mt-3 text-center text-xs text-white/75">
        Local: admin name <span class="font-mono">Test User</span> / <span class="font-mono">password</span>
    </p>
@endenv
