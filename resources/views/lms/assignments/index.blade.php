@extends('layouts.app')
@section('title', 'Assignments — '.config('app.name'))
@section('heading', 'Assignments')
@section('container_class', 'max-w-[95rem] min-w-0')
@section('content')
    <div class="lms-assignments-index-page min-w-0 max-w-full">
    @include('lms.partials.flash-alerts')
    @include('lms.partials.toolbar', ['title' => 'All assignments', 'primaryHref' => staff_route('assignments.create'), 'primaryLabel' => 'New assignment', 'secondaryHref' => staff_route('assignments.tracking'), 'secondaryLabel' => 'Tracking'])
    <x-lms.data-shell title="List" class="lms-assignments-index-shell min-w-0" :flushTable="true">
        <div class="lms-table-scroll">
            <table class="lms-table-fit lms-assignments-index-table w-full max-w-full text-left text-sm">
                <thead class="border-b border-border text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                        <th class="px-4 py-3 pr-2 lms-col-assignment-title">Title</th>
                        <th class="px-4 py-3 pr-4">Batch</th>
                        <th class="px-4 py-3 pr-4">Subject</th>
                        <th class="px-4 py-3 pr-4 lms-col-list-due text-center">Due</th>
                        <th class="px-4 py-3 lms-col-actions-stacked text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border/80">
                    @forelse ($assignments as $a)
                        <tr>
                            <td class="px-4 py-3 pr-2 font-medium lms-col-assignment-title">
                                <span class="lms-cell-truncate" title="{{ $a->title }}">{{ $a->title }}</span>
                            </td>
                            <td class="px-4 py-3 pr-4 text-ink-muted">{{ $a->batch?->displayLabel() ?? '—' }}</td>
                            <td class="px-4 py-3 pr-4 text-ink-muted">{{ $a->subject->name ?? '—' }}</td>
                            <td class="lms-col-list-due px-4 py-3 pr-4 tabular-nums">
                                @if ($a->due_at)
                                    @php $dueAt = $a->due_at->timezone(\App\Support\LmsDueDate::timezone()); @endphp
                                    <div class="lms-due-two-line">
                                        <span>{{ $dueAt->format('d M Y') }}</span>
                                        <time>{{ $dueAt->format('h:i A') }}</time>
                                    </div>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3 lms-col-actions-stacked">
                                <div class="flex flex-wrap items-center justify-end gap-1.5">
                                    <x-lms.icon-action-stacked compact icon="check-circle" label="Check" variant="success" :href="staff_route('assignments.roster', $a)" />
                                    <x-lms.icon-action-stacked compact icon="cog" label="Edit" variant="warning" :href="staff_route('assignments.edit', $a)" />
                                    @if ($a->pdf_path)
                                        <x-lms.icon-action-stacked compact icon="document-text" label="File" variant="info" :href="\App\Support\StoredPublicPath::url($a->pdf_path)" target="_blank" rel="noopener" />
                                    @else
                                        <x-lms.icon-action-stacked compact icon="document-text" label="File" variant="info" disabled />
                                    @endif
                                    <form method="post" action="{{ staff_route('assignments.destroy', $a) }}" class="inline shrink-0" onsubmit="return confirm('Delete this assignment?');">
                                        @csrf @method('DELETE')
                                        <x-lms.icon-action-stacked compact type="submit" icon="trash" label="Delete" variant="danger" />
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-ink-muted">No assignments.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4 px-4 sm:px-5">{{ $assignments->links() }}</div>
    </x-lms.data-shell>
    </div>
@endsection
