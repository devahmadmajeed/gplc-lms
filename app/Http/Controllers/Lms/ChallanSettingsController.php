<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ChallanSettingsController extends Controller
{
    use ResolvesDefaultInstitute;

    public const MODE_STUDENT_CHOICE = 'student_choice';

    public const MODE_FIXED = 'fixed';

    public function edit(): View
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        return view('lms.fees.challan-settings', [
            'institute' => $this->defaultInstitute(),
            'modes' => [
                self::MODE_STUDENT_CHOICE => 'Student chooses the due date',
                self::MODE_FIXED => 'Fixed due date for all students',
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $institute = $this->defaultInstitute();

        $validated = $request->validate([
            'student_challan_due_mode' => ['required', Rule::in([self::MODE_STUDENT_CHOICE, self::MODE_FIXED])],
            'student_challan_fixed_due_on' => [
                Rule::requiredIf($request->input('student_challan_due_mode') === self::MODE_FIXED),
                'nullable',
                'date',
            ],
        ]);

        if (! Schema::hasColumn('institutes', 'student_challan_due_mode')) {
            return redirect()
                ->to(staff_route('fees.challan-settings'))
                ->with('status', 'Challan settings could not be saved — database column missing.');
        }

        $mode = $validated['student_challan_due_mode'];
        $institute->student_challan_due_mode = $mode;
        $institute->student_challan_fixed_due_on = $mode === self::MODE_FIXED
            ? $validated['student_challan_fixed_due_on']
            : null;
        $institute->save();

        return redirect()
            ->to(staff_route('fees.challan-settings'))
            ->with('status', 'Challan settings saved.');
    }
}
