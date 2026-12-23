<?php

namespace App\Modules\Evaluation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AttemptEngine\Models\Answer;
use App\Modules\AttemptEngine\Models\AttemptQuestion;
use App\Modules\Evaluation\Requests\GradeWrittenAnswerRequest;
use App\Modules\Evaluation\Services\WrittenEvaluationService;
use App\Modules\Examination\Exceptions\InvalidExamStateException;
use App\Modules\Examination\Models\Exam;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Teacher Written Evaluation queue & grading workspace controller (FR-16).
 */
final class WrittenEvaluationController extends Controller
{
    public function __construct(
        private readonly WrittenEvaluationService $writtenEvaluation,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Exam::class);

        $data = $this->writtenEvaluation->gradingWorkspaceData(
            $request->user(),
            $request->only(['exam_id', 'status', 'search', 'item']),
        );

        return view('teacher.evaluation.index', $data);
    }

    public function gradeWritten(GradeWrittenAnswerRequest $request, AttemptQuestion $attemptQuestion): RedirectResponse
    {
        $attemptQuestion->load('attempt.exam');
        Gate::authorize('view', $attemptQuestion->attempt->exam);

        try {
            $this->writtenEvaluation->gradeAttemptQuestion(
                $request->user(),
                $attemptQuestion,
                (float) $request->input('marks'),
                $request->input('feedback_text'),
                $request->ip(),
            );
        } catch (InvalidExamStateException $e) {
            throw ValidationException::withMessages(['marks' => $e->getMessage()]);
        }

        $nextId = $request->input('next_item_id');
        $params = array_filter([
            'exam_id' => $request->input('filter_exam_id'),
            'status' => $request->input('filter_status'),
            'item' => filled($nextId) ? (int) $nextId : $attemptQuestion->id,
        ]);

        return redirect()
            ->route('teacher.evaluation.index', $params)
            ->with('status', 'Written grade and feedback saved.');
    }

    public function gradeByAnswer(GradeWrittenAnswerRequest $request, Answer $answer): RedirectResponse
    {
        $answer->load('attemptQuestion');

        return $this->gradeWritten($request, $answer->attemptQuestion);
    }
}
