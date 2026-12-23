<?php

namespace App\Modules\Monitoring\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AttemptEngine\Models\Attempt;
use App\Modules\Examination\Models\Exam;
use App\Modules\Monitoring\Domain\ActivityEventType;
use App\Modules\Monitoring\Requests\LogAttemptEventRequest;
use App\Modules\Monitoring\Services\ActivityLogService;
use App\Modules\Monitoring\Services\AttemptMonitoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Handles student Secure Exam Mode telemetry ingestion and teacher Live Attempts monitoring (FR-11, FR-12, FR-13).
 */
final class AttemptMonitoringController extends Controller
{
    public function __construct(
        private readonly ActivityLogService $activityLogs,
        private readonly AttemptMonitoringService $monitoring,
    ) {}

    public function storeEvent(LogAttemptEventRequest $request, Attempt $attempt): JsonResponse
    {
        Gate::authorize('interact', $attempt);

        $validated = $request->validated();
        $type = ActivityEventType::from((string) $validated['event_type']);

        $result = $this->activityLogs->recordEvent(
            $request->user(),
            $attempt,
            $type,
            $validated['client_event_id'] ?? null,
            (array) ($validated['details'] ?? []),
            $request->ip(),
        );

        $statusCode = (int) ($result['statusCode'] ?? 201);
        unset($result['statusCode']);

        return response()->json($result, $statusCode);
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Exam::class);

        return view('teacher.attempts.index', $this->monitoring->dashboardData(
            $request->user(),
            null,
            $request->only(['exam_id', 'status', 'flagged_only', 'search']),
        ));
    }

    public function forExam(Request $request, Exam $exam): View
    {
        Gate::authorize('view', $exam);

        return view('teacher.attempts.index', $this->monitoring->dashboardData(
            $request->user(),
            $exam,
            $request->only(['status', 'flagged_only', 'search']),
        ));
    }

    public function poll(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Exam::class);

        $examId = $request->filled('exam_id') ? (int) $request->query('exam_id') : null;
        $scopedExam = null;

        if ($examId !== null) {
            $scopedExam = Exam::query()->findOrFail($examId);
            Gate::authorize('view', $scopedExam);
        }

        $data = $this->monitoring->dashboardData(
            $request->user(),
            $scopedExam,
            $request->only(['exam_id', 'status', 'flagged_only', 'search']),
        );

        return response()->json([
            'kpis' => $data['kpis'],
            'poll_interval_seconds' => $data['pollIntervalSeconds'],
            'rows' => collect($data['attempts']->items())->map(fn (Attempt $a): array => [
                'id' => $a->id,
                'student_name' => $a->student?->name,
                'student_email' => $a->student?->email,
                'exam_title' => $a->exam?->title,
                'status' => $a->status->value,
                'status_label' => $a->status->label(),
                'status_variant' => $a->status->badgeVariant(),
                'started_at_utc' => $a->started_at?->format('Y-m-d H:i:s'),
                'effective_end_utc' => $a->effective_end_at?->format('H:i:s'),
                'answers_count' => (int) $a->answers_count,
                'questions_count' => (int) $a->attempt_questions_count,
                'interruption_count' => (int) $a->interruption_count,
                'activity_logs_count' => (int) $a->activity_logs_count,
                'flagged_for_review' => (bool) $a->flagged_for_review,
                'detail_url' => route('teacher.attempts.show', $a),
            ])->values()->all(),
        ]);
    }

    public function show(Request $request, Attempt $attempt): View
    {
        $attempt->load('exam');
        Gate::authorize('view', $attempt->exam);

        return view('teacher.attempts.show', $this->monitoring->attemptTimeline($attempt));
    }

    public function saveReviewNote(Request $request, Attempt $attempt): RedirectResponse
    {
        $attempt->load('exam');
        Gate::authorize('view', $attempt->exam);

        $validated = $request->validate([
            'review_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->monitoring->saveReviewNote($request->user(), $attempt, $validated['review_notes'] ?? null, $request->ip());

        return redirect()
            ->route('teacher.attempts.show', $attempt)
            ->with('status', 'Instructor review note saved.');
    }
}
