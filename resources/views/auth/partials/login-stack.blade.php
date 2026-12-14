@php
    $brandLogoUrl = $lmsBrandLogoUrl ?? \App\Support\InstituteBranding::headerLogoAssetUrl();
@endphp
<div class="w-full max-w-[22rem]">
    <div class="mb-8 flex flex-col items-center text-center">
        <a href="{{ route('login') }}" class="flex flex-col items-center justify-center gap-3">
            @if ($brandLogoUrl)
                <img
                    src="{{ $brandLogoUrl }}"
                    alt="{{ config('app.name') }}"
                    class="h-14 w-auto max-w-[13rem] object-contain"
                    width="208"
                    height="56"
                >
            @else
                <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-accent text-lg font-bold text-white shadow-sm transition hover:bg-accent-hover">
                    {{ mb_substr(config('app.name'), 0, 1) }}
                </span>
            @endif
            <span class="text-sm font-semibold tracking-tight text-ink">{{ config('app.name') }}</span>
        </a>
        <h1 class="mt-5 text-[1.25rem] font-semibold tracking-tight text-ink">
            {{ $h['title'] }}
        </h1>
    </div>

    <div class="rounded-2xl border border-border bg-surface p-6 shadow-card">
        @if ($errors->any())
            <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm text-red-800">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="post" action="{{ $formAction }}" class="space-y-4" novalidate>
            @csrf

            <div>
                @if (($portal ?? 'admin') === 'student')
                    @include('auth.partials.student-roll-login-field', [
                        'inputClass' => 'block w-full rounded-lg border border-border bg-surface px-3 py-2.5 text-sm text-ink shadow-sm outline-none transition placeholder:text-ink-muted/60 hover:border-border-strong focus:border-accent focus:ring-2 focus:ring-accent/20',
                    ])
                @else
                    <label for="name" class="mb-1.5 block text-sm font-medium text-ink">
                        Full name
                    </label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name') }}"
                        autocomplete="username"
                        required
                        autofocus
                        placeholder="Your name as registered"
                        class="block w-full rounded-lg border border-border bg-surface px-3 py-2.5 text-sm text-ink shadow-sm outline-none transition placeholder:text-ink-muted/60 hover:border-border-strong focus:border-accent focus:ring-2 focus:ring-accent/20"
                    >
                @endif
            </div>

            <div>
                <label for="password" class="mb-1.5 block text-sm font-medium text-ink">
                    Password
                </label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    autocomplete="current-password"
                    required
                    placeholder="••••••••"
                    class="block w-full rounded-lg border border-border bg-surface px-3 py-2.5 text-sm text-ink shadow-sm outline-none transition placeholder:text-ink-muted/60 hover:border-border-strong focus:border-accent focus:ring-2 focus:ring-accent/20"
                >
            </div>

            <div class="pt-1">
                <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-ink-muted">
                    <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-border text-accent focus:ring-accent/30" @checked(old('remember'))>
                    Remember me
                </label>
            </div>

            <button
                type="submit"
                class="mt-2 w-full rounded-lg bg-accent py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-accent-hover focus:outline-none focus:ring-2 focus:ring-accent/30 focus:ring-offset-2"
            >
                Sign in
            </button>
        </form>
    </div>

    <nav class="mt-6 space-y-2 text-center text-sm text-ink-muted" aria-label="Other sign-in pages">
        @if ($portal !== 'admin')
            <p><a href="{{ route('login') }}" class="font-medium text-accent hover:text-accent-hover">Administrator sign in</a></p>
        @endif
        @if ($portal !== 'teacher')
            <p><a href="{{ route('login', ['portal' => 'teacher']) }}" class="font-medium text-accent hover:text-accent-hover">Teacher sign in</a></p>
        @endif
        @if ($portal !== 'student')
            <p><a href="{{ route('login', ['portal' => 'student']) }}" class="font-medium text-accent hover:text-accent-hover">Student sign in</a></p>
        @endif
    </nav>

    @env('local')
    @endenv
</div>
