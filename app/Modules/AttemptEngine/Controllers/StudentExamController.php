<?php

namespace App\Modules\AttemptEngine\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AttemptEngine\Exceptions\AttemptEligibilityException;
use App\Modules\AttemptEngine\Models\Attempt;
use App\Modules\AttemptEngine\Services\AttemptInitializationService;
use App\Modules\AttemptEngine\Services\AttemptQueryService;
use App\Modules\Examination\Domain\ExamStatus;
use App\Modules\Examination\Models\Exam;
use App\Modules\Examination\Services\ExamAssignmentService;
use App\Modules\Examination\Services\ExamEligibilityService;
use App\Modules\Reporting\Services\AnalyticsQueryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Student Portal controller for assigned examinations, pre-exam briefing, attempt history, and released results (FR-09, FR-17).
 */
final class StudentExamController extends Controller
{
    public function __construct(
        private readonly AttemptInitializationService $initializer,
        private readonly AttemptQueryService $queries,
        private readonly ExamAssignmentService $assignments,
        private readonly ExamEligibilityService $eligibility,
    ) {}

    public function exams(Request $request): View
    {
        $filter = (string) $request->query('filter', 'all');
        $items = $this->initializer->listAssignedForStudent($request->user(), $filter);

        return view('student.exams.index', [
            'items' => $items,
            'filter' => $filter,
        ]);
    }

    public function instructions(Request $request, Exam $exam): View
    {
        $student = $request->user();

        if (! $this->assignments->eligibleStudentsQuery($exam)->where('users.id', $student->id)->exists() || $exam->status !== ExamStatus::Published) {
            abort(403, 'You are not assigned to this examination.');
        }

        $this->queries->reconcileAllExpiredAttempts();

        $exam->load(['creator:id,name', 'subject:id,name', 'examQuestions.questionVersion']);
        $studentAttempts = Attempt::query()
            ->where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->orderByDesc('attempt_number')
            ->get();

        $activeAttempt = $studentAttempts->first(fn (Attempt $a) => $a->isInProgress());
        $completedCount = $studentAttempts->filter(fn (Attempt $a) => $a->status->isFinalized())->count();
        $access = $this->eligibility->evaluateAccess($exam, $student, $completedCount, $activeAttempt !== null);

        $mcqCount = $exam->examQuestions->filter(fn ($eq) => $eq->questionVersion->type->isObjective())->count();
        $writtenCount = $exam->examQuestions->count() - $mcqCount;

        return view('student.exams.instructions', [
            'exam' => $exam,
            'access' => $access,
            'activeAttempt' => $activeAttempt,
            'completedCount' => $completedCount,
            'questionCount' => $exam->examQuestions->count(),
            'mcqCount' => $mcqCount,
            'writtenCount' => $writtenCount,
        ]);
    }

    public function start(Request $request, Exam $exam): RedirectResponse
    {
        $student = $request->user();

        if (! $this->assignments->eligibleStudentsQuery($exam)->where('users.id', $student->id)->exists()) {
            abort(403, 'You are not assigned to this examination.');
        }

        $request->validate([
            'readiness_confirmed' => ['required', 'accepted'],
        ], [
            'readiness_confirmed.accepted' => 'You must confirm readiness and examination rules before starting.',
        ]);

        try {
            $attempt = $this->initializer->startOrResume($student, $exam, $request->ip());
        } catch (AttemptEligibilityException $e) {
            return redirect()
                ->route('student.exams.instructions', $exam)
                ->with('error', $e->getMessage());
        }

        return redirect()->route('attempts.show', $attempt);
    }

    public function history(Request $request): View
    {
        $this->queries->reconcileAllExpiredAttempts();

        return view('student.exams.history', [
            'attempts' => $this->queries->studentAttemptHistory($request->user()),
        ]);
    }

    public function results(Request $request, AnalyticsQueryService $analytics): View
    {
        $this->queries->reconcileAllExpiredAttempts();

        return view('student.exams.results', [
            'attempts' => $this->queries->studentReleasedResults($request->user()),
            'performance' => $analytics->studentPerformanceAnalytics($request->user()),
        ]);
    }

    public function showResult(Request $request, Attempt $attempt): View
    {
        $attempt->load(['exam.subject', 'result', 'attemptQuestions.questionVersion.options', 'attemptQuestions.answer.feedback']);
        Gate::authorize('viewReleasedResult', $attempt);

        return view('student.exams.result-detail', [
            'attempt' => $attempt,
            'result' => $attempt->result,
            'exam' => $attempt->exam,
            'showReview' => (bool) $attempt->exam->policySetting('show_answer_review_on_release', false),
        ]);
    }
}
