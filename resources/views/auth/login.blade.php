@php
    $portal = $portal ?? 'admin';
@endphp

@extends('layouts.landing')

@section('title', 'Sign in — '.config('app.name'))

@section('content')
    @include('auth.partials.landing-login-form', [
        'portal' => $portal,
        'formAction' => $formAction,
    ])
@endsection
