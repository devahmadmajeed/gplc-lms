<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Services\ResultCardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ExamSettingsController extends Controller
{
    use ResolvesDefaultInstitute;

    public function edit(): View
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        return view('lms.exam-settings.index', [
            'institute' => $this->defaultInstitute(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $institute = $this->defaultInstitute();

        $validated = $request->validate([
            'mid_term_pass_mark' => ['nullable', 'numeric', 'min:0', 'max:'.ResultCardService::MID_TERM_TOTAL],
        ]);

        if (Schema::hasColumn('institutes', 'mid_term_pass_mark')) {
            $institute->mid_term_pass_mark = array_key_exists('mid_term_pass_mark', $validated)
                && $validated['mid_term_pass_mark'] !== null
                && $validated['mid_term_pass_mark'] !== ''
                ? round((float) $validated['mid_term_pass_mark'], 2)
                : null;
            $institute->save();
        }

        return redirect()
            ->to(staff_route('exam-settings.index'))
            ->with('status', 'Exam settings saved.');
    }
}
