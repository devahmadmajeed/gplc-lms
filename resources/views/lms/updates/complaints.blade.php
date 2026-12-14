@extends('layouts.app')
@section('title', 'Complaints — '.config('app.name'))
@section('heading', 'Complaints')
@section('content')
    @include('lms.fees.stub-table', ['title' => 'Tickets'])
@endsection
