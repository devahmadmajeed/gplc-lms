@extends('layouts.app')
@section('title', 'Staff — '.config('app.name'))
@section('heading', 'Staff')
@section('content')
    @include('lms.partials.toolbar', ['title' => 'Team', 'subtitle' => 'Designations and departments.', 'primaryHref' => '#', 'primaryLabel' => 'Invite staff'])
    @include('lms.fees.stub-table', ['title' => 'Staff directory'])
@endsection
