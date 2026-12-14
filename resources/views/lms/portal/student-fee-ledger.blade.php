@extends('layouts.app')
@section('title', 'Fee ledger — '.config('app.name'))
@section('heading', 'Fee ledger')
@section('container_class', 'max-w-5xl')
@section('content')
    @if (! $student)
        <x-lms.data-shell title="Account not ready">
            <p class="text-sm text-ink-muted">No student record is linked to your login. After the office connects your admission, your fee history will show here.</p>
        </x-lms.data-shell>
    @else
        <div class="no-print mb-6 flex flex-wrap items-center justify-between gap-4">
            <a href="{{ route('student.dashboard') }}" class="text-sm font-semibold text-accent hover:text-accent-hover">← Dashboard</a>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('student.challan') }}" class="text-sm font-semibold text-accent hover:text-accent-hover">Generate challan</a>
                <a href="{{ route('student.profile') }}" class="text-sm font-semibold text-ink-muted hover:text-accent">My profile</a>
            </div>
        </div>

        <article class="lms-fee-ledger rounded-2xl border border-border bg-surface p-4 shadow-card sm:p-8">
            <header class="mb-8 border-b border-border pb-6">
                <h1 class="text-xl font-bold text-ink sm:text-2xl">Your fee ledger</h1>
                <p class="mt-3 text-base text-ink">
                    <span class="font-semibold">{{ $student->full_name }}</span>
                    @if ($headerRoll ?? null)
                        <span class="text-ink-muted"> · Roll </span><span class="font-mono font-semibold">{{ \App\Support\StudentRoll::display($headerRoll) }}</span>
                    @endif
                </p>
            </header>

            @php
                $summaries = $semesterSummaries ?? [];
            @endphp

            @if ($summaries === [])
                <p class="rounded-xl border border-dashed border-border bg-surface-muted/30 px-4 py-12 text-center text-sm text-ink-muted">
                    No semester enrollments on file yet.
                </p>
            @else
                <div class="space-y-8">
                    @foreach ($summaries as $summary)
                        @include('lms.portal.partials.student-fee-ledger-summary-table', ['summary' => $summary])
                    @endforeach
                </div>
            @endif

            <footer class="mt-10 border-t border-border pt-8">
                <div class="grid gap-8 lg:grid-cols-2 lg:items-start lg:gap-10">
                    <div class="overflow-x-auto rounded-xl border border-border bg-surface shadow-sm">
                        <h3 class="border-b border-border bg-surface-muted/70 px-4 py-3 text-xs font-semibold uppercase tracking-wider text-ink-muted sm:px-5">Package details</h3>
                        @include('lms.students.partials.package-details-table', ['portal' => true])
                    </div>

                    @if (isset($totals))
                        <div class="overflow-hidden rounded-xl border border-border bg-gradient-to-br from-surface-muted/90 to-surface shadow-sm lg:ml-auto lg:w-full">
                            <h3 class="border-b border-border bg-surface-muted/70 px-4 py-3 text-xs font-semibold uppercase tracking-wider text-ink-muted sm:px-5 lg:text-right">Overall summary</h3>
                            <table class="w-full border-collapse text-sm">
                                <tbody>
                                    <tr class="border-b border-border/80">
                                        <th class="bg-surface-muted/30 px-4 py-3 text-left font-medium text-ink sm:px-5">Total receivable</th>
                                        <td class="px-4 py-3 text-right font-mono font-semibold tabular-nums text-ink sm:px-5">@money($totals['charged'])</td>
                                    </tr>
                                    <tr class="border-b border-border/80">
                                        <th class="bg-surface-muted/30 px-4 py-3 text-left font-medium text-ink sm:px-5">Total paid</th>
                                        <td class="px-4 py-3 text-right font-mono font-semibold tabular-nums text-emerald-800 sm:px-5">@money($totals['allocated_on_charges'])</td>
                                    </tr>
                                    <tr class="bg-amber-50/80">
                                        <th class="px-4 py-3.5 text-left font-semibold text-amber-950 sm:px-5">Outstanding balance</th>
                                        <td class="px-4 py-3.5 text-right font-mono text-base font-bold tabular-nums text-amber-950 sm:px-5">@money($totals['outstanding'])</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </footer>
        </article>
    @endif
@endsection
