@php
    $landing = $lmsLanding ?? \App\Support\InstituteBranding::landingPage();
    $blurPx = round($landing['blur_percent'] * 0.24);
    $overlayAlpha = number_format($landing['overlay_opacity_percent'] / 100, 2, '.', '');
@endphp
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
    @stack('head')
</head>
<body class="landing-body min-h-full text-ink antialiased">
    <div class="landing-backdrop" aria-hidden="true">
        @if ($landing['background_url'])
            <div
                class="landing-backdrop__image"
                style="background-image: url('{{ $landing['background_url'] }}'); --landing-blur: {{ $blurPx }}px; --landing-overlay: {{ $overlayAlpha }};"
            ></div>
        @else
            <div class="landing-backdrop__fallback"></div>
        @endif
        <div class="landing-backdrop__overlay" style="--landing-overlay: {{ $overlayAlpha }};"></div>
    </div>

    <main class="landing-main relative z-10 flex min-h-[100dvh] flex-col items-center px-4 py-10 sm:px-6">
        @yield('content')
    </main>
</body>
</html>
