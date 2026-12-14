@extends('layouts.app')

@section('title', 'Announcements — '.config('app.name'))
@section('heading', 'Announcements')
@section('content')
    @include('lms.partials.toolbar', [
        'title' => 'Announcements',
        'primaryHref' => route('announcements.create'),
        'primaryLabel' => 'New announcement',
    ])

    @if (session('status'))
        <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
            {{ session('status') }}
        </div>
    @endif

    <x-lms.data-shell title="All announcements">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] text-left text-sm">
                <thead>
                    <tr class="border-b border-border text-xs font-semibold uppercase tracking-wider text-ink-muted">
                        <th class="pb-3 pr-4">Title</th>
                        <th class="pb-3 pr-4">Type</th>
                        <th class="pb-3 pr-4">Audience</th>
                        <th class="pb-3 pr-4">Published</th>
                        <th class="pb-3 pr-4">Expires</th>
                        <th class="pb-3 pr-4">Visibility</th>
                        <th class="pb-3 text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($announcements as $row)
                        <tr class="border-b border-border/70">
                            <td class="py-3 pr-4 font-medium text-ink">{{ $row->title }}</td>
                            <td class="py-3 pr-4">
                                @if ($row->type === \App\Models\Announcement::TYPE_TEACHERS)
                                    <span class="rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-semibold text-indigo-800">Teachers</span>
                                @else
                                    <span class="rounded-full bg-sky-100 px-2 py-0.5 text-xs font-semibold text-sky-800">Students</span>
                                @endif
                            </td>
                            <td class="py-3 pr-4 text-ink-muted">
                                @if ($row->batches->isEmpty())
                                    All classes
                                @else
                                    @php $names = $row->batches->pluck('name')->filter()->values(); @endphp
                                    {{ $names->take(4)->join(', ') }}@if ($names->count() > 4) (+{{ $names->count() - 4 }}) @endif
                                @endif
                            </td>
                            <td class="py-3 pr-4 tabular-nums text-ink-muted">{{ $row->published_at?->displayDateTime24() ?? '—' }}</td>
                            <td class="py-3 pr-4 tabular-nums text-ink-muted">{{ $row->expires_at?->displayDateTime24() ?? '—' }}</td>
                            <td class="py-3 pr-4">
                                @if ($row->isAlwaysVisible())
                                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800">Until deleted</span>
                                @else
                                    <span class="rounded-full bg-sky-100 px-2 py-0.5 text-xs font-semibold text-sky-800">Scheduled</span>
                                @endif
                            </td>
                            <td class="py-3 text-end">
                                <a href="{{ route('announcements.edit', $row) }}" class="font-semibold text-accent hover:text-accent-hover">Edit</a>
                                <form method="post" action="{{ route('announcements.destroy', $row) }}" class="ms-3 inline" onsubmit="return confirm('Delete this announcement?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="font-semibold text-red-600 hover:text-red-700">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-sm text-ink-muted">No announcements yet. Create one for your students or teachers.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-6">
            {{ $announcements->links() }}
        </div>
    </x-lms.data-shell>
@endsection
