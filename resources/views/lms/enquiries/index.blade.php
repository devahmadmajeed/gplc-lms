@extends('layouts.app')

@section('title', 'Enquiries — '.config('app.name'))
@section('heading', 'Enquiries')
@section('content')
    @include('lms.partials.toolbar', [
        'title' => 'Admission enquiries',
        'primaryHref' => route('enquiries.create'),
        'primaryLabel' => 'New enquiry',
    ])

    @if (session('status'))
        <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <x-lms.data-shell title="All enquiries">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-ink-muted">Manage admission leads. To conduct interviews, use <a href="{{ route('interviews.index') }}" class="font-semibold text-accent hover:text-accent-hover">Interviews</a>.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[960px] text-left text-sm">
                <thead>
                    <tr class="border-b border-border text-xs font-semibold uppercase tracking-wider text-ink-muted">
                        <th class="pb-3 pr-4">App. no.</th>
                        <th class="pb-3 pr-4">Child / applicant</th>
                        <th class="pb-3 pr-4">Father</th>
                        <th class="pb-3 pr-4">DOB</th>
                        <th class="pb-3 pr-4">Mobile</th>
                        <th class="pb-3 pr-4">Email</th>
                        <th class="pb-3 pr-4">Notes</th>
                        <th class="pb-3 pr-4">Status</th>
                        <th class="pb-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="text-ink">
                    @forelse ($enquiries as $enquiry)
                        <tr class="border-b border-border/80 last:border-0">
                            <td class="py-3 pr-4 font-mono font-medium">{{ $enquiry->application_number ?: '—' }}</td>
                            <td class="py-3 pr-4 font-medium">{{ $enquiry->child_name }}</td>
                            <td class="py-3 pr-4 text-ink-muted">{{ $enquiry->father_name ?: '—' }}</td>
                            <td class="py-3 pr-4 text-ink-muted">{{ $enquiry->date_of_birth?->displayDate() ?? '—' }}</td>
                            <td class="py-3 pr-4 font-mono text-ink-muted">{{ $enquiry->mobile ?? '—' }}</td>
                            <td class="py-3 pr-4 text-ink-muted">{{ $enquiry->email ?? '—' }}</td>
                            <td class="max-w-[16rem] py-3 pr-4 whitespace-pre-wrap text-ink-muted">{{ $enquiry->notes ?: '—' }}</td>
                            <td class="py-3 pr-4">
                                <form method="post" action="{{ route('enquiries.update', $enquiry) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select
                                        name="status"
                                        class="max-w-[11rem] rounded-lg border border-border bg-surface px-2 py-1.5 text-xs font-medium outline-none focus:border-accent focus:ring-1 focus:ring-accent/20"
                                        onchange="this.form.requestSubmit()"
                                    >
                                        @foreach (\App\Models\Enquiry::statusLabels() as $value => $label)
                                            <option value="{{ $value }}" @selected($enquiry->status === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <noscript>
                                        <button type="submit" class="text-xs font-semibold text-accent">Save</button>
                                    </noscript>
                                </form>
                            </td>
                            <td class="py-3 text-right whitespace-nowrap">
                                @include('lms.enquiries.partials.applicant-actions', ['enquiry' => $enquiry])
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center text-sm text-ink-muted">
                                No enquiries yet. Use <strong class="text-ink">New enquiry</strong> to add a lead.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($enquiries->hasPages())
            <div class="mt-4 border-t border-border pt-4">
                {{ $enquiries->links() }}
            </div>
        @endif
    </x-lms.data-shell>

    @include('lms.enquiries.partials.offer-letter-modal')
@endsection
