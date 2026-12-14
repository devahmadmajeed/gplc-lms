<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Http\Controllers\Lms\Concerns\UpdatesTeacherProfileFields;
use App\Models\Batch;
use App\Models\Subject;
use App\Models\User;
use App\Services\TeacherResignationService;
use App\Support\PortalCredentials;
use App\Support\StoredPublicPath;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TeacherController extends Controller
{
    use ResolvesDefaultInstitute;
    use UpdatesTeacherProfileFields;

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status', 'active');
        if (! in_array($status, ['active', 'resigned', 'all'], true)) {
            $status = 'active';
        }

        $query = User::query()->where('role', 'teacher');

        if ($status === 'active') {
            $query->whereNull('resigned_at');
        } elseif ($status === 'resigned') {
            $query->whereNotNull('resigned_at');
        }

        if ($q !== '') {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $query->where(function ($w) use ($like): void {
                $w->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like);
            });
        }

        $teachers = $query
            ->orderBy('name')
            ->orderBy('email')
            ->paginate(30)
            ->withQueryString();

        return view('lms.teachers.index', compact('teachers', 'q', 'status'));
    }

    public function create(): View
    {
        return view('lms.teachers.create', $this->teachingFormData());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedTeacherProfile($request);
        $teaching = $this->validatedTeachingAssignments($request);

        $plain = $data['password'] ?? null;
        if ($plain === null || $plain === '') {
            $plain = Str::password(12, symbols: false);
        }

        $picturePath = null;
        if ($request->hasFile('photo')) {
            $picturePath = StoredPublicPath::store($request->file('photo'), 'teachers/photos');
        }

        DB::transaction(function () use ($data, $plain, $picturePath, $teaching): void {
            $teacher = new User(array_merge($this->teacherProfileAttributes($data), [
                'name' => $data['name'],
                'email' => $data['email'] !== '' ? $data['email'] : null,
                'role' => 'teacher',
                'picture_path' => $picturePath,
            ]));
            PortalCredentials::applyPassword($teacher, $plain);
            $teacher->save();
            $this->syncTeachingAssignments($teacher, $teaching);
        });

        return redirect()
            ->route('teachers.index')
            ->with('new_teacher_credentials', [
                'name' => $data['name'],
                'password' => $plain,
            ])
            ->with('status', 'Teacher account created. Sign-in uses name + password (also saved on the teacher profile).');
    }

    public function edit(User $user): View
    {
        $this->assertTeacherUser($user);

        return view('lms.teachers.edit', array_merge(
            compact('user'),
            $this->teachingFormData($user),
        ));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->assertTeacherUser($user);

        $data = $this->validatedTeacherProfile($request, $user);
        $teaching = $user->hasResigned() ? [] : $this->validatedTeachingAssignments($request);

        $picturePath = $user->picture_path;
        if ($request->boolean('remove_photo')) {
            if ($user->picture_path) {
                StoredPublicPath::delete($user->picture_path);
            }
            $picturePath = null;
        } elseif ($request->hasFile('photo')) {
            if ($user->picture_path) {
                StoredPublicPath::delete($user->picture_path);
            }
            $picturePath = StoredPublicPath::store($request->file('photo'), 'teachers/photos');
        }

        DB::transaction(function () use ($user, $data, $picturePath, $teaching): void {
            $user->fill(array_merge($this->teacherProfileAttributes($data), [
                'name' => $data['name'],
                'email' => $data['email'] !== '' ? $data['email'] : null,
                'picture_path' => $picturePath,
            ]));
            if (! empty($data['password'])) {
                PortalCredentials::applyPassword($user, $data['password']);
            }
            $user->save();
            $this->syncTeachingAssignments($user, $teaching);
        });

        return redirect()
            ->route('teachers.edit', $user)
            ->with('status', 'Teacher updated.');
    }

    public function destroy(User $teacher): RedirectResponse
    {
        $this->assertTeacherUser($teacher);

        DB::transaction(function () use ($teacher): void {
            if ($teacher->picture_path) {
                StoredPublicPath::delete($teacher->picture_path);
            }
            $teacher->delete();
        });

        return redirect()
            ->route('teachers.index')
            ->with('status', 'Teacher deleted.');
    }

    public function resign(User $user, TeacherResignationService $resignation): RedirectResponse
    {
        $this->assertTeacherUser($user);

        $summary = $resignation->resign($user);

        $parts = [
            'Teacher marked as resigned.',
            $summary['subjects_cleared'].' class/subject assignment(s) cleared.',
        ];
        if ($summary['materials_merged'] > 0) {
            $parts[] = 'Important study materials merged into the remaining teacher for '.$summary['materials_merged'].' hub(s).';
        }
        if ($summary['subjects_without_co_teacher'] > 0) {
            $parts[] = $summary['subjects_without_co_teacher'].' subject(s) had no co-teacher (materials stay with this account, hidden from students).';
        }
        $parts[] = 'Other content (assignments, quizzes, outlines, marksheets) stays on record for admin; students only see the on-duty teacher.';

        return redirect()
            ->route('teachers.edit', $user)
            ->with('status', implode(' ', $parts));
    }

    public function accountsIndex(Request $request): RedirectResponse
    {
        return redirect()->route('teachers.index', $request->only(['q']));
    }

    public function accountsUpdate(Request $request, User $user): RedirectResponse
    {
        $this->assertTeacherUser($user);

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:4', 'max:255'],
        ]);

        PortalCredentials::applyPassword($user, $validated['password']);
        $user->save();

        return redirect()
            ->route('teachers.index', $request->only(['q']))
            ->with('status', 'Password updated for '.$user->name.'.');
    }

    /** @return array{batches: \Illuminate\Support\Collection, subjectsByBatch: array<string, list<array{id:int,name:string}>>, teachingRows: list<array{batch_id:string,subject_id:string}>} */
    private function teachingFormData(?User $teacher = null): array
    {
        $instituteId = (int) $this->defaultInstitute()->id;
        $batches = Batch::forDropdown($instituteId);
        $allSubjects = Subject::query()
            ->where('institute_id', $instituteId)
            ->orderBy('name')
            ->get()
            ->map(fn (Subject $subject): array => [
                'id' => (int) $subject->id,
                'name' => (string) $subject->name,
            ])
            ->values()
            ->all();

        $subjectsByBatch = [];
        foreach ($batches as $batch) {
            $subjectsByBatch[(string) $batch->id] = $allSubjects;
        }

        $teachingRows = [['batch_id' => '', 'subject_id' => '']];
        if ($teacher !== null) {
            $rows = DB::table('batch_subjects')
                ->where(function ($q) use ($teacher): void {
                    $q->where('teacher_user_id', $teacher->id)
                        ->orWhere('teacher_2_user_id', $teacher->id);
                })
                ->orderBy('batch_id')
                ->orderBy('subject_id')
                ->get(['batch_id', 'subject_id']);

            if ($rows->isNotEmpty()) {
                $teachingRows = $rows->map(fn ($row): array => [
                    'batch_id' => (string) $row->batch_id,
                    'subject_id' => (string) $row->subject_id,
                ])->values()->all();
            }
        }

        return compact('batches', 'subjectsByBatch', 'teachingRows');
    }

    /** @return list<array{batch_id:int,subject_id:int}> */
    private function validatedTeachingAssignments(Request $request): array
    {
        $validated = $request->validate([
            'teaching' => ['nullable', 'array'],
            'teaching.*.batch_id' => ['nullable', 'integer', 'exists:batches,id'],
            'teaching.*.subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
        ]);

        $instituteId = (int) $this->defaultInstitute()->id;
        $rows = [];
        $seen = [];

        foreach ((array) ($validated['teaching'] ?? []) as $row) {
            $batchId = (int) ($row['batch_id'] ?? 0);
            $subjectId = (int) ($row['subject_id'] ?? 0);
            if ($batchId === 0 && $subjectId === 0) {
                continue;
            }
            if ($batchId === 0 || $subjectId === 0) {
                throw ValidationException::withMessages([
                    'teaching' => 'Each teaching row needs both a class and a subject.',
                ]);
            }

            Batch::query()->where('institute_id', $instituteId)->findOrFail($batchId);
            Subject::query()->where('institute_id', $instituteId)->findOrFail($subjectId);

            $key = $batchId.':'.$subjectId;
            if (isset($seen[$key])) {
                throw ValidationException::withMessages([
                    'teaching' => 'Duplicate class/subject rows are not allowed.',
                ]);
            }
            $seen[$key] = true;

            $rows[] = [
                'batch_id' => $batchId,
                'subject_id' => $subjectId,
            ];
        }

        return $rows;
    }

    /** @param  list<array{batch_id:int,subject_id:int}>  $assignments */
    private function syncTeachingAssignments(User $teacher, array $assignments): void
    {
        $teacherId = (int) $teacher->id;
        $desired = [];
        foreach ($assignments as $row) {
            $desired[$row['batch_id'].':'.$row['subject_id']] = true;
        }

        $current = DB::table('batch_subjects')
            ->where(function ($q) use ($teacherId): void {
                $q->where('teacher_user_id', $teacherId)
                    ->orWhere('teacher_2_user_id', $teacherId);
            })
            ->get(['id', 'batch_id', 'subject_id', 'teacher_user_id', 'teacher_2_user_id']);

        foreach ($current as $row) {
            $key = $row->batch_id.':'.$row->subject_id;
            if (! isset($desired[$key])) {
                $update = [];
                if ((int) $row->teacher_user_id === $teacherId) {
                    $update['teacher_user_id'] = null;
                }
                if ((int) $row->teacher_2_user_id === $teacherId) {
                    $update['teacher_2_user_id'] = null;
                }
                if ($update !== []) {
                    DB::table('batch_subjects')->where('id', $row->id)->update($update);
                }
            }
        }

        $now = now();
        foreach (array_keys($desired) as $key) {
            [$batchId, $subjectId] = array_map('intval', explode(':', $key));
            $pivot = DB::table('batch_subjects')
                ->where('batch_id', $batchId)
                ->where('subject_id', $subjectId)
                ->first();

            if ($pivot === null) {
                DB::table('batch_subjects')->insert([
                    'batch_id' => $batchId,
                    'subject_id' => $subjectId,
                    'teacher_user_id' => $teacherId,
                    'teacher_2_user_id' => null,
                    'teacher_name' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                continue;
            }

            $primaryId = (int) ($pivot->teacher_user_id ?? 0);
            $secondaryId = (int) ($pivot->teacher_2_user_id ?? 0);

            if ($primaryId === $teacherId || $secondaryId === $teacherId) {
                continue;
            }

            if ($primaryId === 0) {
                DB::table('batch_subjects')->where('id', $pivot->id)->update([
                    'teacher_user_id' => $teacherId,
                    'updated_at' => $now,
                ]);

                continue;
            }

            if ($secondaryId === 0) {
                DB::table('batch_subjects')->where('id', $pivot->id)->update([
                    'teacher_2_user_id' => $teacherId,
                    'updated_at' => $now,
                ]);

                continue;
            }

            throw ValidationException::withMessages([
                'teaching' => 'That class/subject already has two teachers assigned.',
            ]);
        }
    }

    private function assertTeacherUser(User $user): void
    {
        abort_unless($user->role === 'teacher', 404);
    }
}
