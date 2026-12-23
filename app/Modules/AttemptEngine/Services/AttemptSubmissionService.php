<?php

namespace App\Modules\AttemptEngine\Services;

use App\Modules\AttemptEngine\Domain\AttemptStatus;
use App\Modules\AttemptEngine\Models\Attempt;
use App\Modules\Evaluation\Services\ObjectiveEvaluationService;
use App\Modules\Examination\Domain\ExamReleaseMode;
use App\Modules\Governance\Contracts\AuditLoggerInterface;
use App\Modules\Shared\Contracts\ServerClockInterface;
use Illuminate\Support\Facades\DB;

/**
 * Idempotent, row-locked transactional submission & expiry finalizer guaranteeing single result creation (FR-14, BR-06).
 */
final class AttemptSubmissionService
{
    public function __construct(
        private readonly ObjectiveEvaluationService $evaluationService,
        private readonly AuditLoggerInterface $auditLogger,
        private readonly ServerClockInterface $clock,
    ) {}

    public function submit(Attempt $attempt, string $reason = 'manual', ?string $ip = null): Attempt
    {
        return DB::transaction(function () use ($attempt, $reason, $ip): Attempt {
            /** @var Attempt $locked */
            $locked = Attempt::query()
                ->with('exam')
                ->whereKey($attempt->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Idempotency guard: duplicate or simultaneous submits never re-score or duplicate results (BR-06).
            if ($locked->status->isFinalized()) {
                return $locked->loadMissing('result');
            }

            $nowUtc = $this->clock->nowUtc();
            $effectiveEnd = $locked->effective_end_at?->toDateTimeImmutable();

            $effectiveReason = $reason;
            if ($effectiveReason === 'manual' && $effectiveEnd !== null && $nowUtc > $effectiveEnd) {
                $effectiveReason = 'timer_expired';
            }

            $evalOutcome = $this->evaluationService->evaluateAndPersistResult($locked, $nowUtc);
            $hasWritten = $evalOutcome['hasWritten'];
            $isAuto = in_array($effectiveReason, ['timer_expired', 'window_closed', 'cron_reconciled'], true);

            if ($hasWritten) {
                $nextStatus = AttemptStatus::PendingReview;
            } elseif ($locked->exam->release_mode === ExamReleaseMode::ImmediateObjective) {
                $nextStatus = AttemptStatus::Released;
            } elseif ($isAuto) {
                $nextStatus = AttemptStatus::AutoSubmitted;
            } else {
                $nextStatus = AttemptStatus::Graded;
            }

            $locked->update([
                'status' => $nextStatus->value,
                'submitted_at' => $nowUtc->format('Y-m-d H:i:s.u'),
                'submission_reason' => $effectiveReason,
                'active_lock_flag' => null,
            ]);

            $this->auditLogger->log(
                $locked->student_id,
                $isAuto ? 'attempt_auto_submitted' : 'attempt_submitted',
                'attempt',
                $locked->id,
                [
                    'exam_id' => $locked->exam_id,
                    'reason' => $effectiveReason,
                    'status' => $nextStatus->value,
                ],
                $ip,
            );

            return $locked->fresh(['exam', 'result']);
        });
    }
}
