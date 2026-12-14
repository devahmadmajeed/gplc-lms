@extends('layouts.app')
@section('title', 'Roles & policies — '.config('app.name'))
@section('heading', 'Roles & policies')
@section('content')
    <div class="mb-6">
        @include('lms.settings.partials.nav')
    </div>
    <x-lms.data-shell title="Roles">
    </x-lms.data-shell>
@endsection
