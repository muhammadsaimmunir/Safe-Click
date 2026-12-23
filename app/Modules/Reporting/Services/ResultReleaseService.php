<?php

namespace App\Modules\Reporting\Services;

use App\Models\User;
use App\Modules\AttemptEngine\Domain\AttemptStatus;
use App\Modules\AttemptEngine\Models\Attempt;
use App\Modules\AttemptEngine\Services\AttemptQueryService;
use App\Modules\Auth\Domain\UserRole;
use App\Modules\Evaluation\Models\ExamResult;
use App\Modules\Examination\Exceptions\InvalidExamStateException;
use App\Modules\Examination\Models\Exam;
use App\Modules\Governance\Contracts\AuditLoggerInterface;
use App\Modules\Shared\Contracts\ServerClockInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Manages teacher result summaries, pre-release inspection, and controlled result publication (FR-17, BR-07).
 */
final class ResultReleaseService
{
    public function __construct(
        private readonly AttemptQueryService $attemptQueries,
        private readonly AuditLoggerInterface $auditLogger,
        private readonly ServerClockInterface $clock,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function consoleData(User $actor, ?Exam $scopedExam = null, array $filters = []): array
    {
        $this->attemptQueries->reconcileAllExpiredAttempts();

        $isAdmin = $actor->hasRole(UserRole::Admin);
        $exams = Exam::query()
            ->when(! $isAdmin, fn (Builder $q) => $q->where('created_by', $actor->id))
            ->orderByDesc('id')
            ->get(['id', 'title', 'status', 'total_marks', 'pass_threshold_percent', 'release_mode']);

        $selectedExam = $scopedExam
            ?? (filled($filters['exam_id'] ?? null) ? $exams->firstWhere('id', (int) $filters['exam_id']) : null)
            ?? $exams->first();

        $search = trim((string) ($filters['search'] ?? ''));

        $baseQuery = Attempt::query()
            ->with(['student:id,name,email', 'exam:id,title,total_marks,pass_threshold_percent', 'result'])
            ->where('status', '!=', AttemptStatus::InProgress->value)
            ->when($selectedExam !== null, fn (Builder $q) => $q->where('exam_id', $selectedExam->id))
            ->when($selectedExam === null, function (Builder $q) use ($isAdmin, $actor): void {
                $q->whereHas('exam', fn (Builder $e) => $e->when(! $isAdmin, fn (Builder $inner) => $inner->where('created_by', $actor->id)));
            })
            ->when($search !== '', function (Builder $q) use ($search): void {
                $term = "%{$search}%";
                $q->whereHas('student', fn (Builder $s) => $s->where('name', 'like', $term)->orWhere('email', 'like', $term));
            });

        $allForStats = (clone $baseQuery)->get();

        $totalFinalized = $allForStats->count();
        $pendingReview = $allForStats->filter(fn (Attempt $a) => $a->status === AttemptStatus::PendingReview)->count();
        $graded = $allForStats->filter(fn (Attempt $a) => $a->result !== null && $a->result->graded_at !== null)->count();
        $released = $allForStats->filter(fn (Attempt $a) => $a->result?->released_at !== null)->count();
        $readyToRelease = $allForStats->filter(fn (Attempt $a) => $a->result !== null && $a->result->graded_at !== null && $a->result->released_at === null)->count();
        $passedCount = $allForStats->filter(fn (Attempt $a) => $a->result?->is_passed === true)->count();

        $gradingState = match (true) {
            $totalFinalized === 0 => 'No Submissions',
            $graded === 0 && $pendingReview > 0 => 'Pending Grading',
            $pendingReview > 0 => 'Partially Graded',
            default => 'Fully Graded',
        };

        $attempts = (clone $baseQuery)->orderByDesc('id')->paginate(20)->withQueryString();

        return [
            'exams' => $exams,
            'selectedExam' => $selectedExam,
            'attempts' => $attempts,
            'filters' => [
                'exam_id' => $selectedExam?->id,
                'search' => $search,
            ],
            'stats' => [
                'total_finalized' => $totalFinalized,
                'pending_review' => $pendingReview,
                'graded' => $graded,
                'released' => $released,
                'ready_to_release' => $readyToRelease,
                'passed_count' => $passedCount,
                'average_percent' => $graded > 0
                    ? round((float) $allForStats->filter(fn (Attempt $a) => $a->result?->graded_at !== null)->avg(fn (Attempt $a) => (float) $a->result->percentage), 1)
                    : 0.0,
                'grading_state' => $gradingState,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function preReleasePreview(Exam $exam): array
    {
        $this->attemptQueries->reconcileAllExpiredAttempts();

        $attempts = Attempt::query()
            ->with(['student:id,name,email', 'result', 'attemptQuestions.questionVersion', 'attemptQuestions.answer.feedback'])
            ->where('exam_id', $exam->id)
            ->where('status', '!=', AttemptStatus::InProgress->value)
            ->orderBy('student_id')
            ->orderBy('attempt_number')
            ->get();

        $readyCount = $attempts->filter(fn (Attempt $a) => $a->result?->graded_at !== null && $a->result?->released_at === null)->count();
        $pendingCount = $attempts->filter(fn (Attempt $a) => $a->status === AttemptStatus::PendingReview)->count();
        $releasedCount = $attempts->filter(fn (Attempt $a) => $a->result?->released_at !== null)->count();

        return [
            'exam' => $exam,
            'attempts' => $attempts,
            'readyCount' => $readyCount,
            'pendingCount' => $pendingCount,
            'releasedCount' => $releasedCount,
        ];
    }

    public function releaseExamResults(User $actor, Exam $exam, ?string $ip = null): int
    {
        $this->attemptQueries->reconcileAllExpiredAttempts();

        return DB::transaction(function () use ($actor, $exam, $ip): int {
            $nowUtc = $this->clock->nowUtc()->format('Y-m-d H:i:s');

            $readyAttempts = Attempt::query()
                ->with('result')
                ->where('exam_id', $exam->id)
                ->where('status', '!=', AttemptStatus::InProgress->value)
                ->where('status', '!=', AttemptStatus::PendingReview->value)
                ->whereHas('result', fn (Builder $r) => $r->whereNotNull('graded_at')->whereNull('released_at'))
                ->lockForUpdate()
                ->get();

            if ($readyAttempts->isEmpty()) {
                throw new InvalidExamStateException('No graded attempts are awaiting release. Complete written grading first.');
            }

            foreach ($readyAttempts as $attempt) {
                ExamResult::query()
                    ->where('attempt_id', $attempt->id)
                    ->update(['released_at' => $nowUtc]);

                $attempt->update(['status' => AttemptStatus::Released->value]);
            }

            $this->auditLogger->log(
                $actor->id,
                'results_released',
                'exam',
                $exam->id,
                ['released_count' => $readyAttempts->count()],
                $ip,
            );

            return $readyAttempts->count();
        });
    }

    public function releaseSingleAttempt(User $actor, Attempt $attempt, ?string $ip = null): Attempt
    {
        return DB::transaction(function () use ($actor, $attempt, $ip): Attempt {
            /** @var Attempt $locked */
            $locked = Attempt::query()->with('result')->whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            if (! $locked->status->isFinalized() || $locked->status === AttemptStatus::PendingReview || $locked->result?->graded_at === null) {
                throw new InvalidExamStateException('Results remain pending until all written grading is completed.');
            }

            if ($locked->result->released_at === null) {
                $nowUtc = $this->clock->nowUtc()->format('Y-m-d H:i:s');
                $locked->result->update(['released_at' => $nowUtc]);
                $locked->update(['status' => AttemptStatus::Released->value]);

                $this->auditLogger->log(
                    $actor->id,
                    'results_released',
                    'attempt',
                    $locked->id,
                    ['exam_id' => $locked->exam_id, 'released_count' => 1],
                    $ip,
                );
            }

            return $locked->fresh('result');
        });
    }
}
