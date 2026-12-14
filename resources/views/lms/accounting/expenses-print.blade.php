<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Support\PageTitle::format('Expense Report '.$month_label) }}</title>
    @include('partials.poppins-font')
    @include('lms.accounting.partials.expense-report-print-styles')
</head>
<body class="expense-report-print">
    @php
        $money = fn ($amount) => \App\Support\MoneyAmount::formatMoneyDisplay($amount);
        $net = $collection_total - $grand_total;
        $rowsPerDetailPage = 22;

        $detailRows = [];
        $serial = 1;
        foreach ($expenses as $expense) {
            $detailRows[] = [
                'sr' => $serial++,
                'date' => $expense->expense_date->format(config('lms.date_display', 'd M Y')),
                'name' => $expense->name,
                'category' => $expense->category?->name ?? '—',
                'amount' => (float) $expense->amount,
            ];
        }

        $detailPages = $detailRows !== []
            ? array_chunk($detailRows, $rowsPerDetailPage)
            : [[]];

        $totalPages = 1 + count($detailPages);
        $currentPage = 0;
    @endphp

    <div class="no-print">
        <a href="{{ route('accounting.expenses', ['month' => $monthInput]) }}">← Back</a>
        <button type="button" class="btn-primary" onclick="window.print()">Print report</button>
    </div>

    {{-- Page 1 --}}
    @php $currentPage++; @endphp
    <div class="sheet-page">
        @include('lms.accounting.partials.expense-report-print-header', ['subtitle' => 'Overview'])

        <div class="kpi-grid">
            <div class="kpi-card kpi-card--success">
                <div class="kpi-card__label">Collection</div>
                <div class="kpi-card__value">Rs. {{ $money($collection_total) }}</div>
                <div class="kpi-card__hint">Fee received</div>
            </div>
            <div class="kpi-card kpi-card--danger">
                <div class="kpi-card__label">Expenses</div>
                <div class="kpi-card__value">Rs. {{ $money($grand_total) }}</div>
                <div class="kpi-card__hint">{{ $expenses->count() }} {{ Str::plural('entry', $expenses->count()) }}</div>
            </div>
            <div @class(['kpi-card', 'kpi-card--success' => $net >= 0, 'kpi-card--danger' => $net < 0])>
                <div class="kpi-card__label">Net balance</div>
                <div class="kpi-card__value">Rs. {{ $money(abs($net)) }}</div>
                <div class="kpi-card__hint">{{ $net >= 0 ? 'Surplus' : 'Deficit' }}</div>
            </div>
            <div class="kpi-card kpi-card--accent">
                <div class="kpi-card__label">Categories</div>
                <div class="kpi-card__value">{{ $category_totals->count() }}</div>
                <div class="kpi-card__hint">Active groups</div>
            </div>
        </div>

        <div class="report-section">
            <div class="report-section__head">
                <h2 class="report-section__title">Category breakdown</h2>
                <span class="report-section__note">{{ $month_label }}</span>
            </div>
            <div class="report-card">
                <table class="report">
                    <thead>
                        <tr>
                            <th class="center" style="width:10%">#</th>
                            <th style="width:55%">Category</th>
                            <th class="num" style="width:35%">Amount (Rs.)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($category_totals as $index => $row)
                            <tr>
                                <td class="center">{{ $index + 1 }}</td>
                                <td>{{ $row['category_name'] }}</td>
                                <td class="num">{{ $money($row['total']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="center">No expenses recorded this month.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($category_totals->isNotEmpty())
                        <tfoot>
                            <tr>
                                <td class="center">—</td>
                                <td>Category total</td>
                                <td class="num">{{ $money($category_sum) }}</td>
                            </tr>
                            <tr class="total-row">
                                <td class="center">—</td>
                                <td>Grand total</td>
                                <td class="num">{{ $money($grand_total) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            @if ($category_totals->isNotEmpty())
                <span @class(['verify-pill', $categories_match_grand_total ? 'verify-pill--ok' : 'verify-pill--bad'])>
                    @if ($categories_match_grand_total)
                        ✓ Category total verified against grand total
                    @else
                        ✗ Mismatch: Rs. {{ $money($category_sum) }} vs Rs. {{ $money($grand_total) }}
                    @endif
                </span>
            @endif
        </div>

        <div class="report-section">
            <div class="report-section__head">
                <h2 class="report-section__title">Key personnel</h2>
                <span class="report-section__note">Separate totals</span>
            </div>
            <div class="report-card">
                <table class="report">
                    <thead>
                        <tr>
                            <th class="center" style="width:10%">#</th>
                            <th style="width:55%">Person</th>
                            <th class="num" style="width:35%">Total (Rs.)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="center">1</td>
                            <td>Sir Saleem Shaheen</td>
                            <td class="num">{{ $money($person_totals['saleem'] ?? 0) }}</td>
                        </tr>
                        <tr>
                            <td class="center">2</td>
                            <td>Muhammad Adeel</td>
                            <td class="num">{{ $money($person_totals['adeel'] ?? 0) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="page-foot">
            <span class="page-foot__brand">{{ $instituteDisplayName ?? config('app.name') }}</span>
            <span>Page {{ $currentPage }} / {{ $totalPages }}</span>
        </div>
    </div>

    {{-- Detail pages --}}
    @foreach ($detailPages as $pageIndex => $pageRows)
        @php $currentPage++; @endphp
        <div class="sheet-page">
            @include('lms.accounting.partials.expense-report-print-header', ['subtitle' => 'Expense ledger'])

            <div class="report-section">
                <div class="report-section__head">
                    <h2 class="report-section__title">Daily expenses</h2>
                    @if (count($detailPages) > 1)
                        <span class="report-section__note">Part {{ $pageIndex + 1 }} of {{ count($detailPages) }}</span>
                    @endif
                </div>
                <div class="report-card">
                    <table class="report">
                        <thead>
                            <tr>
                                <th class="center" style="width:7%">#</th>
                                <th class="center" style="width:15%">Date</th>
                                <th style="width:38%">Expense</th>
                                <th style="width:22%">Category</th>
                                <th class="num" style="width:18%">Rs.</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($pageRows as $row)
                                <tr>
                                    <td class="center">{{ $row['sr'] }}</td>
                                    <td class="center">{{ $row['date'] }}</td>
                                    <td>{{ $row['name'] }}</td>
                                    <td>{{ $row['category'] }}</td>
                                    <td class="num">{{ $money($row['amount']) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="center">No expense entries this month.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($pageIndex === count($detailPages) - 1 && $detailRows !== [])
                            <tfoot>
                                <tr class="total-row">
                                    <td colspan="4">Grand total</td>
                                    <td class="num">{{ $money($grand_total) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>

            <div class="page-foot">
                <span class="page-foot__brand">{{ $instituteDisplayName ?? config('app.name') }}</span>
                <span>Page {{ $currentPage }} / {{ $totalPages }}</span>
            </div>
            @if ($pageIndex === count($detailPages) - 1)
                <p class="page-footer">
                    Generated {{ now()->format(config('lms.datetime_display', 'd M Y H:i')) }} ·
                    {{ $instituteDisplayName ?? config('app.name') }} · Expense report {{ $month_label }}
                </p>
            @endif
        </div>
    @endforeach
</body>
</html>
