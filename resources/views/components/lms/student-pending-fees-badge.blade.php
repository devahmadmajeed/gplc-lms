@props([
    'show' => false,
    'balance' => 0,
])
@if ($show && $balance > 0)
    <div
        x-data="studentFeeDueAlert()"
        x-show="open"
        x-cloak
        class="fixed right-4 top-20 z-[55] sm:right-6 sm:top-[4.5rem]"
    >
        <a
            href="{{ route('student.fee-ledger') }}"
            class="flex min-w-[16rem] items-center gap-4 rounded-lg bg-amber-500 px-6 py-4 text-white shadow-xl ring-2 ring-amber-300/70 transition hover:bg-amber-600 sm:min-w-[18rem]"
            title="View fee ledger"
        >
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-md bg-white/20">
                <x-icons name="banknotes" class="h-6 w-6 text-white" />
            </span>
            <span class="min-w-0">
                <span class="block text-xs font-bold uppercase tracking-wide text-amber-100">Pending fees</span>
                <span class="mt-0.5 block text-xl font-bold leading-tight">@money($balance)</span>
                <span class="mt-1 block text-xs font-medium text-amber-100">Tap to view fee ledger</span>
            </span>
        </a>
    </div>
@endif
