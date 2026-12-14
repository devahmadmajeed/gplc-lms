<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Services\ExpenseDailyCloseService;
use App\Support\CollegeLogoForPdf;
use App\Support\InstituteBranding;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountingExpenseReportController extends Controller
{
    use ResolvesDefaultInstitute;

    public function __construct(
        private readonly ExpenseDailyCloseService $expenseService,
    ) {}

    public function index(Request $request): View
    {
        $institute = $this->defaultInstitute();
        $instituteId = (int) $institute->id;

        $monthInput = $request->string('month')->toString();
        $parsed = filled($monthInput) && preg_match('/^\d{4}-\d{2}$/', $monthInput)
            ? Carbon::createFromFormat('Y-m', $monthInput)->startOfMonth()
            : now()->startOfMonth();

        $report = $this->expenseService->monthlyReport(
            $instituteId,
            (int) $parsed->year,
            (int) $parsed->month,
        );

        return view('lms.accounting.expenses', array_merge($report, [
            'institute' => $institute,
            'monthInput' => $parsed->format('Y-m'),
            'year' => (int) $parsed->year,
            'month' => (int) $parsed->month,
        ]));
    }

    public function print(Request $request): View
    {
        $institute = $this->defaultInstitute();
        $instituteId = (int) $institute->id;

        $monthInput = $request->string('month')->toString();
        $parsed = filled($monthInput) && preg_match('/^\d{4}-\d{2}$/', $monthInput)
            ? Carbon::createFromFormat('Y-m', $monthInput)->startOfMonth()
            : now()->startOfMonth();

        $report = $this->expenseService->monthlyReport(
            $instituteId,
            (int) $parsed->year,
            (int) $parsed->month,
        );

        return view('lms.accounting.expenses-print', array_merge($report, [
            'institute' => $institute,
            'monthInput' => $parsed->format('Y-m'),
            'logoLeftDataUrl' => CollegeLogoForPdf::base64DataUrl(InstituteBranding::attendanceSheetLogoLeftAbsolutePath()),
            'logoRightDataUrl' => CollegeLogoForPdf::base64DataUrl(InstituteBranding::attendanceSheetLogoRightAbsolutePath()),
            'instituteDisplayName' => filled($institute->brand_display_name)
                ? trim((string) $institute->brand_display_name)
                : trim((string) $institute->name),
        ]));
    }
}
