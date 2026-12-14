@extends('layouts.app')
@section('title', 'Online classes — '.config('app.name'))
@section('heading', 'Online classes')
@section('content')
    @include('lms.partials.flash-alerts')
    @include('lms.partials.toolbar', ['title' => 'Scheduled classes', 'primaryHref' => staff_route('online-classes.create'), 'primaryLabel' => 'Schedule class'])

    <x-lms.data-shell title="Upcoming & recent">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-border text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="pb-3 pr-4">When</th>
                        <th class="pb-3 pr-4">Title</th>
                        <th class="pb-3 pr-4">Section</th>
                        <th class="pb-3 pr-4">Subject</th>
                        <th class="pb-3 pr-4">Link</th>
                        <th class="pb-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border/80">
                    @forelse ($classes as $class)
                        <tr>
                            <td class="py-3 pr-4 whitespace-nowrap text-ink-muted">{{ $class->scheduled_at?->displayDateTime24() }}</td>
                            <td class="py-3 pr-4 font-medium">{{ $class->title }}</td>
                            <td class="py-3 pr-4 text-ink-muted">{{ $class->batch?->displayLabel() ?? '—' }}</td>
                            <td class="py-3 pr-4 text-ink-muted">{{ $class->subject->name ?? 'All subjects' }}</td>
                            <td class="py-3 pr-4">
                                <a href="{{ $class->zoom_url }}" target="_blank" rel="noopener" class="font-semibold text-accent">Open</a>
                            </td>
                            <td class="py-3 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <x-lms.icon-action icon="document" label="Edit" :href="staff_route('online-classes.edit', $class)" />
                                    <form method="post" action="{{ staff_route('online-classes.destroy', $class) }}" class="inline" onsubmit="return confirm('Remove this class?');">
                                        @csrf @method('DELETE')
                                        <x-lms.icon-action type="submit" icon="shield" label="Delete" variant="danger" />
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-ink-muted">No online classes scheduled yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $classes->links() }}</div>
    </x-lms.data-shell>
@endsection
