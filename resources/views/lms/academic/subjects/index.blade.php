@extends('layouts.app')
@section('title', 'Subjects — '.config('app.name'))
@section('heading', 'Subjects')
@section('content')
    @include('lms.partials.flash-alerts')
    @include('lms.partials.toolbar', [
        'title' => 'Subject catalog',
        'subtitle' => $totalSubjects.' subject'.($totalSubjects === 1 ? '' : 's').' · grouped by semester / level',
        'primaryHref' => route('academic.subjects.create'),
        'primaryLabel' => 'Add subjects',
    ])

    @forelse ($groupedSubjects as $groupKey => $subjects)
        @php
            if ($groupKey === 'unassigned') {
                $sectionTitle = 'No semester / level';
            } else {
                $levelId = (int) str_replace('level:', '', $groupKey);
                $sectionTitle = $levels->get($levelId)?->name ?? ('Level #'.$levelId);
            }
        @endphp
        <x-lms.data-shell :title="$sectionTitle" class="mb-6">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-border text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="pb-3 pr-4">Name</th>
                        <th class="pb-3 pr-4">Code</th>
                        <th class="pb-3 pr-4">Sort</th>
                        <th class="pb-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border/80">
                    @foreach ($subjects as $subject)
                        <tr>
                            <td class="py-3 pr-4 font-medium">{{ $subject->name }}</td>
                            <td class="py-3 pr-4 text-ink-muted">{{ $subject->code ?? '—' }}</td>
                            <td class="py-3 pr-4">{{ $subject->sort_order }}</td>
                            <td class="py-3 text-right">
                                <a href="{{ route('academic.subjects.edit', $subject) }}" class="font-semibold text-accent">Edit</a>
                                <form method="post" action="{{ route('academic.subjects.destroy', $subject) }}" class="ml-3 inline" onsubmit="return confirm('Delete?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-red-700">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-lms.data-shell>
    @empty
        <x-lms.data-shell title="All subjects">
            <p class="py-8 text-center text-sm text-ink-muted">No subjects yet. <a href="{{ route('academic.subjects.create') }}" class="font-semibold text-accent">Add subjects</a></p>
        </x-lms.data-shell>
    @endforelse
@endsection
