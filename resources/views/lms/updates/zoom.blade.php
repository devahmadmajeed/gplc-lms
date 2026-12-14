@extends('layouts.app')
@section('title', 'Zoom links — '.config('app.name'))
@section('heading', 'Zoom links')
@section('content')
    @include('lms.fees.stub-table', ['title' => 'Meetings'])
@endsection
