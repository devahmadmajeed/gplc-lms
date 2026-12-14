@extends('layouts.app')
@section('title', 'Add staff user — '.config('app.name'))
@section('heading', 'Add staff user')
@section('content')
    <div class="mb-6">
        @include('lms.settings.partials.nav')
    </div>
    @include('lms.partials.flash-alerts')
    <div class="mb-6"><a href="{{ route('settings.users.index') }}" class="text-sm font-semibold text-accent">← Staff users</a></div>

    <x-lms.data-shell title="New account">
        @include('lms.settings.users.partials.form', [
            'staffUser' => null,
            'permissionLabels' => $permissionLabels,
        ])
    </x-lms.data-shell>
@endsection
