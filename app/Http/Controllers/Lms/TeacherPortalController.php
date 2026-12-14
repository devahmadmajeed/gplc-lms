<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\UpdatesTeacherProfileFields;
use App\Models\Announcement;
use App\Models\Batch;
use App\Models\Institute;
use App\Models\User;
use App\Support\PortalCredentials;
use App\Support\StoredPublicPath;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class TeacherPortalController extends Controller
{
    use UpdatesTeacherProfileFields;

    public function dashboard(): View
    {
        $institute = Institute::query()->first();
        $portalAnnouncements = $institute !== null
            ? $this->portalAnnouncementsForTeacher((int) Auth::id(), (int) $institute->id)
            : collect();

        $teachingAssignmentCount = (int) DB::table('batch_subjects')
            ->where(function ($q): void { $id = (int) Auth::id(); $q->where('teacher_user_id', $id)->orWhere('teacher_2_user_id', $id); })
            ->count();

        return view('lms.teacher.dashboard', compact('portalAnnouncements', 'teachingAssignmentCount'));
    }

    public function profile(): View
    {
        abort_unless(Auth::user()?->isTeacher(), 403);

        /** @var User $user */
        $user = User::query()->findOrFail((int) Auth::id());
        $assignments = $this->teachingAssignmentsForUser((int) Auth::id());
        $assignments = $this->attachClassLabelsToAssignments($assignments);
        $institute = Institute::query()->first();
        $portalAnnouncements = $institute !== null
            ? $this->portalAnnouncementsForTeacher((int) Auth::id(), (int) $institute->id)
            : collect();

        return view('lms.teacher.profile', compact('user', 'assignments', 'portalAnnouncements'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        abort_unless(Auth::user()?->isTeacher(), 403);

        /** @var User $user */
        $user = User::query()->findOrFail((int) Auth::id());

        $data = $this->validatedTeacherProfile($request, $user, lockName: true);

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

        $user->fill(array_merge($this->teacherProfileAttributes($data), [
            'name' => $data['name'],
            'email' => $data['email'] !== '' ? $data['email'] : null,
            'picture_path' => $picturePath,
        ]));
        $user->save();

        return redirect()
            ->route('teacher.profile')
            ->with('status', 'Your profile has been updated.');
    }

    public function editPassword(): View
    {
        abort_unless(Auth::user()?->isTeacher(), 403);

        return view('lms.teacher.change-password');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        abort_unless(Auth::user()?->isTeacher(), 403);

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:4', 'max:255'],
        ]);

        /** @var User $user */
        $user = User::query()->findOrFail((int) Auth::id());

        if (! Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Your current password is incorrect.']);
        }

        PortalCredentials::savePassword($user, $data['password']);

        return redirect()
            ->route('teacher.change-password')
            ->with('status', 'Your password has been updated.');
    }

    /** @return Collection<int, Announcement> */
    private function portalAnnouncementsForTeacher(int $userId, int $instituteId): Collection
    {
        $batchIds = DB::table('batch_subjects as bs')
            ->join('batches as b', 'b.id', '=', 'bs.batch_id')
            ->where(function ($q) use ($userId): void { $q->where('bs.teacher_user_id', $userId)->orWhere('bs.teacher_2_user_id', $userId); })
            ->where('b.institute_id', $instituteId)
            ->pluck('b.id');

        $now = now();

        return Announcement::query()
            ->where('institute_id', $instituteId)
            ->ofType(Announcement::TYPE_TEACHERS)
            ->visibleOnPortal($now)
            ->where(function ($q) use ($batchIds) {
                $q->whereDoesntHave('batches');
                if ($batchIds->isNotEmpty()) {
                    $q->orWhereHas('batches', fn ($bq) => $bq->whereIn('batches.id', $batchIds));
                }
            })
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(15)
            ->get();
    }

    /** @return Collection<int, object> */
    private function teachingAssignmentsForUser(int $userId): Collection
    {
        $institute = Institute::query()->first();
        if ($institute === null) {
            return collect();
        }

        $instituteId = $institute->id;

        return DB::table('batch_subjects as bs')
            ->join('batches as b', 'b.id', '=', 'bs.batch_id')
            ->join('subjects as s', 's.id', '=', 'bs.subject_id')
            ->leftJoin('academic_years as ay', 'ay.id', '=', 'b.academic_year_id')
            ->leftJoin('academic_levels as al', 'al.id', '=', 'b.academic_level_id')
            ->where(function ($q) use ($userId): void { $q->where('bs.teacher_user_id', $userId)->orWhere('bs.teacher_2_user_id', $userId); })
            ->where('b.institute_id', $instituteId)
            ->orderByDesc('ay.starts_on')
            ->orderBy('b.name')
            ->orderBy('s.name')
            ->select([
                'b.id as batch_id',
                'b.name as section_name',
                's.id as subject_id',
                's.name as subject_name',
                'ay.title as year_title',
                'al.name as level_name',
                'bs.teacher_name',
            ])
            ->get();
    }

    /** @param  Collection<int, object>  $assignments */
    private function attachClassLabelsToAssignments(Collection $assignments): Collection
    {
        $batchIds = $assignments->pluck('batch_id')->map(fn ($id) => (int) $id)->unique()->filter()->all();
        $labels = Batch::query()
            ->with(['academicLevel', 'academicYear'])
            ->whereIn('id', $batchIds)
            ->get()
            ->mapWithKeys(fn (Batch $batch): array => [(int) $batch->id => $batch->displayLabel()]);

        return $assignments->map(function (object $row) use ($labels): object {
            $row->class_label = $labels->get((int) ($row->batch_id ?? 0), '—');

            return $row;
        });
    }
}
