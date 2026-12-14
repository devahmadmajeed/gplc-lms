<?php

namespace App\Services;

use App\Models\FeeCharge;
use App\Models\Student;
use App\Models\StudentBatchEnrollment;
use App\Support\FeeChargeLabel;
use App\Support\MoneyAmount;
use App\Support\SemesterLabel;
use App\Support\StudentRoll;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * Outstanding tuition installments and semester funds on enrollments before the student's current class.
 */
final class PriorSemesterFeeArrearsService
{
    /**
     * @return array{
     *     prior_enrollments: Collection<int, StudentBatchEnrollment>,
     *     prior_enrollment_ids: list<int>,
     *     current_enrollment: StudentBatchEnrollment,
     *     current_enrollment_id: int,
     *     semester_no_by_enrollment: array<int, string>,
     * }|null
     */
    public function enrollmentContext(Student $student): ?array
    {
        $student->loadMissing([
            'currentEnrollment.batch.academicLevel',
            'currentEnrollment.batch.academicYear',
            'enrollments' => fn ($q) => $q->orderBy('enrolled_on')->orderBy('id')->with(['batch.academicLevel', 'batch.academicYear']),
        ]);

        $enrollments = $student->enrollments->values();
        if ($enrollments->isEmpty()) {
            return null;
        }

        $currentEnrollment = $student->currentEnrollment;
        if ($currentEnrollment === null) {
            return null;
        }

        $currentEnrollmentId = (int) $currentEnrollment->id;
        $currentIndex = $enrollments->search(fn (StudentBatchEnrollment $e): bool => (int) $e->id === $currentEnrollmentId);
        if ($currentIndex === false) {
            $currentIndex = max(0, $enrollments->count() - 1);
        }

        /** @var Collection<int, StudentBatchEnrollment> $priorEnrollments */
        $priorEnrollments = $currentIndex > 0
            ? $enrollments->slice(0, (int) $currentIndex)->values()
            : collect();

        return [
            'prior_enrollments' => $priorEnrollments,
            'prior_enrollment_ids' => $priorEnrollments->pluck('id')->map(fn ($id) => (int) $id)->all(),
            'current_enrollment' => $currentEnrollment,
            'current_enrollment_id' => $currentEnrollmentId,
            'semester_no_by_enrollment' => $this->semesterNoLabels($enrollments),
        ];
    }

