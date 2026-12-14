<?php

namespace Tests\Unit;

use App\Models\AcademicLevel;
use App\Models\Batch;
use App\Models\FeeCharge;
use App\Support\FeeChargeLabel;
use Tests\TestCase;

class FeeChargeLabelTest extends TestCase
{
    public function test_receipt_line_label_for_installment_includes_program_semester_when_batch_is_known(): void
    {
        $level = new AcademicLevel(['name' => 'LLB Semester II']);
        $batch = new Batch;
        $batch->setRelation('academicLevel', $level);

        $charge = new FeeCharge([
            'source' => 'semester_installment',
            'title' => 'Semester tuition – Semester installment 3',
            'meta' => ['installment_index' => 2],
        ]);
        $charge->setRelation('batch', $batch);

        $this->assertSame('LLB Semester II — Installment 3', FeeChargeLabel::receiptLineLabel($charge));
    }

    public function test_receipt_line_label_for_installment_falls_back_without_batch(): void
    {
        $charge = new FeeCharge([
            'source' => 'semester_installment',
            'title' => 'Semester tuition – Semester installment 1',
            'meta' => ['installment_index' => 0],
        ]);

        $this->assertSame('Semester Installment 1', FeeChargeLabel::receiptLineLabel($charge));
    }

    public function test_receipt_line_label_for_semester_fee_uses_pipe_format(): void
    {
        $charge = new FeeCharge([
            'source' => 'semester_fee',
            'title' => 'Semester tuition',
        ]);

        $this->assertSame('Semester tuition', FeeChargeLabel::receiptLineLabel($charge));
    }

    public function test_receipt_line_label_for_other_charges_uses_display_title(): void
    {
        $charge = new FeeCharge([
            'source' => 'admission',
            'title' => 'Registration enrollment fee',
        ]);

        $this->assertSame('Registration Fee', FeeChargeLabel::receiptLineLabel($charge));
    }
}
