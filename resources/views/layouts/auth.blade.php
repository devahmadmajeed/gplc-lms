<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ \App\Support\PageTitle::format(trim($__env->yieldContent('title'))) }}</title>
    @include('partials.favicon')
    @include('partials.poppins-font')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-page text-ink antialiased">
    <div class="flex min-h-screen items-center justify-center px-4 py-10 sm:px-6">
        @yield('content')
    </div>
</body>
</html>
