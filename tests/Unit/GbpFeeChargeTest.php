<?php

use App\Models\FeeCharge;
use App\Support\GbpFeeCharge;

test('main semester fees are treated as pounds', function () {
    $installment = new FeeCharge([
        'title' => 'Semester tuition – Semester installment 1',
        'source' => 'semester_installment',
        'currency' => 'gbp',
    ]);
    $library = new FeeCharge([
        'title' => 'Library fund',
        'source' => 'fund',
        'fee_fund_id' => 1,
        'currency' => 'pkr',
    ]);

    expect(GbpFeeCharge::matches($installment))->toBeTrue()
        ->and(GbpFeeCharge::matches($library))->toBeFalse()
        ->and(GbpFeeCharge::nativeCurrency($installment))->toBe('gbp')
        ->and(GbpFeeCharge::nativeCurrency($library))->toBe('pkr');
});

test('secondary funds stay in pkr even when named as a university fee', function () {
    $charge = new FeeCharge([
        'title' => 'University of Wolverhampton Fee',
        'source' => 'fund',
        'fee_fund_id' => 1,
        'currency' => 'pkr',
    ]);

    expect(GbpFeeCharge::matches($charge))->toBeFalse();
});

test('dual labels show both currencies for main and secondary fees', function () {
    $tuition = new FeeCharge([
        'title' => 'Semester tuition',
        'source' => 'semester_installment',
        'currency' => 'gbp',
    ]);
    $library = new FeeCharge([
        'title' => 'Library fund',
        'source' => 'fund',
        'currency' => 'pkr',
    ]);

    expect(GbpFeeCharge::formatChargeAmount($tuition, 1500, 360))->toBe('GBP 1,500 / PKR 540,000')
        ->and(GbpFeeCharge::formatChargeAmount($library, 500, 360))->toBe('GBP 1.39 / PKR 500');
});

test('pounds convert to whole pkr using the entered rate', function () {
    expect(GbpFeeCharge::pkrFromGbp(1500, 360))->toBe(540000)
        ->and(GbpFeeCharge::pkrFromGbp(1500, 362.5))->toBe(543750)
        ->and(GbpFeeCharge::parseRate('360.25'))->toBe(360.25)
        ->and(GbpFeeCharge::formatRate(360.2500))->toBe('360.25')
        ->and(GbpFeeCharge::formatGbp(1500))->toBe('GBP 1,500')
        ->and(GbpFeeCharge::gbpFromPkr(500, 360))->toBe(1.39)
        ->and(GbpFeeCharge::formatGbpExact(1.39))->toBe('GBP 1.39');
});
