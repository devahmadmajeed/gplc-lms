<div class="receipt-screen-wrap">
    <div class="receipt-screen-scale">
        <div class="receipt-page">
            <div class="receipt-sheet">
                <div class="receipt-watermark" style="background-image: url('{{ $receipt['watermarkUrl'] }}');" aria-hidden="true"></div>

                @if ($receipt['isVoided'])
                    <div class="receipt-ribbon" aria-hidden="true">
                        <span>{{ $receipt['paidRibbon'] }}</span>
                    </div>
                @else
                    <img class="receipt-ribbon-image" src="{{ $receipt['paidRibbonUrl'] }}" alt="">
                @endif

                <header class="receipt-header">
                    <div class="receipt-brand">
                        <img class="receipt-brand__crest" src="{{ $receipt['logoLeftUrl'] }}" alt="">
                        <div class="receipt-brand__text">
                            <p class="receipt-brand__name">{{ $receipt['collegeName'] }}</p>
                            <p class="receipt-brand__subtitle">{{ $receipt['collegeSubtitle'] }}</p>
                        </div>
                    </div>
                    <div class="receipt-office">
                        <p class="receipt-office__title">{{ $receipt['officeTitle'] }}</p>
                        <p>{{ $receipt['officeAddressLine1'] }}</p>
                        <p>{{ $receipt['officeAddressLine2'] }}</p>
                        <p>T. {{ $receipt['officePhone'] }}</p>
                        <p>E. {{ $receipt['officeEmail'] }}</p>
                    </div>
                </header>

                <h1 class="receipt-title">RECEIPT</h1>

                <div class="receipt-meta">
                    <p><span>Receipt No.:</span> {{ $receipt['receiptNo'] }}</p>
                    <p><span>Date:</span> {{ $receipt['paidOn'] }}</p>
                </div>

                <div class="receipt-amount">
                    <span>AMOUNT</span>
                    <strong>
                        @if (! empty($receipt['gbpAmountLabel']))
                            <span class="receipt-amount__line">{{ $receipt['gbpAmountLabel'] }}</span>
                            <span class="receipt-amount__line">{{ $receipt['amountLabel'] }}</span>
                            @if (! empty($receipt['gbpRateLabel']))
                                <span class="receipt-amount__rate">{{ $receipt['gbpRateLabel'] }}</span>
                            @endif
                        @else
                            {{ $receipt['amountLabel'] }}
                        @endif
                    </strong>
                </div>

                <table class="receipt-details">
                    <tbody>
                        <tr>
                            <th>RECEIVED FROM</th>
                            <td>{{ $receipt['studentName'] }}</td>
                        </tr>
                        <tr>
                            <th>APPLICATION ID / ROLL NO.</th>
                            <td>{{ $receipt['studentId'] }}</td>
                        </tr>
                        <tr>
                            <th>DESCRIPTION</th>
                            <td>
                                <p>{{ $receipt['descriptionPrimary'] }}</p>
                                <p>{{ $receipt['descriptionSecondary'] }}</p>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div class="receipt-pending-row">
                    <div class="receipt-pending">
                        <p>Pending Installments</p>
                        <p>{{ $receipt['pendingInstallmentsLabel'] }}</p>
                    </div>
                    <div class="receipt-stamp">
                        <img src="{{ $receipt['stampUrl'] }}" alt="">
                    </div>
                </div>

                @if ($receipt['voidLabel'])
                    <p class="receipt-void">{{ $receipt['voidLabel'] }}</p>
                @endif

                <p class="receipt-disclaimer">
                    {{ $receipt['disclaimer'] }}
                    <a href="{{ $receipt['websiteUrl'] }}">{{ $receipt['websiteLabel'] }}</a>
                </p>
            </div>
        </div>
    </div>
</div>
