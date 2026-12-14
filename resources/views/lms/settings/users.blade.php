@extends('layouts.app')
@section('title', 'Users & roles — '.config('app.name'))
@section('heading', 'Users & roles')
@section('content')
    <div class="mb-6">
        @include('lms.settings.partials.nav')
    </div>
    @include('lms.partials.toolbar', ['title' => 'Accounts', 'subtitle' => 'Invite, suspend, reset password.', 'primaryHref' => '#', 'primaryLabel' => 'Invite user'])
    @include('lms.fees.stub-table', ['title' => 'Users'])
@endsection
