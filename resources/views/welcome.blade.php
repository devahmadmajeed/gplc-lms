@extends('layouts.landing')

@section('title', config('app.name'))

@section('content')
    @include('auth.partials.landing-login-form', [
        'portal' => $portal,
        'formAction' => $formAction,
    ])
@endsection
