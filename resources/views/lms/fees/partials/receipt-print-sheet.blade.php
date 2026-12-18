<div class="receipt-screen-wrap">
    <div class="receipt-screen-scale">
        <div class="receipt-page">
            <div class="receipt-sheet">
                <header class="receipt-header">
                    <div class="receipt-brand">
                        <img class="receipt-brand__crest" src="{{ $receipt['logoLeftUrl'] }}" alt="">
                        <div class="receipt-brand__text">
                            <p class="receipt-brand__name">
                                <span class="receipt-brand__lead">{{ $receipt['collegeNameLead'] }}</span>
                                <span class="receipt-brand__rest">{{ $receipt['collegeNameRest'] }}</span>
                            </p>
                            <p class="receipt-brand__subtitle">{{ $receipt['collegeSubtitle'] }}</p>
                        </div>
                        <img class="receipt-brand__partner" src="{{ $receipt['logoRightUrl'] }}" alt="">
                    </div>
                    <div class="receipt-rule" aria-hidden="true"></div>
                    <h1 class="receipt-title">Fee Receipt</h1>
                </header>

                <dl class="receipt-meta">
                    <div class="receipt-meta__row">
                        <div class="receipt-meta__item">
                            <dt>Received from</dt>
                            <dd>{{ $receipt['studentName'] }}</dd>
                        </div>
                        <div class="receipt-meta__item receipt-meta__item--right">
                            <dt>Receipt No.</dt>
                            <dd>{{ $receipt['receiptNo'] }}</dd>
                        </div>
                    </div>
                    <div class="receipt-meta__row">
                        <div class="receipt-meta__item">
                            <dt>Student ID</dt>
                            <dd>{{ $receipt['studentId'] }}</dd>
                        </div>
                        <div class="receipt-meta__item receipt-meta__item--right">
                            <dt>Date</dt>
                            <dd>{{ $receipt['paidOn'] }}</dd>
                        </div>
                    </div>
                    <div class="receipt-meta__row">
                        <div class="receipt-meta__item receipt-meta__item--wide">
                            <dt>Programme</dt>
                            <dd>{{ $receipt['programme'] }}</dd>
                        </div>
                    </div>
                </dl>

                @if ($receipt['collegeLines'] !== [] || $receipt['universityLines'] === [])
                    <section class="receipt-fees">
                        <h2>College Fees</h2>
                        <table>
                            <thead>
                                <tr>
                                    <th>Description</th>
                                    <th>Amount Due (PKR)</th>
                                    <th>Amount Paid (PKR)</th>
                                    <th>Outstanding (PKR)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($receipt['collegeLines'] as $line)
                                    <tr>
                                        <td>{{ $line['description'] }}</td>
                                        <td>{{ $line['due'] }}</td>
                                        <td>{{ $line['paid'] }}</td>
                                        <td @class(['is-outstanding' => $line['outstandingAmount'] > 0])>{{ $line['outstanding'] }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4">No line items.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if ($receipt['collegeLines'] !== [])
                                <tfoot>
                                    <tr>
                                        <td>Total</td>
                                        <td>{{ $receipt['collegeTotals']['due'] }}</td>
                                        <td>{{ $receipt['collegeTotals']['paid'] }}</td>
                                        <td @class(['is-outstanding' => $receipt['collegeTotals']['outstanding'] !== '0'])>{{ $receipt['collegeTotals']['outstanding'] }}</td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </section>
                @endif

                @if ($receipt['universityLines'] !== [])
                    <section class="receipt-fees">
                        <h2>{{ $receipt['universityHeading'] }}</h2>
                        <table>
                            <thead>
                                <tr>
                                    <th>Description</th>
                                    <th>Amount Due ({{ $receipt['universityCurrency'] }})</th>
                                    <th>Amount Paid ({{ $receipt['universityCurrency'] }})</th>
                                    <th>Outstanding ({{ $receipt['universityCurrency'] }})</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($receipt['universityLines'] as $line)
                                    <tr>
                                        <td>{{ $line['description'] }}</td>
                                        <td>{{ $line['due'] }}</td>
                                        <td>{{ $line['paid'] }}</td>
                                        <td @class(['is-outstanding' => $line['outstandingAmount'] > 0])>{{ $line['outstanding'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td>Total</td>
                                    <td>{{ $receipt['universityTotals']['due'] }}</td>
                                    <td>{{ $receipt['universityTotals']['paid'] }}</td>
                                    <td @class(['is-outstanding' => $receipt['universityTotals']['outstanding'] !== '0'])>{{ $receipt['universityTotals']['outstanding'] }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </section>
                @endif

                @if ($receipt['outstandingNote'])
                    <p class="receipt-outstanding-note">{{ $receipt['outstandingNote'] }}</p>
                @endif

                <p class="receipt-payment-line">
                    <span>Payment method:</span>
                    <strong>{{ $receipt['paymentMethod'] }}</strong>
                    @if ($receipt['reference'])
                        <span class="receipt-payment-line__ref">Reference:</span>
                        <strong>{{ $receipt['reference'] }}</strong>
                    @endif
                </p>

                <p class="receipt-thanks">Thank you for your payment. Please keep this receipt for your records.</p>

                @if ($receipt['voidLabel'])
                    <p class="receipt-void">{{ $receipt['voidLabel'] }}</p>
                @endif

                <p class="receipt-office">Accounts Office</p>

                <footer class="receipt-footer">
                    <div class="receipt-rule" aria-hidden="true"></div>
                    <div class="receipt-footer__row">
                        <div>
                            <p class="receipt-footer__name">{{ $receipt['footerName'] }} <span>|</span> {{ $receipt['footerTagline'] }}</p>
                            <p class="receipt-footer__address">{{ $receipt['footerAddress'] }}</p>
                        </div>
                        <div class="receipt-footer__contact">
                            <p class="receipt-footer__phone">{{ $receipt['footerPhone'] }}</p>
                            <p class="receipt-footer__email">{{ $receipt['footerEmail'] }}</p>
                        </div>
                    </div>
                </footer>
            </div>
        </div>
    </div>
</div>
