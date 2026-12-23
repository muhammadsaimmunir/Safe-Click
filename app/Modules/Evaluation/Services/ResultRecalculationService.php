<?php

namespace App\Modules\Evaluation\Services;

use App\Models\User;
use App\Modules\AttemptEngine\Domain\AttemptStatus;
use App\Modules\AttemptEngine\Models\Attempt;
use App\Modules\Evaluation\Models\ExamResult;
use App\Modules\Examination\Exceptions\InvalidExamStateException;
use App\Modules\Examination\Models\Exam;
use App\Modules\Governance\Contracts\AuditLoggerInterface;
use App\Modules\Shared\Contracts\ServerClockInterface;
use Illuminate\Support\Facades\DB;

/**
 * Coordinates audited transactional recalculation across attempts and whole examinations (SRS §5.10, FR-15, FR-16).
 */
final class ResultRecalculationService
{
    public function __construct(
        private readonly ObjectiveEvaluationService $evaluationService,
        private readonly AuditLoggerInterface $auditLogger,
        private readonly ServerClockInterface $clock,
    ) {}

    public function recalculateAttempt(
        Attempt $attempt,
        ?User $actor = null,
        string $reason = 'recalculated',
        ?string $ip = null,
    ): ExamResult {
        return DB::transaction(function () use ($attempt, $actor, $reason, $ip): ExamResult {
            /** @var Attempt $locked */
            $locked = Attempt::query()
                ->with(['exam', 'attemptQuestions.questionVersion', 'attemptQuestions.answer.feedback', 'result'])
                ->whereKey($attempt->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->status->isFinalized()) {
                throw new InvalidExamStateException('Cannot recalculate an attempt that is still in progress.');
            }

            $nowUtc = $this->clock->nowUtc();
            $eval = $this->evaluationService->evaluateAndPersistResult($locked, $nowUtc);
            /** @var ExamResult $result */
            $result = $eval['result'];

            if ($eval['hasWritten'] && $eval['pendingWritten']) {
                $nextStatus = AttemptStatus::PendingReview;
            } elseif ($result->released_at !== null) {
                $nextStatus = AttemptStatus::Released;
            } elseif ($locked->status === AttemptStatus::AutoSubmitted) {
                $nextStatus = AttemptStatus::AutoSubmitted;
            } else {
                $nextStatus = AttemptStatus::Graded;
            }

            if ($locked->status !== $nextStatus) {
                $locked->update(['status' => $nextStatus->value]);
            }

            $previousTotal = $eval['previousTotal'];
            $newTotal = (float) $result->total_score;

            if ($actor !== null && $previousTotal !== null && abs($previousTotal - $newTotal) > 0.0001) {
                $this->auditLogger->log(
                    $actor->id,
                    $result->released_at !== null ? 'grade_overridden' : 'result_recalculated',
                    'attempt',
                    $locked->id,
                    [
                        'exam_id' => $locked->exam_id,
                        'reason' => $reason,
                        'previous_total_score' => $previousTotal,
                        'new_total_score' => $newTotal,
                    ],
                    $ip,
                );
            }

            return $result;
        });
    }

    public function recalculateExam(User $actor, Exam $exam, ?string $ip = null): int
    {
        return DB::transaction(function () use ($actor, $exam, $ip): int {
            $attempts = Attempt::query()
                ->where('exam_id', $exam->id)
                ->where('status', '!=', AttemptStatus::InProgress->value)
                ->orderBy('id')
                ->get();

            foreach ($attempts as $attempt) {
                $this->recalculateAttempt($attempt, $actor, 'exam_recalculation', $ip);
            }

            $this->auditLogger->log(
                $actor->id,
                'results_recalculated',
                'exam',
                $exam->id,
                ['recalculated_attempts' => $attempts->count()],
                $ip,
            );

            return $attempts->count();
        });
    }
}
