@extends('layouts.app')
@section('title', 'Academic levels — '.config('app.name'))
@section('heading', 'Grade / levels')
@section('content')
    @include('lms.partials.flash-alerts')
    @include('lms.partials.toolbar', ['title' => 'Levels', 'subtitle' => 'Sort order controls dropdown order.', 'primaryHref' => route('academic.levels.create'), 'primaryLabel' => 'Add level'])
    <x-lms.data-shell title="All levels">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-border text-xs font-semibold uppercase text-ink-muted">
                <tr><th class="pb-3 pr-4">Name</th><th class="pb-3 pr-4">Sort</th><th class="pb-3 text-right">Actions</th></tr>
            </thead>
            <tbody class="divide-y divide-border/80">
                @forelse ($levels as $level)
                    <tr>
                        <td class="py-3 pr-4 font-medium">{{ $level->name }}</td>
                        <td class="py-3 pr-4 text-ink-muted">{{ $level->sort_order }}</td>
                        <td class="py-3 text-right">
                            <a href="{{ route('academic.levels.edit', $level) }}" class="font-semibold text-accent hover:text-accent-hover">Edit</a>
                            <form method="post" action="{{ route('academic.levels.destroy', $level) }}" class="ml-3 inline" onsubmit="return confirm('Delete?');">@csrf @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-red-700">Delete</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="py-8 text-center text-ink-muted">No levels.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-lms.data-shell>
@endsection
