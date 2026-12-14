@extends('layouts.app')
@section('title', 'Notifications — '.config('app.name'))
@section('heading', 'Notifications')
@section('container_class', 'max-w-3xl')
@section('content')
    @if (! $student)
        <x-lms.data-shell title="Account not ready">
            <p class="text-sm text-ink-muted">No student record is linked to your login.</p>
        </x-lms.data-shell>
    @else
        <div class="mb-6">
            <a href="{{ route('student.dashboard') }}" class="text-sm font-semibold text-accent hover:text-accent-hover">← Dashboard</a>
        </div>

        <x-lms.data-shell title="All notifications">
            @if ($notifications === null || $notifications->isEmpty())
                <p class="rounded-xl border border-dashed border-border bg-surface-muted/30 px-4 py-10 text-center text-sm text-ink-muted">
                    You have no pending notifications right now.
                </p>
            @else
                <div class="divide-y divide-border/80 rounded-xl border border-border">
                    @foreach ($notifications as $notification)
                        <x-lms.student-notification-row :notification="$notification" />
                    @endforeach
                </div>

                @if ($notifications->hasPages())
                    <div class="mt-6">
                        {{ $notifications->links() }}
                    </div>
                @endif
            @endif
        </x-lms.data-shell>
    @endif
@endsection
