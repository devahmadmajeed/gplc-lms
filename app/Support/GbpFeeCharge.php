<?php

namespace App\Support;

use App\Models\FeeCharge;
use Illuminate\Support\Collection;

/**
 * Main semester fees are stored in GBP. Secondary funds and fines stay in PKR.
 */
final class GbpFeeCharge
{
    public static function matches(?FeeCharge $charge): bool
    {
        if ($charge === null) {
            return false;
        }

        $currency = strtolower(trim((string) ($charge->currency ?? '')));
        if ($currency === 'gbp') {
            return true;
        }
        if ($currency === 'pkr') {
            return false;
        }

        return $charge->isSemesterTuition();
    }

    public static function formatGbp(float|string|int|null $amount): string
    {
        return 'GBP '.MoneyAmount::formatMoneyDisplay($amount);
    }

    public static function formatGbpExact(float|string|int|null $amount): string
    {
        $value = round((float) $amount, 2);
        if (abs($value - round($value)) < 0.001) {
            return self::formatGbp($value);
        }

        return 'GBP '.number_format($value, 2, '.', ',');
    }

    public static function formatPkr(float|string|int|null $amount): string
    {
        return 'PKR '.MoneyAmount::formatMoneyDisplay($amount);
    }

    public static function nativeCurrency(?FeeCharge $charge): string
    {
        return self::matches($charge) ? 'gbp' : 'pkr';
    }

    /**
     * @return array{gbp: string, pkr: string, native: string}
     */
    public static function dualLabels(?FeeCharge $charge, float|string|int|null $amount, ?float $rate = null): array
    {
        $native = self::nativeCurrency($charge);
        $whole = MoneyAmount::wholeRupees($amount);

        if ($native === 'gbp') {
            return [
                'gbp' => self::formatGbp($whole),
                'pkr' => $rate !== null && $rate > 0 ? self::formatPkr(self::pkrFromGbp($whole, $rate)) : 'PKR —',
                'native' => 'gbp',
            ];
        }

        return [
            'gbp' => $rate !== null && $rate > 0 ? self::formatGbpExact(self::gbpFromPkr($whole, $rate)) : 'GBP —',
            'pkr' => self::formatPkr($whole),
            'native' => 'pkr',
        ];
    }

    public static function formatChargeAmount(?FeeCharge $charge, float|string|int|null $amount, ?float $rate = null): string
    {
        $labels = self::dualLabels($charge, $amount, $rate);

        return $labels['gbp'].' / '.$labels['pkr'];
    }

    public static function parseRate(mixed $raw): ?float
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (is_string($raw)) {
            $raw = str_replace([',', ' ', "\u{00A0}"], '', trim($raw));
        }

        if (! is_numeric($raw)) {
            return null;
        }

        $rate = round((float) $raw, 4);
        if (! is_finite($rate) || $rate <= 0 || $rate > 999999) {
            return null;
        }

        return $rate;
    }

    public static function formatRate(float|string|int|null $rate): string
    {
        $parsed = self::parseRate($rate);
        if ($parsed === null) {
            return '';
        }

        $formatted = rtrim(rtrim(number_format($parsed, 4, '.', ''), '0'), '.');

        return $formatted === '' ? '0' : $formatted;
    }

    public static function pkrFromGbp(float|string|int|null $gbpAmount, float $rate): int
    {
        $gbp = MoneyAmount::wholeRupees($gbpAmount);
        if ($gbp < 1 || $rate <= 0) {
            return 0;
        }

        return MoneyAmount::wholeRupees($gbp * $rate);
    }

    public static function gbpFromPkr(float|string|int|null $pkrAmount, float $rate): float
    {
        $pkr = MoneyAmount::wholeRupees($pkrAmount);
        if ($pkr < 1 || $rate <= 0) {
            return 0.0;
        }

        return round($pkr / $rate, 2);
    }

    /**
     * @param  Collection<int, FeeCharge>  $charges
     * @return array{gbp: int, pkr: int}
     */
    public static function outstandingTotals(Collection $charges): array
    {
        $gbp = 0;
        $pkr = 0;

        foreach ($charges as $charge) {
            $outstanding = max(0, MoneyAmount::wholeRupees((float) $charge->amount - (float) $charge->paid_amount));
            if (self::matches($charge)) {
                $gbp += $outstanding;
            } else {
                $pkr += $outstanding;
            }
        }

        return [
            'gbp' => $gbp,
            'pkr' => $pkr,
        ];
    }

    /**
     * @param  Collection<int, FeeCharge>  $charges
     */
    public static function collectionHasGbp(Collection $charges): bool
    {
        return $charges->contains(fn (FeeCharge $charge): bool => self::matches($charge));
    }
}
