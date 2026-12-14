@extends('layouts.app')
@section('title', 'Edit online class — '.config('app.name'))
@section('heading', 'Edit online class')
@section('container_class', 'max-w-3xl')
@section('content')
    @include('lms.partials.flash-alerts')
    <div class="mb-6"><a href="{{ staff_route('online-classes.index') }}" class="text-sm font-semibold text-accent">← Online classes</a></div>
    <x-lms.data-shell title="Details">
        <form method="post" action="{{ staff_route('online-classes.update', $onlineClass) }}" class="grid max-w-xl gap-4">
            @csrf @method('PUT')
            @include('lms.online-classes.partials.form', ['onlineClass' => $onlineClass, 'batches' => $batches, 'subjects' => $subjects])
            <div class="flex gap-3">
                <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white">Update</button>
                <a href="{{ staff_route('online-classes.index') }}" class="rounded-xl border border-border px-5 py-2.5 text-sm font-semibold">Cancel</a>
            </div>
        </form>
    </x-lms.data-shell>
@endsection
