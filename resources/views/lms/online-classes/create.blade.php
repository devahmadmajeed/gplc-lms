@extends('layouts.app')
@section('title', 'Schedule online class — '.config('app.name'))
@section('heading', 'Schedule online class')
@section('container_class', 'max-w-3xl')
@section('content')
    @include('lms.partials.flash-alerts')
    <div class="mb-6"><a href="{{ staff_route('online-classes.index') }}" class="text-sm font-semibold text-accent">← Online classes</a></div>
    <x-lms.data-shell title="Details">
        <form method="post" action="{{ staff_route('online-classes.store') }}" class="grid max-w-xl gap-4">
            @csrf
            @include('lms.online-classes.partials.form', ['batches' => $batches, 'subjects' => $subjects])
            <div class="flex gap-3">
                <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white">Save</button>
                <a href="{{ staff_route('online-classes.index') }}" class="rounded-xl border border-border px-5 py-2.5 text-sm font-semibold">Cancel</a>
            </div>
        </form>
    </x-lms.data-shell>
@endsection
