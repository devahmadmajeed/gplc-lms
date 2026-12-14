@php
    $activeChallanId = $activeChallanId ?? null;
    $search = $search ?? '';
@endphp

@if ($search !== '')
    <p class="mb-4 text-sm text-ink-muted">
        {{ $savedChallans->total() }} challan{{ $savedChallans->total() === 1 ? '' : 's' }} matching <strong class="text-ink">{{ $search }}</strong>
    </p>
@elseif ($savedChallans->total() > 0)
    <p class="mb-4 text-sm text-ink-muted">{{ $savedChallans->total() }} saved challan{{ $savedChallans->total() === 1 ? '' : 's' }}</p>
@endif

@if ($savedChallans->isEmpty())
    <p class="py-8 text-center text-sm text-ink-muted">
        @if ($search !== '')
            No challans found for <strong class="text-ink">{{ $search }}</strong>.
        @else
            No saved challans yet.
        @endif
    </p>
@else
    <div class="overflow-x-auto">
        <table class="w-full min-w-[720px] text-left text-sm">
            <thead>
                <tr class="border-b border-border text-xs font-semibold uppercase tracking-wider text-ink-muted">
                    <th class="pb-3 pr-4">Created</th>
                    <th class="pb-3 pr-4">Applicant</th>
                    <th class="pb-3 pr-4">Challan no.</th>
                    <th class="pb-3 pr-4">Due date</th>
                    <th class="pb-3 pr-4">Total</th>
                    <th class="pb-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="text-ink">
                @foreach ($savedChallans as $savedChallan)
                    <tr @class(['border-b border-border/80 last:border-0', 'bg-accent-soft/30' => $activeChallanId === $savedChallan->id])>
                        <td class="py-3 pr-4 text-ink-muted">{{ \App\Support\LmsDate::format($savedChallan->created_at) }}</td>
                        <td class="py-3 pr-4 font-medium">{{ $savedChallan->displayApplicantName() }}</td>
                        <td class="py-3 pr-4">{{ $savedChallan->challan_no }}</td>
                        <td class="py-3 pr-4 text-ink-muted">{{ \App\Support\LmsDate::format($savedChallan->due_on) }}</td>
                        <td class="py-3 pr-4 font-mono tabular-nums">@money((float) $savedChallan->total_amount)</td>
                        <td class="py-3 text-right whitespace-nowrap">
                            <a href="{{ route('interviews.challans.edit', $savedChallan) }}" class="font-semibold text-accent hover:text-accent-hover">Edit</a>
                            <span class="mx-1 text-ink-muted">·</span>
                            <a href="{{ route('interviews.challans.print', $savedChallan) }}" target="_blank" class="font-semibold text-accent hover:text-accent-hover">Print</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($savedChallans->hasPages())
        <div class="mt-4 border-t border-border pt-4">
            {{ $savedChallans->links() }}
        </div>
    @endif
@endif
