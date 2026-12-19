<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Http\Requests\EmailAdmissionOfferLetterRequest;
use App\Http\Requests\GenerateAdmissionOfferLetterRequest;
use App\Mail\AdmissionOfferLetterMail;
use App\Models\Enquiry;
use App\Models\Institute;
use App\Models\InterviewSession;
use App\Models\InterviewSessionEntry;
use App\Models\User;
use App\Support\AdmissionOfferLetter;
use App\Support\AdmissionOfferLetterPdf;
use App\Support\InstituteBranding;
use App\Support\InterviewSheetMarks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class EnquiryController extends Controller
{
    use ResolvesDefaultInstitute;

    private function interviewFieldRules(): array
    {
        $totals = InstituteBranding::interviewSheetTotals();

        return [
            'inter_marks_total' => $this->interMarksFieldRules(),
            'english_i_marks_total' => $this->marksFieldRules($totals['english_i']),
            'english_ii_marks_total' => $this->marksFieldRules($totals['english_ii']),
            'lat_marks_total' => $this->marksFieldRules($totals['lat']),
            'father_occupation' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, list<mixed>> */
    private function applicantsInterviewFieldRules(): array
    {
        $totals = InstituteBranding::interviewSheetTotals();

        return [
            'applicants.*.inter_marks_total' => $this->interMarksFieldRules(),
            'applicants.*.english_i_marks_total' => $this->marksFieldRules($totals['english_i']),
            'applicants.*.english_ii_marks_total' => $this->marksFieldRules($totals['english_ii']),
            'applicants.*.lat_marks_total' => $this->marksFieldRules($totals['lat']),
            'applicants.*.father_occupation' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return list<mixed> */
    private function interMarksFieldRules(): array
    {
        return [
            'nullable',
            'string',
            'max:32',
            function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value === null) {
                    return;
                }

                $raw = is_string($value) || is_numeric($value) ? trim((string) $value) : '';
                if ($raw === '') {
                    return;
                }

                if (! InterviewSheetMarks::isValid($raw)) {
                    $fail('Use marks like 850 or 70/2000.');
                }
            },
        ];
    }

    /** @return list<mixed> */
    private function marksFieldRules(?string $configuredTotal): array
    {
        return [
            'nullable',
            'string',
            'max:32',
            function (string $attribute, mixed $value, \Closure $fail) use ($configuredTotal): void {
                if ($value === null) {
                    return;
                }

                $raw = is_string($value) || is_numeric($value) ? trim((string) $value) : '';
                if ($raw === '') {
                    return;
                }

                if (! InterviewSheetMarks::isValid($raw)) {
                    $fail('Use marks like 150 or 150/150.');

                    return;
                }

                if (! InterviewSheetMarks::exceedsTotal($raw, $configuredTotal)) {
                    return;
                }

                $configuredTotal = trim((string) ($configuredTotal ?? ''));
                $message = $configuredTotal !== ''
                    ? "Marks cannot exceed the total ({$configuredTotal})."
                    : 'Marks cannot exceed the stated total.';

                $fail($message);
            },
        ];
    }

    private function normalizeInterviewFields(array $validated): array
    {
        foreach (['inter_marks_total', 'english_i_marks_total', 'english_ii_marks_total', 'lat_marks_total'] as $key) {
            if (! array_key_exists($key, $validated)) {
                continue;
            }
            $validated[$key] = InterviewSheetMarks::normalize($validated[$key] ?? null);
        }

        if (array_key_exists('father_occupation', $validated)) {
            $value = trim((string) ($validated['father_occupation'] ?? ''));
            $validated['father_occupation'] = $value === '' ? null : $value;
        }

        if (array_key_exists('father_name', $validated)) {
            $value = trim((string) ($validated['father_name'] ?? ''));
            $validated['father_name'] = $value === '' ? null : $value;
        }

        return $validated;
    }

    private function mergeBlankAcademicTracksAsNull(Request $request): void
    {
        if ($request->has('applicants') && is_array($request->input('applicants'))) {
            return;
        }

        $patch = [];
        foreach (['matric_status', 'inter_status', 'lat_status'] as $key) {
            if (! $request->has($key)) {
                continue;
            }
            if ($request->input($key) === '') {
                $patch[$key] = null;
            }
        }
        if ($patch !== []) {
            $request->merge($patch);
        }
    }

    public function index(): View
    {
        $enquiries = Enquiry::query()
            ->with('convertedStudent')
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('lms.enquiries.index', compact('enquiries'));
    }

    public function create(Request $request): View
    {
        return view('lms.enquiries.create', [
            'returnTo' => $this->enquiryReturnTarget($request),
            'applicantRows' => $this->applicantRowsFromOldInput(),
        ]);
    }

    public function edit(Request $request, Enquiry $enquiry): View
    {
        return view('lms.enquiries.edit', [
            'enquiry' => $enquiry,
            'returnTo' => $this->enquiryReturnTarget($request),
            'interviewSessionId' => $this->enquiryReturnSessionId($request),
            'cancelUrl' => $this->enquiryCancelUrl($request),
        ]);
    }

    public function offerLetter(GenerateAdmissionOfferLetterRequest $request, Enquiry $enquiry, AdmissionOfferLetterPdf $offerLetterPdf): View|JsonResponse
    {
        $letter = $this->offerLetterData($request, $enquiry);

        if ($request->expectsJson()) {
            return response()->json([
                'html' => $offerLetterPdf->html($letter, hideToolbar: true),
                'email' => $letter['email'],
                'applicant_name' => $letter['applicantName'],
                'filename' => $offerLetterPdf->filename($letter),
            ]);
        }

        return view('lms.enquiries.offer-letter', $offerLetterPdf->viewData($letter));
    }

    public function offerLetterDownload(GenerateAdmissionOfferLetterRequest $request, Enquiry $enquiry, AdmissionOfferLetterPdf $offerLetterPdf): Response
    {
        $letter = $this->offerLetterData($request, $enquiry);

        return response($offerLetterPdf->bytes($letter), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$offerLetterPdf->filename($letter).'"',
        ]);
    }

    public function offerLetterEmail(EmailAdmissionOfferLetterRequest $request, Enquiry $enquiry, AdmissionOfferLetterPdf $offerLetterPdf): JsonResponse|RedirectResponse
    {
        $letter = $this->offerLetterData($request, $enquiry);
        $email = trim((string) $letter['email']);

        try {
            Mail::to($email)->send(new AdmissionOfferLetterMail(
                $letter,
                $offerLetterPdf->bytes($letter),
                $offerLetterPdf->filename($letter),
            ));
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'The offer letter could not be emailed. Please try again.',
                ], 500);
            }

            return back()->withErrors([
                'email' => 'The offer letter could not be emailed. Please try again.',
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Offer letter emailed to '.$email.'.',
                'email' => $email,
            ]);
        }

        return back()->with('status', 'Offer letter emailed to '.$email.'.');
    }

    /**
     * @return array<string, mixed>
     */
    private function offerLetterData(GenerateAdmissionOfferLetterRequest $request, Enquiry $enquiry): array
    {
        $enquiry->loadMissing('institute');
        $user = $request->user();

        return AdmissionOfferLetter::forEnquiry(
            $enquiry,
            $request->validated(),
            $user instanceof User ? $user : null,
        );
    }

    public function store(Request $request): RedirectResponse
    {
        $institute = Institute::query()->firstOrFail();

        if ($request->has('applicants') && is_array($request->input('applicants'))) {
            return $this->storeMultipleApplicants($request, $institute);
        }

        return $this->storeSingleApplicant($request, $institute);
    }

    private function storeSingleApplicant(Request $request, Institute $institute): RedirectResponse
    {
        $this->mergeBlankAcademicTracksAsNull($request);

        $trackKeys = array_keys(Enquiry::academicTrackStatusLabels());

        $validated = $request->validate([
            'child_name' => ['required', 'string', 'max:255'],
            'father_name' => ['nullable', 'string', 'max:255'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'mobile' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'matric_status' => ['nullable', 'string', Rule::in($trackKeys)],
            'inter_status' => ['nullable', 'string', Rule::in($trackKeys)],
            'lat_status' => ['nullable', 'string', Rule::in($trackKeys)],
            ...$this->interviewFieldRules(),
        ]);
        $validated = $this->normalizeInterviewFields($validated);

        Enquiry::query()->create([
            'institute_id' => $institute->id,
            ...$this->enquiryAttributesFromValidated($validated),
            'status' => Enquiry::STATUS_NEW,
        ]);

        return $this->enquiryListRedirect($request, 'Applicant saved.');
    }

    private function storeMultipleApplicants(Request $request, Institute $institute): RedirectResponse
    {
        $this->mergeBlankAcademicTracksAsNull($request);

        $trackKeys = array_keys(Enquiry::academicTrackStatusLabels());

        $validated = $request->validate([
            'applicants' => ['required', 'array', 'min:1'],
            'applicants.*.child_name' => ['required', 'string', 'max:255'],
            'applicants.*.father_name' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            ...$this->applicantsInterviewFieldRules(),
        ]);

        $savedCount = 0;

        foreach ($validated['applicants'] as $applicant) {
            $normalized = $this->normalizeInterviewFields($applicant);

            Enquiry::query()->create([
                'institute_id' => $institute->id,
                'child_name' => trim((string) $applicant['child_name']),
                'father_name' => $normalized['father_name'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'matric_status' => $normalized['matric_status'] ?? null,
                'inter_status' => $normalized['inter_status'] ?? null,
                'lat_status' => $normalized['lat_status'] ?? null,
                'inter_marks_total' => $normalized['inter_marks_total'] ?? null,
                'english_i_marks_total' => $normalized['english_i_marks_total'] ?? null,
                'english_ii_marks_total' => $normalized['english_ii_marks_total'] ?? null,
                'lat_marks_total' => $normalized['lat_marks_total'] ?? null,
                'father_occupation' => $normalized['father_occupation'] ?? null,
                'status' => Enquiry::STATUS_NEW,
            ]);
            $savedCount++;
        }

        $message = $savedCount === 1
            ? 'Applicant saved.'
            : "{$savedCount} applicants saved.";

        return $this->enquiryListRedirect($request, $message);
    }

    /** @return list<array<string, string|null>> */
    private function applicantRowsFromOldInput(): array
    {
        $emptyRow = [
            'child_name' => '',
            'father_name' => '',
            'father_occupation' => '',
            'inter_marks_total' => '',
            'english_i_marks_total' => '',
            'english_ii_marks_total' => '',
            'lat_marks_total' => '',
        ];

        $rows = old('applicants');
        if (! is_array($rows) || $rows === []) {
            return [$emptyRow];
        }

        return array_values(array_map(
            fn (array $row): array => array_merge($emptyRow, array_intersect_key($row, $emptyRow)),
            $rows,
        ));
    }

    /** @param  array<string, mixed>  $validated */
    private function enquiryAttributesFromValidated(array $validated): array
    {
        return [
            'child_name' => $validated['child_name'],
            'father_name' => $validated['father_name'] ?? null,
            'date_of_birth' => $validated['date_of_birth'] ?? null,
            'mobile' => $validated['mobile'] ?? null,
            'email' => $validated['email'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'matric_status' => $validated['matric_status'] ?? null,
            'inter_status' => $validated['inter_status'] ?? null,
            'lat_status' => $validated['lat_status'] ?? null,
            'inter_marks_total' => $validated['inter_marks_total'] ?? null,
            'english_i_marks_total' => $validated['english_i_marks_total'] ?? null,
            'english_ii_marks_total' => $validated['english_ii_marks_total'] ?? null,
            'lat_marks_total' => $validated['lat_marks_total'] ?? null,
            'father_occupation' => $validated['father_occupation'] ?? null,
        ];
    }

    public function update(Request $request, Enquiry $enquiry): RedirectResponse
    {
        if (! $request->has('child_name')) {
            $validated = $request->validate([
                'status' => ['required', 'string', Rule::in(array_keys(Enquiry::statusLabels()))],
            ]);
            $enquiry->update($validated);

            return $this->enquiryListRedirect($request, 'Enquiry updated.');
        }

        $this->mergeBlankAcademicTracksAsNull($request);

        $trackKeys = array_keys(Enquiry::academicTrackStatusLabels());

        $validated = $request->validate([
            'child_name' => ['required', 'string', 'max:255'],
            'father_name' => ['nullable', 'string', 'max:255'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'mobile' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'string', Rule::in(array_keys(Enquiry::statusLabels()))],
            'matric_status' => ['nullable', 'string', Rule::in($trackKeys)],
            'inter_status' => ['nullable', 'string', Rule::in($trackKeys)],
            'lat_status' => ['nullable', 'string', Rule::in($trackKeys)],
            ...$this->interviewFieldRules(),
        ]);
        $validated = $this->normalizeInterviewFields($validated);

        $enquiry->update($validated);

        $this->syncEnquiryInterviewFieldsToSessionEntry(
            $enquiry->fresh(),
            $this->interviewSessionForReturn($request),
        );

        return $this->enquiryEditRedirect($request, $enquiry, 'Applicant saved.');
    }

    public function destroy(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $enquiry->delete();

        return $this->enquiryListRedirect($request, 'Enquiry removed.');
    }

    private function enquiryReturnTarget(Request $request): string
    {
        $return = (string) ($request->query('return') ?? $request->input('_return') ?? '');

        return $return === 'interviews' ? 'interviews' : 'enquiries';
    }

    private function enquiryReturnSessionId(Request $request): ?int
    {
        $raw = $request->query('session_id') ?? $request->input('_interview_session_id');
        if ($raw === null || $raw === '') {
            return null;
        }

        return (int) $raw;
    }

    private function interviewSessionForReturn(Request $request): ?InterviewSession
    {
        $sessionId = $this->enquiryReturnSessionId($request);
        if ($sessionId === null || $sessionId <= 0) {
            return null;
        }

        return InterviewSession::query()
            ->where('institute_id', $this->defaultInstitute()->id)
            ->find($sessionId);
    }

    private function enquiryCancelUrl(Request $request): string
    {
        $session = $this->interviewSessionForReturn($request);
        if ($session !== null) {
            return route('interviews.show', $session);
        }

        if ($this->enquiryReturnTarget($request) === 'interviews') {
            return route('interviews.index');
        }

        return route('enquiries.index');
    }

    private function syncEnquiryInterviewFieldsToSessionEntry(Enquiry $enquiry, ?InterviewSession $session): void
    {
        if ($session === null) {
            return;
        }

        InterviewSessionEntry::query()
            ->where('interview_session_id', $session->id)
            ->where('enquiry_id', $enquiry->id)
            ->update([
                'inter_marks' => $enquiry->inter_marks_total,
                'english_i_marks' => $enquiry->english_i_marks_total,
                'english_ii_marks' => $enquiry->english_ii_marks_total,
                'lat_marks' => $enquiry->lat_marks_total,
                'father_occupation' => $enquiry->father_occupation,
            ]);
    }

    private function enquiryListRedirect(Request $request, string $status): RedirectResponse
    {
        $session = $this->interviewSessionForReturn($request);
        if ($session !== null) {
            return redirect()
                ->route('interviews.show', $session)
                ->with('status', $status);
        }

        if ($this->enquiryReturnTarget($request) === 'interviews') {
            return redirect()
                ->route('interviews.index')
                ->with('status', $status);
        }

        return redirect()
            ->route('enquiries.index')
            ->with('status', $status);
    }

    private function enquiryEditRedirect(Request $request, Enquiry $enquiry, string $status): RedirectResponse
    {
        $session = $this->interviewSessionForReturn($request);
        if ($session !== null) {
            return redirect()
                ->route('interviews.show', $session)
                ->with('status', $status);
        }

        if ($this->enquiryReturnTarget($request) === 'interviews') {
            return redirect()
                ->route('interviews.index')
                ->with('status', $status);
        }

        return redirect()
            ->route('enquiries.edit', $enquiry)
            ->with('status', $status);
    }
}
