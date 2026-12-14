@extends('layouts.app')
@section('title', 'News — '.config('app.name'))
@section('heading', 'News')
@section('content')
    <x-lms.data-shell title="Articles">
    </x-lms.data-shell>
@endsection
