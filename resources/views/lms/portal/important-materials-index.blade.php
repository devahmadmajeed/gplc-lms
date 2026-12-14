@extends('layouts.app')
@section('title', 'Important Study Material — '.config('app.name'))
@section('heading', 'Important Study Material')
@section('container_class', 'max-w-[95rem]')
@section('content')
    @include('lms.important-materials.partials.toggle-styles')

    @if (! $student || ! $batch)
        <x-lms.data-shell title="Portal setup pending">
            <p class="text-sm text-ink-muted">Your student account is not linked to an active class yet.</p>
        </x-lms.data-shell>
    @elseif ($subjectCards->isEmpty())
        <x-lms.data-shell title="Important Study Material">
            <p class="text-sm text-ink-muted">No subjects are linked to your class yet.</p>
        </x-lms.data-shell>
    @else
        <div class="space-y-3">
            @foreach ($subjectCards as $card)
                @foreach (($card->hubs ?? collect([$card->hub])->filter()) as $hub)
                    @if ($hub?->hasAttachments())
                        @include('lms.important-materials.partials.subject-toggle', [
                            'batch' => null,
                            'subject' => $card->subject,
                            'hub' => $hub,
                            'readOnly' => true,
                            'open' => $loop->parent->first && $loop->first,
                            'headingSuffix' => $hub->teacher?->name,
                        ])
                    @endif
                @endforeach
            @endforeach
        </div>
        @if ($subjectCards->every(fn ($c) => collect($c->hubs ?? [$c->hub])->filter(fn ($h) => $h?->hasAttachments())->isEmpty()))
            <x-lms.data-shell title="Important Study Material">
                <p class="text-sm text-ink-muted">No study material has been shared yet. Check back later.</p>
            </x-lms.data-shell>
        @endif
    @endif
@endsection
