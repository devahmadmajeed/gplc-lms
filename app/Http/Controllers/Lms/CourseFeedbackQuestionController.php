<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\CourseFeedbackQuestion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CourseFeedbackQuestionController extends Controller
{
    use ResolvesDefaultInstitute;

    public function index(): View
    {
        $questions = CourseFeedbackQuestion::query()
            ->where('institute_id', $this->defaultInstitute()->id)
            ->ordered()
            ->get();

        return view('lms.course-feedback.questions.index', compact('questions'));
    }

    public function create(): View
    {
        return view('lms.course-feedback.questions.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'questions' => ['required', 'array', 'min:1'],
            'questions.*.body' => ['required', 'string', 'max:1000'],
        ]);

        $instituteId = $this->defaultInstitute()->id;

        DB::transaction(function () use ($validated, $instituteId): void {
            foreach ($validated['questions'] as $row) {
                $body = trim((string) ($row['body'] ?? ''));
                if ($body === '') {
                    continue;
                }
                CourseFeedbackQuestion::query()->create([
                    'institute_id' => $instituteId,
                    'body' => $body,
                    'sort_order' => 0,
                    'is_active' => true,
                ]);
            }
        });

        $count = count($validated['questions']);

        return redirect()
            ->route('course-feedback.questions.index')
            ->with('status', $count === 1 ? 'Question added.' : $count.' questions added.');
    }

    public function edit(CourseFeedbackQuestion $question): View
    {
        $this->assertSameInstitute($question);

        return view('lms.course-feedback.questions.edit', compact('question'));
    }

    public function update(Request $request, CourseFeedbackQuestion $question): RedirectResponse
    {
        $this->assertSameInstitute($question);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ]);

        $question->update([
            'body' => trim($validated['body']),
            'is_active' => true,
        ]);

        return redirect()->route('course-feedback.questions.index')->with('status', 'Question updated.');
    }

    public function destroy(CourseFeedbackQuestion $question): RedirectResponse
    {
        $this->assertSameInstitute($question);

        if ($question->answers()->exists()) {
            return redirect()
                ->route('course-feedback.questions.index')
                ->with('error', 'This question already has answers and cannot be deleted.');
        }

        $question->delete();

        return redirect()->route('course-feedback.questions.index')->with('status', 'Question removed.');
    }

    private function assertSameInstitute(CourseFeedbackQuestion $question): void
    {
        abort_unless((int) $question->institute_id === (int) $this->defaultInstitute()->id, 404);
    }
}
