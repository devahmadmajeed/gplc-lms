@extends('layouts.app')
@section('title', 'Add teacher — '.config('app.name'))
@section('heading', 'Add teacher')
@section('content')
    @include('lms.partials.flash-alerts')
    <div class="mb-6"><a href="{{ route('teachers.index') }}" class="text-sm font-semibold text-accent">← Teachers</a></div>

    <x-lms.data-shell title="New teacher account">
        <form method="post" action="{{ route('teachers.store') }}" enctype="multipart/form-data" class="grid max-w-4xl gap-4">
            @csrf
            @include('lms.teachers.partials.form-fields')
            @include('lms.teachers.partials.teaching-assignments')
            <div class="grid max-w-4xl grid-cols-1 gap-4 md:grid-cols-2">
            <label class="block">
                <input type="text" name="password" autocomplete="new-password" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm" placeholder="Leave blank to auto-generate">
            </label>
            <label class="block">
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/jpg" class="w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-accent-soft file:px-3 file:py-2 file:text-sm file:font-semibold file:text-accent">
            </label>
            <button type="submit" class="w-fit rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white md:col-span-2">Create teacher</button>
            </div>
        </form>
    </x-lms.data-shell>
@endsection
