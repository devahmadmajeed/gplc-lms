<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\EnquiryChallan;
use App\Models\EnquiryChallanItem;
use App\Services\ChallanPrintService;
use App\Support\ApplicantChallanNumbers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class EnquiryChallanController extends Controller
{
    use ResolvesDefaultInstitute;

    private const SAVED_CHALLANS_PER_PAGE = 30;

    public function __construct(
        private ChallanPrintService $challanPrint,
    ) {}

    public function create(Request $request): View|Response
    {
        return $this->formView($request, null);
    }

    public function edit(Request $request, EnquiryChallan $enquiryChallan): View|Response
    {
        $this->assertChallanAccessible($enquiryChallan);
        $enquiryChallan->load('items');

        return $this->formView($request, $enquiryChallan);
    }

    public function store(Request $request): View
    {
        $data = $this->validatedChallanData($request);
        $lines = $this->linesFromRequest($request);
        $total = $this->challanPrint->totalForLines($lines);
        $instituteId = (int) $this->defaultInstitute()->id;

        $challan = DB::transaction(function () use ($instituteId, $data, $lines, $total): EnquiryChallan {
            $challan = EnquiryChallan::query()->create([
                'institute_id' => $instituteId,
                'enquiry_id' => null,
                'applicant_name' => $data['applicant_name'],
                'father_name' => $data['father_name'] ?? null,
                'batch_id' => null,
                'provisional_roll_no' => null,
                'challan_no' => $data['challan_no'],
                'due_on' => $data['due_on'],
                'total_amount' => $total,
            ]);

            $this->syncChallanItems($challan, $lines);

            return $challan->load('items');
        });

        return $this->printView($challan);
    }

    public function update(Request $request, EnquiryChallan $enquiryChallan): View
    {
        $this->assertChallanAccessible($enquiryChallan);

        $data = $this->validatedChallanData($request, $enquiryChallan->id);
        $lines = $this->linesFromRequest($request);
        $total = $this->challanPrint->totalForLines($lines);

        $challan = DB::transaction(function () use ($enquiryChallan, $data, $lines, $total): EnquiryChallan {
            $enquiryChallan->update([
                'applicant_name' => $data['applicant_name'],
                'father_name' => $data['father_name'] ?? null,
                'challan_no' => $data['challan_no'],
                'due_on' => $data['due_on'],
                'total_amount' => $total,
            ]);

            $this->syncChallanItems($enquiryChallan, $lines);

            return $enquiryChallan->load('items');
        });

        return $this->printView($challan);
    }

    public function print(EnquiryChallan $enquiryChallan): View
    {
        $this->assertChallanAccessible($enquiryChallan);
        $enquiryChallan->load('items');

        return $this->printView($enquiryChallan);
    }

    private function formView(Request $request, ?EnquiryChallan $enquiryChallan): View|Response
    {
        $instituteId = (int) $this->defaultInstitute()->id;
        $search = trim((string) $request->query('q', ''));
        $feeDefaults = $enquiryChallan !== null
            ? $enquiryChallan->feeFormDefaults()
            : array_fill_keys([
                'registration_fee',
                'tuition_fee',
                'college_fund',
                'pu_fee',
                'pakistan_bar_fee',
                'fine',
                'exam_fee',
            ], 0);

        $savedChallans = $this->savedChallansPaginator($instituteId, $search);

        $viewData = [
            'enquiryChallan' => $enquiryChallan,
            'feeDefaults' => $feeDefaults,
            'savedChallans' => $savedChallans,
            'search' => $search,
        ];

        if ($request->ajax()) {
            return response()->view('lms.interviews.partials.interview-challan-saved-results', $viewData);
        }

        return view(
            $enquiryChallan !== null ? 'lms.interviews.interview-challan-edit' : 'lms.interviews.interview-challan-create',
            $viewData,
        );
    }

    private function savedChallansPaginator(int $instituteId, string $search)
    {
        return EnquiryChallan::query()
            ->where('institute_id', $instituteId)
            ->when($search !== '', fn ($query) => $query->searchTerm($search))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::SAVED_CHALLANS_PER_PAGE)
            ->withQueryString();
    }

    /** @return array{applicant_name: string, father_name: ?string, challan_no: string, due_on: string} */
    private function validatedChallanData(Request $request, ?int $ignoreChallanId = null): array
    {
        $request->merge([
            'challan_no' => ApplicantChallanNumbers::normalizeChallanNo((string) $request->input('challan_no', '')),
            'applicant_name' => trim((string) $request->input('applicant_name', '')),
            'father_name' => trim((string) $request->input('father_name', '')),
        ]);

        $validated = $request->validate([
            'applicant_name' => ['required', 'string', 'max:255'],
            'father_name' => ['nullable', 'string', 'max:255'],
            'challan_no' => [
                'required',
                'string',
                'max:64',
                function (string $attribute, mixed $value, \Closure $fail) use ($ignoreChallanId): void {
                    if (! is_string($value) || $value === '') {
                        return;
                    }
                    if (ApplicantChallanNumbers::isChallanNoTaken($value, $ignoreChallanId)) {
                        $fail('This challan number is already in use.');
                    }
                },
            ],
            'due_on' => ['required', 'date'],
            'registration_fee' => ['nullable', 'integer', 'min:0'],
            'tuition_fee' => ['nullable', 'integer', 'min:0'],
            'college_fund' => ['nullable', 'integer', 'min:0'],
            'pu_fee' => ['nullable', 'integer', 'min:0'],
            'pakistan_bar_fee' => ['nullable', 'integer', 'min:0'],
            'exam_fee' => ['nullable', 'integer', 'min:0'],
            'fine' => ['nullable', 'integer', 'min:0'],
        ]);

        if (($validated['father_name'] ?? '') === '') {
            $validated['father_name'] = null;
        }

        return $validated;
    }

    /** @return list<array{label: string, amount: int}> */
    private function linesFromRequest(Request $request): array
    {
        return $this->challanPrint->individualLinesFromForm($request->only([
            'registration_fee',
            'tuition_fee',
            'college_fund',
            'pu_fee',
            'pakistan_bar_fee',
            'fine',
            'exam_fee',
        ]));
    }

    /** @param  list<array{label: string, amount: int}>  $lines */
    private function syncChallanItems(EnquiryChallan $challan, array $lines): void
    {
        $challan->items()->delete();

        foreach ($lines as $line) {
            if ((int) ($line['amount'] ?? 0) <= 0) {
                continue;
            }

            EnquiryChallanItem::query()->create([
                'enquiry_challan_id' => $challan->id,
                'label' => $line['label'],
                'amount' => $line['amount'],
            ]);
        }
    }

    private function assertChallanAccessible(EnquiryChallan $enquiryChallan): void
    {
        abort_unless((int) $enquiryChallan->institute_id === (int) $this->defaultInstitute()->id, 404);
    }

    private function printView(EnquiryChallan $challan): View
    {
        return view('lms.interviews.enquiry-challan-print', [
            'enquiryChallan' => $challan,
        ]);
    }
}
