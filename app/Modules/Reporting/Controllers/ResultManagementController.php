<?php

namespace App\Modules\Reporting\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AttemptEngine\Models\Attempt;
use App\Modules\Evaluation\Services\ResultRecalculationService;
use App\Modules\Examination\Exceptions\InvalidExamStateException;
use App\Modules\Examination\Models\Exam;
use App\Modules\Reporting\Services\ResultReleaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Teacher Results Console, Pre-Release Preview, Audited Recalculation, and Release Controller (FR-15, FR-17).
 */
final class ResultManagementController extends Controller
{
    public function __construct(
        private readonly ResultReleaseService $releaseService,
        private readonly ResultRecalculationService $recalculation,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Exam::class);

        $data = $this->releaseService->consoleData(
            $request->user(),
            null,
            $request->only(['exam_id', 'search']),
        );

        return view('teacher.results.index', $data);
    }

    public function forExam(Request $request, Exam $exam): View
    {
        Gate::authorize('view', $exam);

        $data = $this->releaseService->consoleData(
            $request->user(),
            $exam,
            $request->only(['search']),
        );

        return view('teacher.results.index', $data);
    }

    public function preview(Request $request, Exam $exam): View
    {
        Gate::authorize('view', $exam);

        return view('teacher.results.preview', $this->releaseService->preReleasePreview($exam));
    }

    public function recalculate(Request $request, Exam $exam): RedirectResponse
    {
        Gate::authorize('view', $exam);

        $count = $this->recalculation->recalculateExam($request->user(), $exam, $request->ip());

        return redirect()
            ->route('teacher.exams.results', $exam)
            ->with('status', "Recalculated {$count} finalized attempt result(s) cleanly.");
    }

    public function releaseExam(Request $request, Exam $exam): RedirectResponse
    {
        Gate::authorize('view', $exam);

        try {
            $count = $this->releaseService->releaseExamResults($request->user(), $exam, $request->ip());
        } catch (InvalidExamStateException $e) {
            throw ValidationException::withMessages(['release' => $e->getMessage()]);
        }

        return redirect()
            ->route('teacher.exams.results', $exam)
            ->with('status', "Released {$count} graded student result(s).");
    }

    public function releaseAttempt(Request $request, Attempt $attempt): RedirectResponse
    {
        $attempt->load('exam');
        Gate::authorize('view', $attempt->exam);

        try {
            $this->releaseService->releaseSingleAttempt($request->user(), $attempt, $request->ip());
        } catch (InvalidExamStateException $e) {
            throw ValidationException::withMessages(['release' => $e->getMessage()]);
        }

        return redirect()
            ->route('teacher.exams.results', $attempt->exam)
            ->with('status', 'Student result released.');
    }
}
