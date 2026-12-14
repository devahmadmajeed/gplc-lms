@extends('layouts.app')

@section('title', $student->full_name.' — Fee ledger — '.config('app.name'))
@section('heading', 'Fee ledger')
@section('content')
    @include('lms.partials.flash-alerts')
    <div class="no-print mb-8 flex flex-wrap items-center justify-between gap-4">
        <a href="{{ route('students.index') }}" class="text-sm font-semibold text-accent hover:text-accent-hover">← Back to students</a>
        <a
            href="{{ route('students.fee-record.print', $student) }}"
            target="_blank"
            rel="noopener noreferrer"
            class="rounded-xl border border-border bg-surface px-4 py-2 text-sm font-semibold text-ink shadow-sm transition hover:bg-surface-muted"
        >
            Print ledger
        </a>
    </div>

    <article class="mx-auto max-w-5xl rounded-2xl border border-border bg-surface p-6 shadow-card sm:p-8">
        <header class="mb-10 border-b border-border pb-8">
            <div class="flex flex-col items-end text-right">
                <h1 class="text-xl font-bold text-ink sm:text-2xl">Fee ledger</h1>
                <dl class="mt-4 space-y-1 text-sm sm:text-base">
                    <dd class="font-semibold text-ink">{{ $student->full_name }}</dd>
                    <dd class="font-mono font-semibold text-ink">{{ \App\Support\StudentRoll::display($headerRoll ?? '') ?: '—' }}</dd>
                    <dd class="font-medium text-ink">{{ $headerSemester }}</dd>
                </dl>
            </div>
        </header>

        @if (! ($showSemesterWiseLedger ?? false) && ! $hasOrphanLedgerRows)
            <p class="rounded-xl border border-dashed border-border bg-surface-muted/30 px-4 py-12 text-center text-sm text-ink-muted">
                No fee charges or receipts recorded yet.
            </p>
        @else
            @foreach ($ledgerSections as $section)
                <section class="mb-14">
                    <h2 class="mb-1 text-base font-semibold text-ink">
                        {{ $section['label'] }}
                    </h2>
                    @if (! empty($section['class_line']))
                    @endif
                    @if (count($section['rows'] ?? []) > 0)
                        <div class="overflow-x-auto rounded-xl border-2 border-border shadow-sm">
                            @include('lms.students.partials.fee-ledger-table', [
                                'rows' => $section['rows'],
                                'forPrint' => false,
                                'showSectionTotals' => true,
                                'allowFundActions' => $allow_fund_charge_actions,
                                'student' => $student,
                            ])
                        </div>
                    @elseif (! empty($section['full_waiver_note']))
                        <p class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-8 text-center text-sm text-emerald-950">
                            {{ $section['full_waiver_note'] }}
                        </p>
                    @else
                        <p class="rounded-xl border border-dashed border-border bg-surface-muted/30 px-4 py-8 text-center text-sm text-ink-muted">
                            No charges or receipts recorded for this semester yet.
                        </p>
                    @endif
                </section>
            @endforeach
        @endif

        @if ($hasOrphanLedgerRows)
            <section class="mb-14 mt-14 border-t border-border pt-14">
                <h2 class="mb-4 text-base font-semibold text-ink">Other / not linked to a semester</h2>
                <div class="overflow-x-auto rounded-xl border-2 border-border shadow-sm">
                    @include('lms.students.partials.fee-ledger-table', [
                        'rows' => $orphanLedger,
                        'forPrint' => false,
                        'showSectionTotals' => true,
                        'allowFundActions' => $allow_fund_charge_actions,
                        'student' => $student,
                    ])
                </div>
            </section>
        @endif

        <footer class="mt-28 border-t border-border pt-14">
            <div class="flex w-full flex-wrap justify-between gap-8 lg:gap-10">
                <div class="fee-ledger-footer-card rounded-xl border border-border bg-surface p-4 shadow-sm sm:p-5">
                    <h3 class="fee-ledger-footer-title">Package details</h3>
                    <div class="overflow-x-auto rounded-lg border border-border/80">
                        @include('lms.students.partials.package-details-table')
                    </div>
                </div>
                <div class="fee-ledger-footer-card rounded-xl border border-border bg-gradient-to-br from-surface-muted/90 to-surface p-4 shadow-sm sm:p-5">
                    <h3 class="fee-ledger-footer-title">Summary</h3>
                    <div class="overflow-x-auto rounded-lg border border-border/80">
                        <table class="fee-ledger-footer-table w-full border-collapse">
                            <tbody>
                                <tr class="border-b border-border">
                                    <th>Total receivable</th>
                                    <td>@money($totals['charged'])</td>
                                </tr>
                                <tr class="border-b border-border">
                                    <th>Paid on charges</th>
                                    <td class="text-emerald-800">@money($totals['allocated_on_charges'])</td>
                                </tr>
                                <tr>
                                    <th>Outstanding</th>
                                    <td class="text-amber-950">@money($totals['outstanding'])</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </footer>
    </article>
@endsection
