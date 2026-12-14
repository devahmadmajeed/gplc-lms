<?php

namespace App\Support;

use App\Models\Batch;
use App\Models\FeeCharge;

/**
 * Short, section-scoped labels for fee UI (semester is already implied by batch / section).
 */
final class FeeChargeLabel
{
    /**
     * User-facing charge title (ledger, receipts, etc.).
     */
    public static function displayTitle(string $title): string
    {
        $out = trim($title);
        $out = preg_replace('/\bmonthly\s+tuition\b/i', 'Semester fee', $out) ?? $out;
        $out = preg_replace('/\bannual\b/i', 'Semester', $out) ?? $out;
        $out = preg_replace('/\bregistration\s+enrollment\s+fee\b/i', 'Registration Fee', $out) ?? $out;

        return trim($out);
    }

    /**
     * e.g. "Installment 1" for tuition installment ledger lines; null when not a tuition installment.
     */
    public static function tuitionInstallmentShortLabel(FeeCharge $charge): ?string
    {
        $src = (string) $charge->source;
        $isTuitionInstallment = $src === 'semester_installment'
            || $src === 'admission_installment'
            || (str_contains($src, 'installment') && $charge->fee_fund_id === null);

        if (! $isTuitionInstallment || $charge->fee_fund_id !== null) {
            return null;
        }

        $meta = is_array($charge->meta) ? $charge->meta : [];

        if (isset($meta['installment_index']) && is_numeric($meta['installment_index'])) {
            return 'Installment '.((int) $meta['installment_index'] + 1);
        }

        foreach (['installment_label', 'installment'] as $key) {
            if (! empty($meta[$key])) {
                $t = trim((string) $meta[$key]);
                if (preg_match('/(\d+)/', $t, $m)) {
                    return 'Installment '.(int) $m[1];
                }
            }
        }

        $title = (string) ($charge->title ?? '');
        if (preg_match('/installment\s*[:\-–—]?\s*(\d+)/iu', $title, $m)) {
            return 'Installment '.(int) $m[1];
        }

        return null;
    }

    /** Receipt print line, e.g. "LLB Semester II — Installment 1". */
    public static function receiptLineLabel(FeeCharge $charge): string
    {
        $installment = self::tuitionInstallmentShortLabel($charge);
        if ($installment !== null) {
            $semester = self::tuitionInstallmentSemesterLabel($charge);
            if ($semester !== null) {
                return self::cleanReceiptLine($semester.' — '.$installment);
            }

            return self::cleanReceiptLine('Semester '.$installment);
        }

        $title = self::displayTitle((string) ($charge->title ?? ''));
        if (preg_match('/^semester\s+(.+)$/iu', $title, $matches)) {
            return self::cleanReceiptLine('Semester '.trim($matches[1]));
        }

        return self::cleanReceiptLine($title);
    }

    /** Programme semester for a tuition installment charge, e.g. "LLB Semester II". */
    public static function tuitionInstallmentSemesterLabel(FeeCharge $charge): ?string
    {
        $batch = self::resolveChargeBatch($charge);
        if ($batch === null) {
            return null;
        }

        $label = $batch->programSemesterLabel();

        return $label !== '—' ? $label : null;
    }

    private static function resolveChargeBatch(FeeCharge $charge): ?Batch
    {
        if ($charge->relationLoaded('batch')) {
            return $charge->batch;
        }

        if ($charge->relationLoaded('enrollment')) {
            return $charge->enrollment?->batch;
        }

        if (! $charge->batch_id && ! $charge->enrollment_id) {
            return null;
        }

        $charge->loadMissing([
            'batch.academicLevel',
            'enrollment.batch.academicLevel',
        ]);

        return $charge->batch ?? $charge->enrollment?->batch;
    }

    private static function cleanReceiptLine(string $line): string
    {
        $line = preg_replace('/\s*\|\s*/', ' ', $line) ?? $line;
        $line = preg_replace('/\s{2,}/', ' ', $line) ?? $line;

        return trim($line);
    }
}
