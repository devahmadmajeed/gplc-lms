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
    @stack('styles')
</head>
<body class="min-h-screen overflow-x-hidden bg-slate-950 text-ink antialiased">
    @yield('content')
</body>
</html>
