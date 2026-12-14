<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\Batch;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TimetableDocument;
use App\Models\TimetableSlot;
use App\Support\StoredPublicPath;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class TimetableController extends Controller
{
    use ResolvesDefaultInstitute;

    public function index(Request $request): View
    {
        $instituteId = $this->defaultInstitute()->id;
        $user = Auth::user();
        $role = (string) ($user?->role ?? 'admin');

        $batchesQuery = Batch::query()
            ->where('institute_id', $instituteId)
            ->where('is_active', true)
            ->with(['academicLevel', 'academicYear']);
        if ($role === 'teacher') {
            $teacherBatchIds = DB::table('batch_subjects')
                ->where(function ($q): void { $id = (int) Auth::id(); $q->where('teacher_user_id', $id)->orWhere('teacher_2_user_id', $id); })
                ->pluck('batch_id')
                ->all();
            $batchesQuery->whereIn('id', $teacherBatchIds);
        } elseif ($role === 'student') {
            $student = Student::query()
                ->with('currentEnrollment')
                ->where('user_id', (int) Auth::id())
                ->first();
            $studentBatchId = $student?->currentEnrollment?->batch_id;
            $batchesQuery->whereIn('id', $studentBatchId ? [$studentBatchId] : [0]);
        }
        $batches = $batchesQuery->orderForPicker()->get();

        $batchId = $request->integer('batch_id');
        if (! $batches->pluck('id')->contains($batchId)) {
            $batchId = $batches->first()?->id;
        }

        $slots = collect();
        $subjects = Subject::query()->where('institute_id', $instituteId)->orderBy('name')->get();
        $documents = collect();
        $hasTimetableDocumentsTable = Schema::hasTable('timetable_documents');

        if ($batchId) {
            $batch = Batch::query()->where('institute_id', $instituteId)->find($batchId);
            if ($batch) {
                $slots = TimetableSlot::query()
                    ->where('batch_id', $batch->id)
                    ->with('subject')
                    ->orderBy('weekday')
                    ->orderBy('period')
                    ->get();
                if ($hasTimetableDocumentsTable) {
                    $documents = TimetableDocument::query()
                        ->where('batch_id', $batch->id)
                        ->with('uploader')
                        ->latest('id')
                        ->get();
                }
            }
        }

        return view('lms.timetable.index', [
            'batches' => $batches,
            'batchId' => $batchId,
            'slots' => $slots,
            'subjects' => $subjects,
            'documents' => $documents,
            'hasTimetableDocumentsTable' => $hasTimetableDocumentsTable,
            'canUploadDocuments' => $user?->isAdmin() || $user?->hasStaffPermission('academic'),
            'weekdayLabels' => TimetableSlot::weekdayLabels(),
        ]);
    }

    public function storeDocument(Request $request): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user?->isAdmin() || $user?->hasStaffPermission('academic'), 403);
        if (! Schema::hasTable('timetable_documents')) {
            return back()->withErrors(['timetable_file' => 'Please run database migrations first (timetable documents table missing).']);
        }
        $instituteId = $this->defaultInstitute()->id;

        $validated = $request->validate([
            'batch_id' => ['required', 'integer', 'exists:batches,id'],
            'title' => ['nullable', 'string', 'max:255'],
            'timetable_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp,gif', 'max:20480'],
        ]);
        $batch = Batch::query()->where('institute_id', $instituteId)->findOrFail((int) $validated['batch_id']);
        $file = $request->file('timetable_file');

        TimetableDocument::query()->create([
            'batch_id' => $batch->id,
            'uploaded_by_user_id' => (int) Auth::id(),
            'title' => $validated['title'] ?? null,
            'file_path' => StoredPublicPath::store($file, 'timetables'),
            'file_mime' => $file->getClientMimeType(),
        ]);

        return redirect()->route('timetable.index', ['batch_id' => $batch->id])->with('status', 'Timetable file uploaded.');
    }

    public function destroyDocument(TimetableDocument $document): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user?->isAdmin() || $user?->hasStaffPermission('academic'), 403);
        if (! Schema::hasTable('timetable_documents')) {
            return back()->withErrors(['timetable_file' => 'Please run database migrations first (timetable documents table missing).']);
        }
        abort_unless((int) $document->batch->institute_id === (int) $this->defaultInstitute()->id, 404);

        $batchId = $document->batch_id;
        if ($document->file_path) {
            StoredPublicPath::delete($document->file_path);
        }
        $document->delete();

        return redirect()->route('timetable.index', ['batch_id' => $batchId])->with('status', 'Timetable file removed.');
    }

    public function store(Request $request): RedirectResponse
    {
        $instituteId = $this->defaultInstitute()->id;

        $validated = $request->validate([
            'batch_id' => ['required', 'integer', 'exists:batches,id'],
            'weekday' => ['required', 'integer', 'between:1,7'],
            'period' => ['required', 'integer', 'between:1,12'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'room' => ['nullable', 'string', 'max:64'],
        ]);

        $batch = Batch::query()->where('institute_id', $instituteId)->findOrFail($validated['batch_id']);

        if ($validated['subject_id'] ?? null) {
            $subject = Subject::query()->where('institute_id', $instituteId)->findOrFail($validated['subject_id']);
            abort_unless((int) $subject->institute_id === (int) $batch->institute_id, 404);
        }

        TimetableSlot::query()->create([
            'batch_id' => $batch->id,
            'subject_id' => $validated['subject_id'] ?? null,
            'weekday' => $validated['weekday'],
            'period' => $validated['period'],
            'room' => $validated['room'] ?? null,
        ]);

        return redirect()
            ->route('timetable.index', ['batch_id' => $batch->id])
            ->with('status', 'Slot added.');
    }

    public function destroy(TimetableSlot $slot): RedirectResponse
    {
        abort_unless(
            (int) $slot->batch->institute_id === (int) $this->defaultInstitute()->id,
            404
        );

        $batchId = $slot->batch_id;
        $slot->delete();

        return redirect()
            ->route('timetable.index', ['batch_id' => $batchId])
            ->with('status', 'Slot removed.');
    }
}