    /**
     * @return array{
     *     pending_installment_count: int,
     *     pending_fund_count: int,
     *     total_charged: float,
     *     total_paid: float,
     *     total_outstanding: float,
     *     prior_outstanding: float,
     *     current_outstanding: float,
     *     semesters: list<array{
     *         enrollment_id: int,
     *         is_current: bool,
     *         semester_label: string,
     *         semester_no: string,
     *         class_line: string,
     *         pending_installment_count: int,
     *         pending_fund_count: int,
     *         total_charged: float,
     *         total_paid: float,
     *         total_outstanding: float,
     *         items: list<array{
     *             charge_id: int,
     *             kind: string,
     *             title: string,
     *             installment: string,
     *             due_on: ?\Carbon\CarbonInterface,
     *             amount: float,
     *             paid_amount: float,
     *             outstanding: float,
     *         }>,
     *     }>,
     * }|null null when student has no pending lines on previous or current semester
     */
    public function summarizeForStudent(Student $student, ?int $currentInstallmentUpto = null): ?array
    {
        $context = $this->enrollmentContext($student);
        if ($context === null) {
            return null;
        }

        /** @var Collection<int, StudentBatchEnrollment> $enrollmentsToScan */
        $enrollmentsToScan = $context['prior_enrollments']->values()->push($context['current_enrollment']);
        $enrollmentIds = $enrollmentsToScan->pluck('id')->map(fn ($id) => (int) $id)->all();
        $semesterNoByEnrollment = $context['semester_no_by_enrollment'];
        $currentEnrollmentId = $context['current_enrollment_id'];

        $charges = FeeCharge::query()
            ->where('student_id', $student->id)
            ->whereIn('enrollment_id', $enrollmentIds)
            ->whereIn('status', ['open', 'partial'])
            ->with(['fund', 'enrollment.batch.academicLevel', 'enrollment.batch.academicYear'])
            ->orderBy('due_on')
            ->orderBy('id')
            ->get();

        $charges = $this->visibleLedgerCharges($charges);

        $semesters = [];
        $totalInstallments = 0;
        $totalFunds = 0;
        $totalCharged = 0.0;
        $totalPaid = 0.0;
        $totalOutstanding = 0.0;
        $priorOutstanding = 0.0;
        $currentOutstanding = 0.0;

        foreach ($enrollmentsToScan as $enrollment) {
            $enrollmentId = (int) $enrollment->id;
            $isCurrent = $enrollmentId === $currentEnrollmentId;
            $group = $charges->filter(fn (FeeCharge $c): bool => (int) ($c->enrollment_id ?? 0) === $enrollmentId);
            if ($group->isEmpty()) {
                continue;
            }

            $items = [];
            $semesterInstallments = 0;
            $semesterFunds = 0;
            $semesterCharged = 0.0;
            $semesterPaid = 0.0;
            $semesterOutstanding = 0.0;

            foreach ($group as $charge) {
                $outstanding = max(0.0, (float) $charge->amount - (float) $charge->paid_amount);
                if ($outstanding <= 0) {
                    continue;
                }

                $isFund = $this->isFundCharge($charge);
                $isInstallment = $this->isInstallmentChargeSource((string) $charge->source);
                if (! $isFund && ! $isInstallment) {
                    continue;
                }
                if (
                    $isCurrent
                    && $isInstallment
                    && $currentInstallmentUpto !== null
                    && $currentInstallmentUpto > 0
                ) {
                    $installmentOrder = $this->installmentOrderForCharge($charge);
                    if ($installmentOrder !== null && $installmentOrder > $currentInstallmentUpto) {
                        continue;
                    }
                }

                $amount = (float) $charge->amount;
                $paidAmount = (float) $charge->paid_amount;

                if ($isFund) {
                    $semesterFunds++;
                    $totalFunds++;
                } else {
                    $semesterInstallments++;
                    $totalInstallments++;
                }

                $semesterCharged += $amount;
                $semesterPaid += $paidAmount;
                $semesterOutstanding += $outstanding;
                $totalCharged += $amount;
                $totalPaid += $paidAmount;
                $totalOutstanding += $outstanding;

                if ($isCurrent) {
                    $currentOutstanding += $outstanding;
                } else {
                    $priorOutstanding += $outstanding;
                }

                $items[] = [
                    'charge_id' => (int) $charge->id,
                    'kind' => $isFund ? 'Fund' : 'Installment',
                    'title' => $this->presentChargeTitle((string) $charge->title),
                    'installment' => $isInstallment ? $this->installmentLabelFromCharge($charge) : '—',
                    'due_on' => $charge->due_on,
                    'amount' => (float) $charge->amount,
                    'paid_amount' => (float) $charge->paid_amount,
                    'outstanding' => $outstanding,
                ];
            }

            if ($items === []) {
                continue;
            }

            $semesters[] = [
                'enrollment_id' => $enrollmentId,
                'is_current' => $isCurrent,
                'semester_label' => $this->semesterLabelForEnrollment($enrollment),
                'semester_no' => $semesterNoByEnrollment[$enrollmentId] ?? '',
                'class_line' => $this->classLineForEnrollment($enrollment),
                'pending_installment_count' => $semesterInstallments,
                'pending_fund_count' => $semesterFunds,
                'total_charged' => $semesterCharged,
                'total_paid' => $semesterPaid,
                'total_outstanding' => $semesterOutstanding,
                'items' => $items,
            ];
        }

        if ($semesters === []) {
            return null;
        }

        return [
            'pending_installment_count' => $totalInstallments,
            'pending_fund_count' => $totalFunds,
            'total_charged' => $totalCharged,
            'total_paid' => $totalPaid,
            'total_outstanding' => $totalOutstanding,
            'prior_outstanding' => $priorOutstanding,
            'current_outstanding' => $currentOutstanding,
            'semesters' => $semesters,
        ];
    }

