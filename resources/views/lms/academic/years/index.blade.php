@extends('layouts.app')
@section('title', 'Academic years — '.config('app.name'))
@section('heading', 'Academic years')
@section('content')
    @include('lms.partials.flash-alerts')
    @include('lms.partials.toolbar', [
        'title' => 'Years',
        'primaryHref' => route('academic.years.create'),
        'primaryLabel' => 'Add year',
    ])
    <x-lms.data-shell title="All years">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-border text-xs font-semibold uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th class="pb-3 pr-4">Title</th>
                        <th class="pb-3 pr-4">From</th>
                        <th class="pb-3 pr-4">To</th>
                        <th class="pb-3 pr-4">Current</th>
                        <th class="pb-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border/80">
                    @forelse ($years as $year)
                        <tr>
                            <td class="py-3 pr-4 font-medium">{{ $year->title }}</td>
                            <td class="py-3 pr-4 text-ink-muted">@date($year->starts_on)</td>
                            <td class="py-3 pr-4 text-ink-muted">@date($year->ends_on)</td>
                            <td class="py-3 pr-4">@if ($year->is_current)<span class="text-emerald-700">Yes</span>@else<span class="text-ink-muted">—</span>@endif</td>
                            <td class="py-3 text-right">
                                <a href="{{ route('academic.years.edit', $year) }}" class="font-semibold text-accent hover:text-accent-hover">Edit</a>
                                <form method="post" action="{{ route('academic.years.destroy', $year) }}" class="ml-3 inline" onsubmit="return confirm('Delete this year?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-red-700 hover:text-red-900">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-ink-muted">No years yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-lms.data-shell>
@endsection
