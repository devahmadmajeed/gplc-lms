<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\Announcement;
use App\Models\Batch;
use App\Models\CourseFeedbackAssignment;
use App\Models\CourseFeedbackQuestion;
use App\Support\SemesterLabel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CourseFeedbackAssignmentController extends Controller
{
    use ResolvesDefaultInstitute;

    public function index(): View
    {
        $institute = $this->defaultInstitute();

        $assignments = CourseFeedbackAssignment::query()
            ->where('institute_id', $institute->id)
            ->with(['academicYear', 'academicLevel'])
            ->withCount('submissions')
            ->orderByDesc('assigned_at')
            ->orderByDesc('id')
            ->get();

        $questionCount = CourseFeedbackQuestion::query()
            ->where('institute_id', $institute->id)
            ->active()
            ->count();

        return view('lms.course-feedback.assignments.index', compact('assignments', 'questionCount'));
    }

    public function create(): View
    {
        $institute = $this->defaultInstitute();

        abort_unless(
            CourseFeedbackQuestion::query()->where('institute_id', $institute->id)->active()->exists(),
            403,
            'Add active feedback questions before assigning.'
        );

        return view('lms.course-feedback.assignments.create', [
            'semesterOptions' => $this->activeSemesterOptions($institute->id),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $institute = $this->defaultInstitute();

        if (! CourseFeedbackQuestion::query()->where('institute_id', $institute->id)->active()->exists()) {
            throw ValidationException::withMessages([
                'academic_year_id' => 'Add at least one active question before assigning feedback.',
            ]);
        }

        $validated = $request->validate([
            'academic_year_id' => [
                'required',
                'integer',
                Rule::exists('academic_years', 'id')->where(fn ($q) => $q->where('institute_id', $institute->id)),
            ],
            'academic_level_id' => [
                'required',
                'integer',
                Rule::exists('academic_levels', 'id')->where(fn ($q) => $q->where('institute_id', $institute->id)),
            ],
            'title' => ['nullable', 'string', 'max:255'],
            'expires_at' => ['required', 'date', 'after:now'],
        ]);

        $yearId = (int) $validated['academic_year_id'];
        $levelId = (int) $validated['academic_level_id'];
        $expiresAt = \Carbon\Carbon::parse($validated['expires_at']);

        $batchIds = Batch::query()
            ->where('institute_id', $institute->id)
            ->where('academic_year_id', $yearId)
            ->where('academic_level_id', $levelId)
            ->active()
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($batchIds === []) {
            throw ValidationException::withMessages([
                'academic_level_id' => 'Choose an active semester (with at least one active section).',
            ]);
        }

        $exists = CourseFeedbackAssignment::query()
            ->where('institute_id', $institute->id)
            ->where('academic_year_id', $yearId)
            ->where('academic_level_id', $levelId)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'academic_level_id' => 'Feedback is already assigned for this semester.',
            ]);
        }

        DB::transaction(function () use ($institute, $yearId, $levelId, $validated, $expiresAt, $batchIds): void {
            $assignment = CourseFeedbackAssignment::query()->create([
                'institute_id' => $institute->id,
                'academic_year_id' => $yearId,
                'academic_level_id' => $levelId,
                'title' => filled($validated['title'] ?? null) ? trim($validated['title']) : null,
                'is_open' => true,
                'created_by_user_id' => Auth::id(),
                'assigned_at' => now(),
                'expires_at' => $expiresAt,
            ]);

            $title = 'Course feedback — '.$assignment->displayTitle();
            $announcement = Announcement::query()->create([
                'institute_id' => $institute->id,
                'title' => $title,
                'type' => Announcement::TYPE_STUDENTS,
                'body' => 'Please submit course feedback for your subjects. Open Feedback from the side menu or use the link below. Deadline: '.$expiresAt->format('d M Y H:i').'.',
                'link_url' => route('student.feedback.index'),
                'published_at' => now(),
                'expires_at' => $expiresAt,
                'is_active' => true,
                'created_by_user_id' => Auth::id(),
            ]);
            $announcement->batches()->sync($batchIds);

            $assignment->update(['announcement_id' => $announcement->id]);
        });

        return redirect()
            ->route('course-feedback.assignments.index')
            ->with('status', 'Feedback assigned. Students will see it in Announcements and Notifications until the expiry date.');
    }

    public function toggle(CourseFeedbackAssignment $assignment): RedirectResponse
    {
        $this->assertSameInstitute($assignment);

        $opening = ! $assignment->is_open;
        $assignment->update(['is_open' => $opening]);

        if ($assignment->announcement_id) {
            $announcement = Announcement::query()->find($assignment->announcement_id);
            if ($announcement !== null) {
                if ($opening) {
                    $announcement->update([
                        'expires_at' => $assignment->expires_at,
                        'published_at' => $announcement->published_at ?? now(),
                    ]);
                } else {
                    $announcement->update(['expires_at' => now()->subMinute()]);
                }
            }
        }

        return redirect()
            ->route('course-feedback.assignments.index')
            ->with('status', $opening ? 'Feedback opened for students.' : 'Feedback closed for students.');
    }

    public function destroy(CourseFeedbackAssignment $assignment): RedirectResponse
    {
        $this->assertSameInstitute($assignment);

        if ($assignment->submissions()->exists()) {
            return redirect()
                ->route('course-feedback.assignments.index')
                ->with('error', 'This assignment has responses. Close it instead of deleting.');
        }

        $announcementId = $assignment->announcement_id;
        $assignment->delete();
        if ($announcementId) {
            Announcement::query()->whereKey($announcementId)->delete();
        }

        return redirect()
            ->route('course-feedback.assignments.index')
            ->with('status', 'Assignment removed.');
    }

    /** @return list<object{year_id:int,level_id:int,label:string}> */
    private function activeSemesterOptions(int $instituteId): array
    {
        $batches = Batch::query()
            ->where('institute_id', $instituteId)
            ->active()
            ->with(['academicYear', 'academicLevel'])
            ->get();

        $seen = [];
        $options = [];

        foreach ($batches as $batch) {
            $yearId = (int) $batch->academic_year_id;
            $levelId = (int) $batch->academic_level_id;
            $key = $yearId.':'.$levelId;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            $year = trim((string) ($batch->academicYear?->title ?? ''));
            $semester = SemesterLabel::romanizeSemesterInText(trim((string) ($batch->academicLevel?->name ?? '')));
            $label = trim(($year !== '' ? $year.' · ' : '').($semester !== '' ? $semester : 'Semester'));

            $options[] = (object) [
                'year_id' => $yearId,
                'level_id' => $levelId,
                'label' => $label,
                'level_sort' => (int) ($batch->academicLevel?->sort_order ?? 0),
            ];
        }

        usort($options, function ($a, $b) {
            $y = strcmp($b->label, $a->label);

            return $y !== 0 ? $y : ($a->level_sort <=> $b->level_sort);
        });

        return $options;
    }

    private function assertSameInstitute(CourseFeedbackAssignment $assignment): void
    {
        abort_unless((int) $assignment->institute_id === (int) $this->defaultInstitute()->id, 404);
    }
}
