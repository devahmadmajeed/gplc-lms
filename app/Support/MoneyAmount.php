<?php

namespace App\Support;

/**
 * Integer-cent money helpers. All amounts are whole rupees (no paisa/decimals).
 */
final class MoneyAmount
{
    public static function centsToDecimal(int $cents): string
    {
        $whole = self::roundToWholeRupeesCents($cents);

        return (string) intdiv($whole, 100);
    }

    /**
     * Parse user or stored input into integer cents (whole rupees only). Commas and spaces are stripped. Rejects negatives.
     *
     * @return int|null null when empty/invalid
     */
    public static function parseToCents(string|int|float|null $raw): ?int
    {
        if ($raw === null) {
            return null;
        }
        if (is_int($raw)) {
            if ($raw < 0) {
                return null;
            }

            return $raw * 100;
        }
        if (is_float($raw)) {
            if (! is_finite($raw) || $raw < 0) {
                return null;
            }

            return self::roundToWholeRupeesCents((int) round($raw * 100));
        }
        $s = trim(str_replace([',', ' ', "\u{00A0}"], '', (string) $raw));
        if ($s === '') {
            return null;
        }
        if (str_starts_with($s, '-')) {
            return null;
        }
        if (! preg_match('/^(?:\d+)(?:\.\d*)?$/', $s)) {
            return null;
        }
        $cents = null;
        if (extension_loaded('bcmath')) {
            $s2 = bcadd($s, '0', 2);
            $cents = (int) bcmul($s2, '100', 0);
        } else {
            $cents = self::parseToCentsWithoutBc($s);
        }

        return self::roundToWholeRupeesCents($cents);
    }

    private static function parseToCentsWithoutBc(string $s): int
    {
        $parts = explode('.', $s, 2);
        $whole = $parts[0] === '' ? '0' : $parts[0];
        if (! ctype_digit($whole)) {
            return (int) round((float) $s * 100);
        }
        $w = (int) $whole;
        $frac = $parts[1] ?? '';
        if (strlen($frac) <= 2) {
            $minor = (int) substr(($frac.'00'), 0, 2);

            return $w * 100 + $minor;
        }
        $d0 = (int) ($frac[0] ?? 0);
        $d1 = (int) ($frac[1] ?? 0);
        $d2 = (int) ($frac[2] ?? 0);
        $minor = $d0 * 10 + $d1;
        if ($d2 >= 5) {
            $minor++;
        }
        $wAdj = $w;
        if ($minor >= 100) {
            $minor -= 100;
            $wAdj++;
        }

        return $wAdj * 100 + $minor;
    }

    /**
     * @param  array<int, int|null>  $installmentCents
     */
    public static function installmentSumCents(array $installmentCents): int
    {
        $sum = 0;
        foreach ($installmentCents as $c) {
            if ($c === null) {
                continue;
            }
            $sum += $c;
        }

        return $sum;
    }

    /**
     * Split a whole-rupee total evenly into $parts amounts (each a multiple of 100 cents).
     * Remainder rupees go to the last part(s), e.g. 61,250 ÷ 3 → 20,416 + 20,417 + 20,417.
     *
     * @return list<int>
     */
    public static function splitWholeRupees(int $totalCents, int $parts): array
    {
        $totalCents = self::roundToWholeRupeesCents(max(0, $totalCents));
        if ($parts <= 0) {
            return [];
        }
        if ($parts === 1) {
            return [$totalCents];
        }

        $totalRupees = intdiv($totalCents, 100);
        $base = intdiv($totalRupees, $parts);
        $rem = $totalRupees - $base * $parts;
        $out = [];
        for ($i = 0; $i < $parts; $i++) {
            $rupees = $base + ($i >= $parts - $rem ? 1 : 0);
            $out[] = $rupees * 100;
        }

        return $out;
    }

    /**
     * UI format: whole rupees (no decimals), comma thousands separator.
     * Example: 24083.78 → "24,084"
     */
    public static function formatMoneyDisplay(float|string|int|null $amount): string
    {
        if ($amount === null || $amount === '') {
            return '0';
        }
        $cents = self::parseToCents($amount);
        if ($cents === null) {
            return '0';
        }

        return number_format(intdiv($cents, 100), 0, '.', ',');
    }

    /** Whole rupees for challans and other integer-only money surfaces (rounds, never truncates). */
    public static function wholeRupees(float|string|int|null $amount): int
    {
        $formatted = self::formatMoneyInput($amount);

        return $formatted === '' ? 0 : (int) $formatted;
    }

    /**
     * Input field value: whole rupees only, no commas or decimals.
     */
    public static function formatMoneyInput(float|string|int|null $amount): string
    {
        if ($amount === null || $amount === '') {
            return '';
        }
        $cents = self::parseToCents($amount);
        if ($cents === null) {
            return '';
        }

        return (string) intdiv($cents, 100);
    }

    /**
     * Admission wizard / installment line: preserve up to 2 decimal places (paisa).
     */
    public static function formatDecimalMoney(float|string|int|null $amount): string
    {
        if ($amount === null || $amount === '') {
            return '';
        }
        if (is_string($amount)) {
            $clean = str_replace([',', ' ', "\u{00A0}"], '', trim($amount));
            if ($clean === '' || ! is_numeric($clean)) {
                return '';
            }
            $amount = (float) $clean;
        }
        if (! is_finite((float) $amount) || (float) $amount < 0) {
            return '';
        }

        return number_format(round((float) $amount, 2), 2, '.', '');
    }

    /**
     * Cents to decimal string for admission installments (2 decimal places).
     */
    public static function centsToDecimalMoney(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    /**
     * Concession as a whole percent of list/gross fee, or null when not applicable.
     */
    public static function concessionPercent(?float $gross, ?float $concession): ?int
    {
        if ($gross === null || $concession === null || $gross <= 0 || $concession <= 0) {
            return null;
        }

        return min(100, (int) round($concession / $gross * 100));
    }

    /**
     * Ledger/package concession line: amount and percent when gross is known.
     */
    public static function formatConcessionDisplay(?float $concession, ?float $gross): string
    {
        if ($concession === null || $concession <= 0) {
            return '—';
        }

        $amount = self::formatMoneyDisplay($concession);
        $pct = self::concessionPercent($gross, $concession);
        if ($pct === null) {
            return $amount;
        }

        return $amount.' ('.$pct.'%)';
    }

    public static function roundToWholeRupeesCents(int $cents): int
    {
        if ($cents <= 0) {
            return 0;
        }

        return (int) (round($cents / 100) * 100);
    }
}
