@extends('layouts.app')

@section('title', 'Edit announcement — '.config('app.name'))
@section('heading', 'Edit announcement')
@section('content')
    <div class="mb-6">
        <a href="{{ route('announcements.index') }}" class="text-sm font-semibold text-accent hover:text-accent-hover">← Back to announcements</a>
    </div>

    <x-lms.data-shell title="Update">
        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            method="post"
            action="{{ route('announcements.update', $announcement) }}"
            enctype="multipart/form-data"
            class="grid max-w-6xl gap-5"
            x-data="announcementAudience(@js($announcementAudienceInitial))"
            @submit="validateSubmit($event)"
        >
            @csrf
            @method('PUT')
            @include('lms.announcements.partials.fields', ['announcement' => $announcement])
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-accent-hover">Save changes</button>
                <a href="{{ route('announcements.index') }}" class="rounded-xl border border-border px-5 py-2.5 text-sm font-semibold text-ink-muted transition hover:border-border-strong hover:text-ink">Cancel</a>
            </div>
        </form>
    </x-lms.data-shell>
@endsection
