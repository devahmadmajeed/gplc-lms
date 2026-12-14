<?php

namespace App\Services;

use App\Models\FeeCharge;
use App\Models\Student;
use App\Support\CollegeLogoForPdf;
use App\Support\LmsDate;
use App\Support\MoneyAmount;
use App\Support\StudentRoll;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class StudentProfileExportService
{
    /**
     * @return array<string, string>
     */
    public function exportableColumnLabels(): array
    {
        return [
            'admission_no' => 'Admission no.',
            'full_name' => 'Full name',
            'father_name' => 'Father name',
            'gender' => 'Gender',
            'date_of_birth' => 'Date of birth',
            'date_of_joining' => 'Date of joining',
            'cnic' => 'CNIC',
            'email' => 'Email',
            'student_mobile' => 'Student mobile',
            'parent_mobile' => 'Parent mobile',
            'address' => 'Address',
            'reference_note' => 'Reference note',
            'roll_no' => 'Roll no.',
            'section_name' => 'Class',
            'programme_semester' => 'Programme / semester',
            'academic_year' => 'Academic year',
            'semester_term' => 'Spring / fall term',
            'admission_tuition_total' => 'Total fee (list / tuition on file)',
            'admission_concession_amount' => 'Concession (amount)',
            'admission_final_fee' => 'Final fee after concession',
            'concession_percent' => 'Concession (%)',
            'ledger_charged_total' => 'Ledger — total charged',
            'ledger_paid_total' => 'Ledger — total paid on lines',
            'ledger_outstanding' => 'Ledger — outstanding',
            'semester_installment_1' => 'Semester installment 1 (posted)',
            'semester_installment_2' => 'Semester installment 2 (posted)',
            'semester_installment_3' => 'Semester installment 3 (posted)',
        ];
    }

    /**
     * @param  list<int>  $studentIds
     * @return array<int, array{charged: float, paid: float}>
     */
    public function ledgerTotalsByStudentIds(array $studentIds): array
    {
        if ($studentIds === []) {
            return [];
        }
        $out = [];
        $rows = FeeCharge::query()
            ->whereIn('student_id', $studentIds)
            ->selectRaw('student_id, COALESCE(SUM(amount), 0) as charged, COALESCE(SUM(paid_amount), 0) as paid')
            ->groupBy('student_id')
            ->get();
        foreach ($rows as $r) {
            $sid = (int) $r->student_id;
            $out[$sid] = [
                'charged' => (float) $r->charged,
                'paid' => (float) $r->paid,
            ];
        }

        return $out;
    }

    /**
     * @param  array{charged: float, paid: float}|null  $ledgerTotals  When null, sums are loaded from the database for this student.
     * @return array<string, string>
     */
    public function valuesForStudent(Student $student, ?array $ledgerTotals = null): array
    {
        $student->loadMissing([
            'currentEnrollment.batch.academicLevel',
            'currentEnrollment.batch.academicYear',
        ]);

        $enrollment = $student->currentEnrollment;
        $batch = $enrollment?->batch;

        $tuition = $student->admission_tuition_total !== null ? (float) $student->admission_tuition_total : null;
        $conc = $student->admission_concession_amount !== null ? (float) $student->admission_concession_amount : null;
        $final = $student->admission_final_fee !== null ? (float) $student->admission_final_fee : null;
        if ($tuition === null || $conc === null || $final === null) {
            $fallback = $this->semesterFeeTupleFromLedger($student);
            if ($fallback !== null) {
                $tuition ??= $fallback['gross'];
                $conc ??= $fallback['discount'];
                $final ??= $fallback['final'];
            }
        }
        $pct = ($tuition !== null && $tuition > 0 && $conc !== null)
            ? round($conc / $tuition * 100, 2)
            : null;

        if ($ledgerTotals !== null) {
            $charged = $ledgerTotals['charged'];
            $paid = $ledgerTotals['paid'];
        } else {
            $charged = (float) (FeeCharge::query()->where('student_id', $student->id)->sum('amount') ?? 0);
            $paid = (float) (FeeCharge::query()->where('student_id', $student->id)->sum('paid_amount') ?? 0);
        }
        $out = round(max(0, $charged - $paid), 2);

        return [
            'admission_no' => (string) ($student->admission_no ?? ''),
            'full_name' => (string) $student->full_name,
            'father_name' => (string) $student->father_name,
            'gender' => (string) $student->gender,
            'date_of_birth' => $student->date_of_birth !== null ? LmsDate::format($student->date_of_birth) : '',
            'date_of_joining' => $student->created_at !== null ? LmsDate::format($student->created_at) : '',
            'cnic' => \App\Support\PakistanCnic::display($student->cnic),
            'email' => (string) ($student->email ?? ''),
            'student_mobile' => (string) ($student->student_mobile ?? ''),
            'parent_mobile' => (string) ($student->parent_mobile ?? ''),
            'address' => (string) ($student->address ?? ''),
            'reference_note' => (string) ($student->reference_note ?? ''),
            'roll_no' => StudentRoll::display((string) ($enrollment?->roll_no ?? '')),
            'section_name' => (string) ($batch?->displayLabel() ?? ''),
            'programme_semester' => (string) ($batch?->academicLevel?->name ?? ''),
            'academic_year' => (string) ($batch?->academicYear?->title ?? ''),
            'semester_term' => match ($batch?->semester_term) {
                'spring' => 'Spring',
                'fall' => 'Fall',
                default => '',
            },
            'admission_tuition_total' => $tuition !== null ? MoneyAmount::formatMoneyInput($tuition) : '',
            'admission_concession_amount' => $conc !== null ? MoneyAmount::formatMoneyInput($conc) : '',
            'admission_final_fee' => $final !== null ? MoneyAmount::formatMoneyInput($final) : '',
            'concession_percent' => $pct !== null ? (string) $pct : '',
            'ledger_charged_total' => MoneyAmount::formatMoneyInput($charged),
            'ledger_paid_total' => MoneyAmount::formatMoneyInput($paid),
            'ledger_outstanding' => MoneyAmount::formatMoneyInput($out),
            'semester_installment_1' => '',
            'semester_installment_2' => '',
            'semester_installment_3' => '',
        ];
    }

    /**
     * Read latest semester fee tuple from posted installment metadata.
     *
     * @return array{gross: float, discount: float, final: float}|null
     */
    private function semesterFeeTupleFromLedger(Student $student): ?array
    {
        $charge = FeeCharge::query()
            ->where('student_id', $student->id)
            ->whereIn('source', ['semester_installment', 'admission_installment'])
            ->orderByDesc('id')
            ->first();
        if (! $charge) {
            return null;
        }
        $meta = is_array($charge->meta) ? $charge->meta : [];
        if (
            ! isset($meta['semester_fee_gross_cents']) ||
            ! isset($meta['semester_fee_discount_cents']) ||
            ! isset($meta['semester_fee_final_cents'])
        ) {
            return null;
        }

        return [
            'gross' => ((int) $meta['semester_fee_gross_cents']) / 100,
            'discount' => ((int) $meta['semester_fee_discount_cents']) / 100,
            'final' => ((int) $meta['semester_fee_final_cents']) / 100,
        ];
    }

    /**
     * @param  list<string>  $columnKeys
     */
    public function buildSpreadsheet(Student $student, array $columnKeys): Spreadsheet
    {
        $labels = $this->exportableColumnLabels();
        $values = $this->valuesForStudent($student);

        $sheet = new Spreadsheet;
        $ws = $sheet->getActiveSheet();
        $ws->setTitle('Student');

        $ws->setCellValue('A1', 'Student profile export');
        $ws->mergeCells('A1:B1');
        $ws->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $ws->setCellValue('A2', 'Generated');
        $ws->setCellValue('B2', now()->toDateTimeString());

        $row = 4;
        foreach ($columnKeys as $key) {
            if (! isset($labels[$key])) {
                continue;
            }
            $ws->setCellValue('A'.$row, $labels[$key]);
            $ws->setCellValue('B'.$row, $values[$key] ?? '');
            $row++;
        }

        $ws->getColumnDimension('A')->setWidth(36);
        $ws->getColumnDimension('B')->setWidth(48);
        $last = max(4, $row - 1);
        $ws->getStyle('A4:A'.$last)->getFont()->setBold(true);
        $ws->getStyle('A4:B'.$last)->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);
        $ws->getStyle('A4:B'.$last)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $ws->getStyle('A1:B2')->getBorders()->getOutline()->setBorderStyle(Border::BORDER_MEDIUM);
        $ws->getStyle('A1:B1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');

        return $sheet;
    }

    /**
     * Default roster export columns (all except posted semester installments).
     *
     * @return list<string>
     */
    public function defaultRosterColumnKeys(): array
    {
        return array_values(array_filter(
            array_keys($this->exportableColumnLabels()),
            fn (string $key): bool => ! str_starts_with($key, 'semester_installment_'),
        ));
    }

    /**
     * One row per student, selected export columns, optional serial column. Ledger sums are batched per export.
     *
     * @param  Collection<int, Student>|iterable<int, Student>  $students
     * @param  list<string>  $columnKeys
     */
    public function buildRosterSpreadsheet(iterable $students, string $filterSummary = '', array $columnKeys = []): Spreadsheet
    {
        if ($students instanceof EloquentCollection) {
            $list = $students;
        } elseif (is_array($students)) {
            $list = new EloquentCollection($students);
        } else {
            $list = new EloquentCollection(iterator_to_array($students, false));
        }
        $list = $list->values();
        $list->loadMissing([
            'currentEnrollment.batch.academicLevel',
            'currentEnrollment.batch.academicYear',
        ]);

        $allLabels = $this->exportableColumnLabels();
        if ($columnKeys === []) {
            $columnKeys = $this->defaultRosterColumnKeys();
        }
        $labels = [];
        foreach ($columnKeys as $key) {
            if (isset($allLabels[$key])) {
                $labels[$key] = $allLabels[$key];
            }
        }
        if ($labels === []) {
            throw new \InvalidArgumentException('At least one valid export column is required.');
        }
        $keys = array_keys($labels);

        $includeInstallments = array_intersect(
            $keys,
            ['semester_installment_1', 'semester_installment_2', 'semester_installment_3'],
        ) !== [];

        $ids = $list->pluck('id')->map(fn ($id) => (int) $id)->unique()->values()->all();
        $ledgerMap = $this->ledgerTotalsByStudentIds($ids);

        $enrollmentIds = $list
            ->map(fn (Student $s) => (int) ($s->currentEnrollment?->id ?? 0))
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();
        $installByEnrollment = $includeInstallments
            ? $this->latestSemesterInstallmentAmountsByEnrollmentId($enrollmentIds)
            : [];

        $sheet = new Spreadsheet;
        $ws = $sheet->getActiveSheet();
        $ws->setTitle('Roster');

        $ws->setCellValue('A1', 'Student roster');
        $ws->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $ws->setCellValue('A2', $filterSummary !== '' ? $filterSummary : ('Exported '.now()->toDateTimeString()));
        $ws->getStyle('A2')->getFont()->setSize(10);
        $headerRow = 3;
        $ws->setCellValue(Coordinate::stringFromColumnIndex(1).$headerRow, '#');
        $col = 2;
        foreach ($keys as $key) {
            $letter = Coordinate::stringFromColumnIndex($col);
            $ws->setCellValue($letter.$headerRow, $labels[$key]);
            $ws->getStyle($letter.$headerRow)->getFont()->setBold(true);
            $col++;
        }
        $lastColLetter = Coordinate::stringFromColumnIndex($col - 1);
        $ws->getStyle('A'.$headerRow.':'.$lastColLetter.$headerRow)->getFill()
            ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');
        $ws->getStyle('A'.$headerRow.':'.$lastColLetter.$headerRow)->getBorders()->getBottom()->setBorderStyle(Border::BORDER_MEDIUM);

        $dataRow = $headerRow + 1;
        $n = 1;
        foreach ($list as $student) {
            $ledger = $ledgerMap[(int) $student->id] ?? ['charged' => 0.0, 'paid' => 0.0];
            $vals = $this->valuesForStudent($student, $ledger);
            if ($includeInstallments) {
                $eid = (int) ($student->currentEnrollment?->id ?? 0);
                $trip = $eid > 0 ? ($installByEnrollment[$eid] ?? ['', '', '']) : ['', '', ''];
                $vals['semester_installment_1'] = $trip[0];
                $vals['semester_installment_2'] = $trip[1];
                $vals['semester_installment_3'] = $trip[2];
            }
            $ws->setCellValue('A'.$dataRow, $n);
            $col = 2;
            foreach ($keys as $key) {
                $letter = Coordinate::stringFromColumnIndex($col);
                $ws->setCellValue($letter.$dataRow, $vals[$key] ?? '');
                $col++;
            }
            $n++;
            $dataRow++;
        }

        $lastData = $dataRow - 1;
        if ($lastData >= $headerRow) {
            $ws->getStyle('A'.$headerRow.':'.$lastColLetter.$lastData)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        }
        foreach (range(1, $col - 1) as $ci) {
            $ws->getColumnDimension(Coordinate::stringFromColumnIndex($ci))->setAutoSize(true);
        }

        return $sheet;
    }

    /**
     * Latest posted semester_installment triple per enrollment (by max charge id in cohort).
     *
     * @param  list<int>  $enrollmentIds
     * @return array<int, array{0: string, 1: string, 2: string}>
     */
    private function latestSemesterInstallmentAmountsByEnrollmentId(array $enrollmentIds): array
    {
        if ($enrollmentIds === []) {
            return [];
        }
        $charges = FeeCharge::query()
            ->whereIn('enrollment_id', $enrollmentIds)
            ->where('source', 'semester_installment')
            ->whereNull('fee_fund_id')
            ->orderBy('id')
            ->get(['id', 'enrollment_id', 'amount', 'meta']);

        $out = [];
        $byEnrollment = $charges->groupBy(fn (FeeCharge $c) => (int) $c->enrollment_id);
        foreach ($byEnrollment as $eid => $group) {
            /** @var Collection<int, FeeCharge> $group */
            $cohorts = $group->groupBy(fn (FeeCharge $c): string => $this->semesterFeeMetaCohortKey($c));
            $chosen = null;
            foreach ($cohorts->sortByDesc(fn (Collection $rows) => $rows->max('id')) as $rows) {
                if ($rows->count() >= 3) {
                    $chosen = $rows;
                    break;
                }
            }
            if ($chosen === null) {
                $out[(int) $eid] = ['', '', ''];

                continue;
            }
            $sorted = $chosen->sortBy(function (FeeCharge $c): string {
                $m = is_array($c->meta) ? $c->meta : [];
                $idx = (int) ($m['installment_index'] ?? 0);

                return sprintf('%04d-%010d', $idx, $c->id);
            })->values();
            if ($sorted->count() > 3) {
                $sorted = $sorted->slice(-3)->values();
            }
            $amounts = ['', '', ''];
            for ($i = 0; $i < min(3, $sorted->count()); $i++) {
                $amounts[$i] = MoneyAmount::formatMoneyDisplay((float) $sorted[$i]->amount);
            }
            $out[(int) $eid] = $amounts;
        }

        return $out;
    }

    private function semesterFeeMetaCohortKey(FeeCharge $c): string
    {
        $m = is_array($c->meta) ? $c->meta : [];
        $parts = [];
        foreach (['semester_fee_gross_cents', 'semester_fee_discount_cents', 'semester_fee_final_cents'] as $k) {
            if (array_key_exists($k, $m)) {
                $parts[] = $k.'='.(int) $m[$k];
            }
        }

        return $parts !== [] ? implode(',', $parts) : 'legacy_no_semester_fee_tuple';
    }

    /**
     * @param  list<string>  $columnKeys
     * @return array{student: Student, rows: list<array{label: string, value: string}>, instituteName: string, logoDataUrl: ?string}
     */
    public function pdfViewData(Student $student, array $columnKeys, string $instituteName): array
    {
        $labels = $this->exportableColumnLabels();
        $values = $this->valuesForStudent($student);
        $rows = [];
        foreach ($columnKeys as $key) {
            if (! isset($labels[$key])) {
                continue;
            }
            $rows[] = [
                'label' => $labels[$key],
                'value' => (string) ($values[$key] ?? ''),
            ];
        }

        return [
            'student' => $student,
            'rows' => $rows,
            'instituteName' => $instituteName,
            'logoDataUrl' => CollegeLogoForPdf::base64DataUrl(CollegeLogoForPdf::absolutePath()),
        ];
    }
}
