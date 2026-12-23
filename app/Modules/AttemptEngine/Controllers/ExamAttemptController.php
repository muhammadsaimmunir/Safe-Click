<?php

namespace App\Modules\AttemptEngine\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AttemptEngine\Models\Attempt;
use App\Modules\AttemptEngine\Models\AttemptQuestion;
use App\Modules\AttemptEngine\Requests\SaveAutosaveRequest;
use App\Modules\AttemptEngine\Services\AttemptQueryService;
use App\Modules\AttemptEngine\Services\AttemptSubmissionService;
use App\Modules\AttemptEngine\Services\AutosaveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Exam Room controller serving distraction-free attempts, autosave sync, and idempotent submission (FR-09, FR-10, FR-14).
 */
final class ExamAttemptController extends Controller
{
    public function __construct(
        private readonly AttemptQueryService $queries,
        private readonly AutosaveService $autosave,
        private readonly AttemptSubmissionService $submission,
    ) {}

    public function show(Request $request, Attempt $attempt): View|RedirectResponse
    {
        Gate::authorize('interact', $attempt);

        $attempt = $this->queries->reconcileIfExpired($attempt, $request->ip());

        if ($attempt->status->isFinalized()) {
            return redirect()->route('attempts.confirmation', $attempt);
        }

        return view('student.exam-room', [
            'attempt' => $attempt->load('exam'),
            'payload' => $this->queries->buildExamRoomPayload($attempt),
        ]);
    }

    public function questions(Request $request, Attempt $attempt): JsonResponse
    {
        Gate::authorize('interact', $attempt);

        $attempt = $this->queries->reconcileIfExpired($attempt, $request->ip());

        if ($attempt->status->isFinalized()) {
            return response()->json([
                'status' => $attempt->status->value,
                'error' => 'attempt_already_finalized',
                'redirect_url' => route('attempts.confirmation', $attempt),
            ], 409);
        }

        return response()->json($this->queries->buildExamRoomPayload($attempt));
    }

    public function saveAnswer(SaveAutosaveRequest $request, Attempt $attempt): JsonResponse
    {
        Gate::authorize('interact', $attempt);

        $response = $this->autosave->saveAnswer($request->user(), $attempt, $request->validated(), $request->ip());
        $statusCode = (int) ($response['statusCode'] ?? 200);
        unset($response['statusCode']);

        return response()->json($response, $statusCode);
    }

    public function toggleReview(Request $request, Attempt $attempt, AttemptQuestion $attemptQuestion): JsonResponse
    {
        Gate::authorize('interact', $attempt);

        $validated = $request->validate([
            'is_marked_for_review' => ['required', 'boolean'],
        ]);

        $response = $this->autosave->toggleReview(
            $request->user(),
            $attempt,
            $attemptQuestion,
            (bool) $validated['is_marked_for_review'],
            $request->ip(),
        );

        $statusCode = (int) ($response['statusCode'] ?? 200);
        unset($response['statusCode']);

        return response()->json($response, $statusCode);
    }

    public function submit(Request $request, Attempt $attempt): JsonResponse|RedirectResponse
    {
        Gate::authorize('interact', $attempt);

        $requestedReason = (string) $request->input('reason', 'manual');
        $reason = in_array($requestedReason, ['manual', 'timer_expired'], true) ? $requestedReason : 'manual';

        $submitted = $this->submission->submit($attempt, $reason, $request->ip());

        if ($request->expectsJson()) {
            return response()->json([
                'status' => $submitted->status->value,
                'submitted_at_utc' => $submitted->submitted_at?->toIso8601String(),
                'redirect_url' => route('attempts.confirmation', $submitted),
            ]);
        }

        return redirect()->route('attempts.confirmation', $submitted);
    }

    public function confirmation(Request $request, Attempt $attempt): View|RedirectResponse
    {
        Gate::authorize('interact', $attempt);

        $attempt = $this->queries->reconcileIfExpired($attempt, $request->ip());

        if ($attempt->isInProgress()) {
            return redirect()->route('attempts.show', $attempt);
        }

        $attempt->load(['exam.subject', 'result']);

        return view('student.exams.confirmation', [
            'attempt' => $attempt,
            'exam' => $attempt->exam,
            'result' => $attempt->result,
        ]);
    }
}
