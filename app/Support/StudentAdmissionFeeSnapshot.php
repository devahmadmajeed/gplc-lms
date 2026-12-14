<?php

namespace App\Support;

use App\Models\FeeFund;

/**
 * Normalizes wizard "funds" + splits tuition into three installments (same cents logic as resources/js/app.js installmentList).
 */
final class StudentAdmissionFeeSnapshot
{
    /**
     * @param  array<int, array<string, mixed>>|null  $fundRows
     * @return array<int, array{fee_fund_id: ?int, label: string, amount: string}>|null
     */
    public static function normalizeFundRows(?array $fundRows): ?array
    {
        if (! is_array($fundRows)) {
            return null;
        }

        $out = [];
        foreach ($fundRows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $fundIdRaw = $row['fee_fund_id'] ?? null;
            $fundId = is_numeric($fundIdRaw) ? (int) $fundIdRaw : 0;
            $label = trim((string) ($row['label'] ?? ''));
            if ($fundId > 0 && $label === '') {
                $ff = FeeFund::query()->find($fundId);
                if ($ff !== null) {
                    $label = trim((string) $ff->name) ?: 'Semester fund';
                }
            }
            $rawAmount = $row['amount'] ?? '';
            $amountStr = is_numeric($rawAmount) ? (string) $rawAmount : trim((string) $rawAmount);
            if ($fundId <= 0 && $label === '' && $amountStr === '') {
                continue;
            }
            $out[] = [
                'fee_fund_id' => $fundId > 0 ? $fundId : null,
                'label' => $label !== '' ? $label : 'Semester fund',
                'amount' => $amountStr !== '' ? $amountStr : '0',
            ];
        }

        return count($out) > 0 ? $out : null;
    }

    /**
     * Three zero-amount installment lines for a full (100%) fee waiver — keeps semester tuition visible on the ledger.
     *
     * @return array<int, array{label: string, due: string, amount: string}>
     */
    public static function fullWaiverInstallmentParts(): array
    {
        return [
            ['label' => 'Semester installment 1', 'due' => 'Calendar TBD', 'amount' => '0'],
            ['label' => 'Semester installment 2', 'due' => 'Calendar TBD', 'amount' => '0'],
            ['label' => 'Semester installment 3', 'due' => 'Calendar TBD', 'amount' => '0'],
        ];
    }

    /**
     * @return array<int, array{label: string, due: string, amount: string}>|null
     */
    public static function splitInstallmentsThreeWayFromCents(int $totalCents): ?array
    {
        if ($totalCents <= 0) {
            return null;
        }

        if ($totalCents % 100 === 0) {
            return self::splitInstallmentsThreeWayWholeRupeesFromCents($totalCents);
        }

        $base = intdiv($totalCents, 3);
        $remainder = $totalCents - $base * 3;
        $labels = ['Semester installment 1', 'Semester installment 2', 'Semester installment 3'];
        $rows = [];
        for ($i = 0; $i < 3; $i++) {
            $partCents = $base + ($i < $remainder ? 1 : 0);
            $rows[] = [
                'label' => $labels[$i],
                'due' => 'Calendar TBD',
                'amount' => MoneyAmount::centsToDecimalMoney($partCents),
            ];
        }

        return $rows;
    }

    /**
     * Split a total (whole rupees / paisa multiple of 100) into three installment lines in whole rupees only.
     * Remainder rupees go to the last installment(s), e.g. 72,250 → 24,083 + 24,083 + 24,084.
     *
     * @return array<int, array{label: string, due: string, amount: string}>|null
     */
    public static function splitInstallmentsThreeWayWholeRupeesFromCents(int $totalCents): ?array
    {
        if ($totalCents <= 0) {
            return null;
        }
        if ($totalCents % 100 !== 0) {
            return null;
        }

        $totalRupees = intdiv($totalCents, 100);
        $k = 3;
        $base = intdiv($totalRupees, $k);
        $rem = $totalRupees - $base * $k;
        $labels = ['Semester installment 1', 'Semester installment 2', 'Semester installment 3'];
        $rows = [];
        for ($i = 0; $i < $k; $i++) {
            $rupees = $base + ($i >= $k - $rem ? 1 : 0);
            $partCents = $rupees * 100;
            $rows[] = [
                'label' => $labels[$i],
                'due' => 'Calendar TBD',
                'amount' => MoneyAmount::centsToDecimal($partCents),
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, array{label: string, due: string, amount: string}>|null
     */
    public static function splitInstallmentsThreeWay(?float $tuitionTotal): ?array
    {
        if ($tuitionTotal === null || $tuitionTotal <= 0) {
            return null;
        }

        $cents = (int) round($tuitionTotal * 100);

        return self::splitInstallmentsThreeWayFromCents($cents);
    }

    /**
     * @param  array<int, array<string, mixed>>|null  $rows
     * @return array<int, array{label: string, due: string, amount: string}>|null
     */
    public static function normalizeInstallmentPreview(?array $rows, ?float $finalFee): ?array
    {
        if ($finalFee === null || $finalFee <= 0) {
            return null;
        }
        if (! is_array($rows) || count($rows) < 3) {
            return null;
        }

        $labels = ['Semester installment 1', 'Semester installment 2', 'Semester installment 3'];
        $out = [];
        $sum = 0.0;
        for ($i = 0; $i < 3; $i++) {
            $row = $rows[$i] ?? [];
            $raw = $row['amount'] ?? null;
            if ($raw === null || $raw === '') {
                return null;
            }
            if (! is_numeric($raw)) {
                return null;
            }
            $amt = round((float) $raw, 2);
            $sum += $amt;
            $out[] = [
                'label' => $labels[$i],
                'due' => 'Calendar TBD',
                'amount' => MoneyAmount::formatDecimalMoney($amt),
            ];
        }

        if (abs($sum - $finalFee) > 0.02) {
            return null;
        }

        return $out;
    }

    public static function tuitionFromValidated(?string $key, array $validated): ?float
    {
        if (! array_key_exists($key, $validated)) {
            return null;
        }
        $v = $validated[$key];
        if ($v === null || $v === '') {
            return null;
        }

        return (float) $v;
    }
}
