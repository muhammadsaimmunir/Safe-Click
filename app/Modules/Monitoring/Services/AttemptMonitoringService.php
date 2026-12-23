<?php

namespace App\Modules\Monitoring\Services;

use App\Models\User;
use App\Modules\AttemptEngine\Domain\AttemptStatus;
use App\Modules\AttemptEngine\Models\Attempt;
use App\Modules\AttemptEngine\Services\AttemptQueryService;
use App\Modules\Auth\Domain\UserRole;
use App\Modules\Examination\Models\Exam;
use App\Modules\Governance\Contracts\AuditLoggerInterface;
use App\Modules\Governance\Contracts\SystemSettingsInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Provides authorized teacher live-attempt monitoring, polling metrics, and non-accusatory activity timelines (FR-12, BR-08).
 */
final class AttemptMonitoringService
{
    public function __construct(
        private readonly AttemptQueryService $attemptQueries,
        private readonly SystemSettingsInterface $settings,
        private readonly AuditLoggerInterface $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function dashboardData(User $actor, ?Exam $scopedExam = null, array $filters = []): array
    {
        $this->attemptQueries->reconcileAllExpiredAttempts();

        $isAdmin = $actor->hasRole(UserRole::Admin);
        $examId = $scopedExam?->id ?? (filled($filters['exam_id'] ?? null) ? (int) $filters['exam_id'] : null);

        $exams = Exam::query()
            ->when(! $isAdmin, fn (Builder $q) => $q->where('created_by', $actor->id))
            ->orderByDesc('id')
            ->get(['id', 'title', 'status']);

        $baseQuery = Attempt::query()
            ->whereHas('exam', function (Builder $q) use ($isAdmin, $actor): void {
                $q->when(! $isAdmin, fn (Builder $inner) => $inner->where('created_by', $actor->id));
            })
            ->when($examId !== null, fn (Builder $q) => $q->where('exam_id', $examId));

        $kpis = [
            'total' => (clone $baseQuery)->count(),
            'in_progress' => (clone $baseQuery)->where('status', AttemptStatus::InProgress->value)->count(),
            'finalized' => (clone $baseQuery)->where('status', '!=', AttemptStatus::InProgress->value)->count(),
            'flagged' => (clone $baseQuery)->where('flagged_for_review', true)->count(),
        ];

        /** @var LengthAwarePaginator $attempts */
        $attempts = (clone $baseQuery)
            ->with(['student:id,name,email', 'exam:id,title,created_by'])
            ->withCount(['answers', 'attemptQuestions', 'activityLogs'])
            ->when(filled($filters['status'] ?? null), fn (Builder $q) => $q->where('status', $filters['status']))
            ->when(($filters['flagged_only'] ?? '') === '1', fn (Builder $q) => $q->where('flagged_for_review', true))
            ->when(filled($filters['search'] ?? null), function (Builder $q) use ($filters): void {
                $term = '%'.trim((string) $filters['search']).'%';
                $q->whereHas('student', function (Builder $s) use ($term): void {
                    $s->where('name', 'like', $term)->orWhere('email', 'like', $term);
                });
            })
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return [
            'exams' => $exams,
            'scopedExam' => $scopedExam,
            'kpis' => $kpis,
            'attempts' => $attempts,
            'pollIntervalSeconds' => max(5, (int) $this->settings->get('live_monitor_poll_seconds', 10)),
            'filters' => [
                'exam_id' => $examId,
                'status' => $filters['status'] ?? '',
                'flagged_only' => $filters['flagged_only'] ?? '',
                'search' => $filters['search'] ?? '',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function attemptTimeline(Attempt $attempt): array
    {
        $attempt->load([
            'student:id,name,email',
            'exam.subject',
            'activityLogs',
        ])->loadCount(['answers', 'attemptQuestions']);

        $eventSummary = $attempt->activityLogs
            ->groupBy(fn ($log) => $log->event_type->value)
            ->map(fn ($group) => $group->count())
            ->all();

        return [
            'attempt' => $attempt,
            'logs' => $attempt->activityLogs,
            'eventSummary' => $eventSummary,
        ];
    }

    public function saveReviewNote(User $actor, Attempt $attempt, ?string $note, ?string $ip = null): Attempt
    {
        $trimmed = $note !== null && trim($note) !== '' ? trim($note) : null;
        $attempt->update(['review_notes' => $trimmed]);

        $this->auditLogger->log(
            $actor->id,
            'attempt_review_note_saved',
            'attempt',
            $attempt->id,
            ['exam_id' => $attempt->exam_id, 'has_note' => $trimmed !== null],
            $ip,
        );

        return $attempt->fresh();
    }
}
