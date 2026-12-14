@extends('layouts.app')
@section('title', 'Online lectures — '.config('app.name'))
@section('heading', 'Online lectures')
@section('content')
    <x-lms.data-shell title="Catalog">
    </x-lms.data-shell>
@endsection