    /**
     * @param  list<array{student: Student, summary: array<string, mixed>}>  $rows
     */
    public function buildListSpreadsheet(array $rows, string $filterSummary = ''): Spreadsheet
    {
        $headers = [
            '#',
            'Student',
            'Roll no.',
            'Current section',
            'Pending installments',
            'Pending funds',
            'Charged',
            'Paid',
            'Prior pending',
            'Current pending',
            'Total pending',
        ];

        $sheet = new Spreadsheet;
        $ws = $sheet->getActiveSheet();
        $ws->setTitle('Semester pending');

        $ws->setCellValue('A1', 'Semester fee pending (previous + current)');
        $ws->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $ws->setCellValue('A2', $filterSummary !== '' ? $filterSummary : ('Exported '.now()->toDateTimeString()));
        $ws->getStyle('A2')->getFont()->setSize(10);

        $headerRow = 3;
        foreach ($headers as $index => $label) {
            $letter = Coordinate::stringFromColumnIndex($index + 1);
            $ws->setCellValue($letter.$headerRow, $label);
            $ws->getStyle($letter.$headerRow)->getFont()->setBold(true);
        }

        $lastColLetter = Coordinate::stringFromColumnIndex(count($headers));
        $ws->getStyle('A'.$headerRow.':'.$lastColLetter.$headerRow)->getFill()
            ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');
        $ws->getStyle('A'.$headerRow.':'.$lastColLetter.$headerRow)->getBorders()->getBottom()
            ->setBorderStyle(Border::BORDER_MEDIUM);

        $dataRow = $headerRow + 1;
        $totals = [
            'installments' => 0,
            'funds' => 0,
            'charged' => 0.0,
            'paid' => 0.0,
            'prior_pending' => 0.0,
            'current_pending' => 0.0,
            'total_pending' => 0.0,
        ];

        foreach ($rows as $index => $row) {
            /** @var Student $student */
            $student = $row['student'];
            $summary = $row['summary'];
            $rollDisplay = self::rollDisplay($student);
            $currentSection = $student->currentEnrollment?->batch?->displayLabel() ?? '—';

            $values = [
                $index + 1,
                $student->full_name,
                $rollDisplay !== '' ? $rollDisplay : '—',
                $currentSection,
                (int) $summary['pending_installment_count'],
                (int) $summary['pending_fund_count'],
                round((float) $summary['total_charged'], 2),
                round((float) $summary['total_paid'], 2),
                round((float) ($summary['prior_outstanding'] ?? 0), 2),
                round((float) ($summary['current_outstanding'] ?? 0), 2),
                round((float) $summary['total_outstanding'], 2),
            ];

            foreach ($values as $colIndex => $value) {
                $ws->setCellValue(Coordinate::stringFromColumnIndex($colIndex + 1).$dataRow, $value);
            }

            $totals['installments'] += (int) $summary['pending_installment_count'];
            $totals['funds'] += (int) $summary['pending_fund_count'];
            $totals['charged'] += (float) $summary['total_charged'];
            $totals['paid'] += (float) $summary['total_paid'];
            $totals['prior_pending'] += (float) ($summary['prior_outstanding'] ?? 0);
            $totals['current_pending'] += (float) ($summary['current_outstanding'] ?? 0);
            $totals['total_pending'] += (float) $summary['total_outstanding'];
            $dataRow++;
        }

        if ($rows !== []) {
            $ws->setCellValue('A'.$dataRow, 'Total');
            $ws->getStyle('A'.$dataRow)->getFont()->setBold(true);
            $ws->setCellValue('E'.$dataRow, $totals['installments']);
            $ws->setCellValue('F'.$dataRow, $totals['funds']);
            $ws->setCellValue('G'.$dataRow, round($totals['charged'], 2));
            $ws->setCellValue('H'.$dataRow, round($totals['paid'], 2));
            $ws->setCellValue('I'.$dataRow, round($totals['prior_pending'], 2));
            $ws->setCellValue('J'.$dataRow, round($totals['current_pending'], 2));
            $ws->setCellValue('K'.$dataRow, round($totals['total_pending'], 2));
            $ws->getStyle('A'.$dataRow.':'.$lastColLetter.$dataRow)->getFont()->setBold(true);
            $ws->getStyle('A'.$dataRow.':'.$lastColLetter.$dataRow)->getFill()
                ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
        }

        foreach (range(1, count($headers)) as $col) {
            $ws->getColumnDimension(Coordinate::stringFromColumnIndex($col))->setAutoSize(true);
        }

        return $sheet;
    }

