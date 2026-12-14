<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\Enquiry;
use App\Models\InterviewSession;
use App\Models\InterviewSessionEntry;
use App\Support\CollegeLogoForPdf;
use App\Support\InstituteBranding;
use App\Support\InterviewSheetMarks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InterviewSessionController extends Controller
{
    use ResolvesDefaultInstitute;

    public function index(Request $request): View|Response
    {
        $institute = $this->defaultInstitute();
        $date = $request->query('date');
        $commentStatus = $request->query('comment_status');
        $search = trim((string) $request->query('q', ''));

        $sessionApplicants = $this->sessionApplicantsForInstitute((int) $institute->id);

        $sessions = InterviewSession::query()
            ->where('institute_id', $institute->id)
            ->withCount('entries')
            ->with(['entries' => fn ($query) => $query->select('id', 'interview_session_id', 'comment_status')])
            ->when(filled($date), fn ($query) => $query->whereDate('interviewed_on', $date))
            ->when(
                filled($commentStatus),
                fn ($query) => $query->whereHas(
                    'entries',
                    fn ($entryQuery) => $entryQuery->where('comment_status', $commentStatus)
                )
            )
            ->orderByDesc('interviewed_on')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $studentResults = null;
        if ($search !== '') {
            $studentResults = InterviewSessionEntry::query()
                ->select('interview_session_entries.*')
                ->join('interview_sessions', 'interview_sessions.id', '=', 'interview_session_entries.interview_session_id')
                ->where('interview_sessions.institute_id', $institute->id)
                ->whereHas('enquiry', fn ($enquiryQuery) => $this->applyStudentSearch($enquiryQuery, $search))
                ->with(['session', 'enquiry.convertedStudent'])
                ->orderByDesc('interview_sessions.interviewed_on')
                ->orderByDesc('interview_session_entries.id')
                ->paginate(20, ['interview_session_entries.*'], 'student_page')
                ->withQueryString();
        }

        $viewData = [
            'sessions' => $sessions,
            'sessionApplicants' => $sessionApplicants,
            'studentResults' => $studentResults,
            'search' => $search,
            'date' => $date,
            'commentStatus' => $commentStatus,
            'commentStatusLabels' => InterviewSessionEntry::commentStatusLabels(),
            'interviewTotals' => InstituteBranding::interviewSheetTotals(),
            'defaultInterviewDate' => now()->toDateString(),
        ];

        if ($request->ajax()) {
            return response()->view('lms.interviews.partials.index-results', $viewData);
        }

        return view('lms.interviews.index', $viewData);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'enquiry_ids' => ['required', 'array', 'min:1'],
            'enquiry_ids.*' => ['integer', 'exists:enquiries,id'],
            'interviewed_on' => ['nullable', 'date'],
        ]);

        $institute = $this->defaultInstitute();
        $interviewedOn = $validated['interviewed_on'] ?? now()->toDateString();

        $enquiries = Enquiry::query()
            ->where('institute_id', $institute->id)
            ->whereIn('id', $validated['enquiry_ids'])
            ->orderBy('child_name')
            ->orderBy('id')
            ->get();

        abort_if($enquiries->isEmpty(), 404);

        $session = InterviewSession::query()
            ->where('institute_id', $institute->id)
            ->whereDate('interviewed_on', $interviewedOn)
            ->orderByDesc('id')
            ->first();

        $mergedIntoExisting = $session !== null;

        if ($session === null) {
            $session = InterviewSession::query()->create([
                'institute_id' => $institute->id,
                'interviewed_on' => $interviewedOn,
                'created_by_user_id' => $request->user()?->id,
            ]);
        }

        $existingEnquiryIds = $session->entries()
            ->pluck('enquiry_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
        $nextSortOrder = (int) ($session->entries()->max('sort_order') ?? 0);
        $addedCount = 0;

        foreach ($enquiries as $enquiry) {
            if (in_array((int) $enquiry->id, $existingEnquiryIds, true)) {
                continue;
            }

            $nextSortOrder++;
            InterviewSessionEntry::query()->create([
                'interview_session_id' => $session->id,
                'enquiry_id' => $enquiry->id,
                'sort_order' => $nextSortOrder,
                'inter_marks' => $enquiry->inter_marks_total,
                'english_i_marks' => $enquiry->english_i_marks_total,
                'english_ii_marks' => $enquiry->english_ii_marks_total,
                'lat_marks' => $enquiry->lat_marks_total,
                'father_occupation' => $enquiry->father_occupation,
                'comment_status' => null,
            ]);
            $addedCount++;
        }

        if ($addedCount === 0) {
            return redirect()
                ->route('interviews.show', $session)
                ->with('status', 'Selected applicants are already on this interview sheet.');
        }

        $status = $mergedIntoExisting
            ? ($addedCount === 1
                ? 'Applicant added to the interview sheet for this date.'
                : "{$addedCount} applicants added to the interview sheet for this date.")
            : ($addedCount === 1
                ? 'Interview session saved. Add comments below, then save or print.'
                : "Interview session saved with {$addedCount} applicants. Add comments below, then save or print.");

        return redirect()
            ->route('interviews.show', $session)
            ->with('status', $status);
    }

    public function show(InterviewSession $interview): View
    {
        $this->ensureSessionBelongsToInstitute($interview);

        $interview->load([
            'entries' => fn ($query) => $query->orderBy('sort_order')->with(['enquiry.convertedStudent']),
        ]);

        return view('lms.interviews.show', [
            'session' => $interview,
            'commentStatusLabels' => InterviewSessionEntry::commentStatusLabels(),
            'interviewTotals' => InstituteBranding::interviewSheetTotals(),
        ]);
    }

    public function update(Request $request, InterviewSession $interview): RedirectResponse
    {
        $this->ensureSessionBelongsToInstitute($interview);

        $commentKeys = array_keys(InterviewSessionEntry::commentStatusLabels());
        $totals = InstituteBranding::interviewSheetTotals();

        $validated = $request->validate([
            'interviewed_on' => ['required', 'date'],
            'entries' => ['required', 'array'],
            'entries.*.inter_marks' => $this->sessionMarksFieldRules(null),
            'entries.*.english_i_marks' => $this->sessionMarksFieldRules($totals['english_i']),
            'entries.*.english_ii_marks' => $this->sessionMarksFieldRules($totals['english_ii']),
            'entries.*.lat_marks' => $this->sessionMarksFieldRules($totals['lat']),
            'entries.*.father_occupation' => ['nullable', 'string', 'max:255'],
            'entries.*.comment_status' => ['nullable', 'string', Rule::in($commentKeys)],
            'entries.*.comment_other' => ['nullable', 'string', 'max:2000'],
        ]);

        $interview->update([
            'interviewed_on' => $validated['interviewed_on'],
        ]);

        $entries = $interview->entries()->with('enquiry')->get()->keyBy('id');

        foreach ($validated['entries'] as $entryId => $entryData) {
            $entry = $entries->get((int) $entryId);
            if ($entry === null) {
                continue;
            }

            $commentStatus = filled($entryData['comment_status'] ?? null)
                ? (string) $entryData['comment_status']
                : null;
            $commentOther = filled($entryData['comment_other'] ?? null)
                ? trim((string) $entryData['comment_other'])
                : null;

            if ($commentStatus !== InterviewSessionEntry::COMMENT_OTHER) {
                $commentOther = null;
            }

            $marks = [
                'inter_marks' => InterviewSheetMarks::normalize($entryData['inter_marks'] ?? null),
                'english_i_marks' => InterviewSheetMarks::normalize($entryData['english_i_marks'] ?? null),
                'english_ii_marks' => InterviewSheetMarks::normalize($entryData['english_ii_marks'] ?? null),
                'lat_marks' => InterviewSheetMarks::normalize($entryData['lat_marks'] ?? null),
                'father_occupation' => filled($entryData['father_occupation'] ?? null)
                    ? trim((string) $entryData['father_occupation'])
                    : null,
                'comment_status' => $commentStatus,
                'comment_other' => $commentOther,
            ];

            $entry->update($marks);

            if ($entry->enquiry !== null) {
                $entry->enquiry->update([
                    'inter_marks_total' => $marks['inter_marks'],
                    'english_i_marks_total' => $marks['english_i_marks'],
                    'english_ii_marks_total' => $marks['english_ii_marks'],
                    'lat_marks_total' => $marks['lat_marks'],
                    'father_occupation' => $marks['father_occupation'],
                ]);
            }
        }

        return redirect()
            ->route('interviews.index')
            ->with('status', 'Interview session saved.');
    }

    /** @return list<mixed> */
    private function sessionMarksFieldRules(?string $configuredTotal): array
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

                if ($configuredTotal === null || $configuredTotal === '') {
                    return;
                }

                if (! InterviewSheetMarks::exceedsTotal($raw, $configuredTotal)) {
                    return;
                }

                $fail("Marks cannot exceed the total ({$configuredTotal}).");
            },
        ];
    }

    public function destroy(InterviewSession $interview): RedirectResponse
    {
        $this->ensureSessionBelongsToInstitute($interview);

        $applicantCount = $interview->entries()->count();
        $interview->delete();

        $message = $applicantCount === 1
            ? 'Interview sheet deleted. The applicant is back on the start session list.'
            : "Interview sheet deleted. {$applicantCount} applicants are back on the start session list.";

        return redirect()
            ->route('interviews.index')
            ->with('status', $message);
    }

    public function destroyEntry(InterviewSession $interview, InterviewSessionEntry $entry): RedirectResponse
    {
        $this->ensureSessionBelongsToInstitute($interview);

        abort_unless((int) $entry->interview_session_id === (int) $interview->id, 404);

        $applicantName = $entry->enquiry?->child_name ?? 'Applicant';
        $remainingCount = $interview->entries()->whereKeyNot($entry->id)->count();

        $entry->delete();

        if ($remainingCount === 0) {
            $interview->delete();

            return redirect()
                ->route('interviews.index')
                ->with('status', "{$applicantName} removed from the sheet. The empty interview sheet was deleted.");
        }

        return redirect()
            ->route('interviews.show', $interview)
            ->with('status', "{$applicantName} removed from the sheet and is back on the start session list.");
    }

    public function print(InterviewSession $interview): View
    {
        $this->ensureSessionBelongsToInstitute($interview);

        $institute = $this->defaultInstitute();
        $instituteName = filled($institute->brand_display_name)
            ? (string) $institute->brand_display_name
            : (filled($institute->name) ? (string) $institute->name : config('app.name'));

        $interview->load([
            'entries' => fn ($query) => $query->orderBy('sort_order')->with(['enquiry.convertedStudent']),
        ]);

        return view('lms.enquiries.interview-sheet-print', [
            'instituteName' => $instituteName,
            'logoLeftDataUrl' => CollegeLogoForPdf::base64DataUrl(InstituteBranding::attendanceSheetLogoLeftAbsolutePath()),
            'logoRightDataUrl' => CollegeLogoForPdf::base64DataUrl(InstituteBranding::attendanceSheetLogoRightAbsolutePath()),
            'session' => $interview,
            'entries' => $interview->entries,
            'interviewedOn' => $interview->interviewed_on,
            'interviewTotals' => InstituteBranding::interviewSheetTotals(),
        ]);
    }

    private function ensureSessionBelongsToInstitute(InterviewSession $interview): void
    {
        abort_unless(
            (int) $interview->institute_id === (int) $this->defaultInstitute()->id,
            404
        );
    }

    private function applyStudentSearch($query, string $search): void
    {
        $like = '%'.$search.'%';
        $query->where(function ($inner) use ($like): void {
            $inner->where('child_name', 'like', $like)
                ->orWhere('father_name', 'like', $like);
        });
    }

    /**
     * @return list<array{enquiry: Enquiry, kind: string, kind_label: string}>
     */
    private function sessionApplicantsForInstitute(int $instituteId): array
    {
        $pendingIds = $this->pendingSessionEnquiryIds($instituteId);
        $reInterviewIds = array_values(array_diff(
            $this->reInterviewEnquiryIds($instituteId),
            $pendingIds,
        ));

        $reInterview = Enquiry::query()
            ->where('institute_id', $instituteId)
            ->whereIn('id', $reInterviewIds)
            ->with('convertedStudent')
            ->orderBy('child_name')
            ->orderBy('id')
            ->get();

        $notInterviewed = Enquiry::query()
            ->where('institute_id', $instituteId)
            ->whereDoesntHave('interviewSessionEntries')
            ->with('convertedStudent')
            ->orderBy('child_name')
            ->orderBy('id')
            ->get();

        $rows = [];
        foreach ($reInterview as $enquiry) {
            $rows[] = [
                'enquiry' => $enquiry,
                'kind' => 're_interview',
                'kind_label' => 'Re-interview',
            ];
        }
        foreach ($notInterviewed as $enquiry) {
            $rows[] = [
                'enquiry' => $enquiry,
                'kind' => 'not_interviewed',
                'kind_label' => 'Not interviewed',
            ];
        }

        return $rows;
    }

    /** @return list<int> */
    private function pendingSessionEnquiryIds(int $instituteId): array
    {
        return InterviewSessionEntry::query()
            ->join('interview_sessions', 'interview_sessions.id', '=', 'interview_session_entries.interview_session_id')
            ->where('interview_sessions.institute_id', $instituteId)
            ->whereNull('interview_session_entries.comment_status')
            ->pluck('interview_session_entries.enquiry_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /** @return list<int> */
    private function reInterviewEnquiryIds(int $instituteId): array
    {
        return $this->latestEntryEnquiryIdsWithComment($instituteId, InterviewSessionEntry::COMMENT_RE_INTERVIEW);
    }

    /** @return list<int> */
    private function latestEntryEnquiryIdsWithComment(int $instituteId, string $commentStatus): array
    {
        $entries = InterviewSessionEntry::query()
            ->select('interview_session_entries.*')
            ->join('interview_sessions', 'interview_sessions.id', '=', 'interview_session_entries.interview_session_id')
            ->where('interview_sessions.institute_id', $instituteId)
            ->orderByDesc('interview_sessions.interviewed_on')
            ->orderByDesc('interview_session_entries.id')
            ->get()
            ->unique('enquiry_id');

        return $entries
            ->filter(fn (InterviewSessionEntry $entry): bool => $entry->comment_status === $commentStatus)
            ->pluck('enquiry_id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }
}
