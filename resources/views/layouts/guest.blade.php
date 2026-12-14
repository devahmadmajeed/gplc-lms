<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ \App\Support\PageTitle::format(trim($__env->yieldContent('title'))) }}</title>
    @include('partials.favicon')
    @include('partials.poppins-font')
    <script>window.lmsRollPrefix = @json($lmsRollPrefix ?? \App\Support\StudentRoll::prefix());</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-page text-ink">
    <header class="border-b border-border bg-surface/90 shadow-sm backdrop-blur">
        <div class="relative mx-auto flex h-16 max-w-6xl items-center justify-center px-4 sm:px-6 lg:px-8">
            <a href="{{ url('/') }}" class="flex items-center justify-center" aria-label="{{ config('app.name') }} — Home">
                @if ($lmsBrandLogoUrl ?? null)
                    <img src="{{ $lmsBrandLogoUrl }}" alt="" class="h-10 w-auto max-w-[12rem] object-contain sm:h-11" width="176" height="44">
                @else
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-accent text-base font-bold text-white shadow-sm transition hover:bg-accent-hover sm:h-11 sm:w-11 sm:text-lg">
                        {{ mb_substr(config('app.name'), 0, 1) }}
                    </span>
                @endif
            </a>
            @auth
                <nav class="absolute end-4 top-1/2 flex -translate-y-1/2 items-center sm:end-6 lg:end-8" aria-label="Account">
                    <a href="{{ route('dashboard') }}" class="rounded-xl bg-accent px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-accent-hover">
                        Admin console
                    </a>
                </nav>
            @endauth
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="mt-20 border-t border-border bg-surface py-10 text-center text-sm text-ink-muted">
        <p>&copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</p>
    </footer>
</body>
</html>