    /**
     * @param  Collection<int, StudentBatchEnrollment>  $enrollments
     * @return array<int, string>
     */
    private function semesterNoLabels(Collection $enrollments): array
    {
        $labels = [];
        foreach ($enrollments->values() as $index => $enrollment) {
            $labels[(int) $enrollment->id] = SemesterLabel::enrollmentSequenceLabel($index + 1);
        }

        return $labels;
    }

    private function semesterLabelForEnrollment(StudentBatchEnrollment $enrollment): string
    {
        $batch = $enrollment->batch;
        if ($batch === null) {
            return 'Semester #'.$enrollment->id;
        }
        $batch->loadMissing(['academicLevel', 'academicYear']);

        return $batch->displayLabel();
    }

    private function classLineForEnrollment(StudentBatchEnrollment $enrollment): string
    {
        return $enrollment->batch?->displayLabel() ?? '—';
    }

    /**
     * @param  Collection<int, FeeCharge>  $charges
     * @return Collection<int, FeeCharge>
     */
    private function visibleLedgerCharges(Collection $charges): Collection
    {
        return $charges
            ->groupBy(fn (FeeCharge $c) => $c->enrollment_id ?? 0)
            ->flatMap(function (Collection $group): Collection {
                $hasInstallments = $group->contains(fn (FeeCharge $c): bool => $this->isInstallmentChargeSource((string) $c->source));
                if (! $hasInstallments) {
                    return $group;
                }

                return $group->reject(fn (FeeCharge $c): bool => $this->isAggregateSemesterChargeSource((string) $c->source));
            })
            ->values();
    }

    private function isAggregateSemesterChargeSource(string $source): bool
    {
        return in_array($source, ['monthly_tuition', 'semester_fee'], true);
    }

    private function isInstallmentChargeSource(string $source): bool
    {
        return str_contains($source, 'installment') || $source === 'semester_installment';
    }

    private function isFundCharge(FeeCharge $charge): bool
    {
        return (string) $charge->source === 'fund' && $charge->fee_fund_id !== null;
    }

    private function presentChargeTitle(string $title): string
    {
        return FeeChargeLabel::displayTitle($title);
    }

    private function installmentLabelFromCharge(FeeCharge $charge): string
    {
        $short = FeeChargeLabel::tuitionInstallmentShortLabel($charge);
        if ($short !== null) {
            return $short;
        }
        $meta = $charge->meta;
        if (is_array($meta) && ! empty($meta['installment'])) {
            return (string) $meta['installment'];
        }
        if (is_array($meta) && ! empty($meta['installment_label'])) {
            return (string) $meta['installment_label'];
        }
        $title = $charge->title ?? '';
        if (preg_match('/\d+(?:st|nd|rd|th)\s+installment/i', $title, $m)) {
            return $m[0];
        }
        if (preg_match('/installment\s*\d+/i', $title, $m)) {
            return $m[0];
        }

        return '—';
    }

    private function installmentOrderForCharge(FeeCharge $charge): ?int
    {
        $meta = is_array($charge->meta) ? $charge->meta : [];
        if (isset($meta['installment_index']) && is_numeric($meta['installment_index'])) {
            $order = (int) $meta['installment_index'] + 1;

            return $order > 0 ? $order : null;
        }
        if (isset($meta['installment']) && is_string($meta['installment'])) {
            if (preg_match('/(\d+)/', $meta['installment'], $m) === 1) {
                return max(1, (int) $m[1]);
            }
        }
        if (isset($meta['installment_label']) && is_string($meta['installment_label'])) {
            if (preg_match('/(\d+)/', $meta['installment_label'], $m) === 1) {
                return max(1, (int) $m[1]);
            }
        }

        if (preg_match('/(\d+)/', (string) $charge->title, $m) === 1) {
            return max(1, (int) $m[1]);
        }

        return null;
    }

    public static function rollDisplay(?Student $student): string
    {
        return StudentRoll::display($student?->currentEnrollment?->roll_no);
    }

    public static function formatOutstanding(float $amount): string
    {
        return MoneyAmount::formatMoneyDisplay($amount);
    }
}
