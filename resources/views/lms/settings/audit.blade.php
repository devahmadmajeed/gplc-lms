@extends('layouts.app')
@section('title', 'Audit log — '.config('app.name'))
@section('heading', 'Audit log')
@section('content')
    <div class="mb-6">
        @include('lms.settings.partials.nav')
    </div>
    @include('lms.fees.stub-table', ['title' => 'Events'])
@endsection
