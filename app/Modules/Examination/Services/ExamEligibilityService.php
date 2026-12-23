<?php

namespace App\Modules\Examination\Services;

use App\Models\User;
use App\Modules\Auth\Domain\UserRole;
use App\Modules\Examination\Domain\ExamEligibilityResult;
use App\Modules\Examination\Domain\ExamStatus;
use App\Modules\Examination\Models\Exam;
use App\Modules\Shared\Contracts\ServerClockInterface;

/**
 * Evaluates authoritative server UTC availability windows, assignment scope, and attempt quotas (BR-01, BR-04, SRS §5.3–5.4).
 */
final class ExamEligibilityService
{
    public function __construct(
        private readonly ServerClockInterface $clock,
        private readonly ExamAssignmentService $assignments,
    ) {}

    public function isStudentAssigned(Exam $exam, User $student): bool
    {
        if (! $student->isActive() || ! $student->hasRole(UserRole::Student)) {
            return false;
        }

        return $this->assignments->eligibleStudentsQuery($exam)
            ->where('users.id', $student->id)
            ->exists();
    }

    public function evaluateAccess(
        Exam $exam,
        User $student,
        int $completedAttemptsCount = 0,
        bool $hasInProgressAttempt = false,
    ): ExamEligibilityResult {
        if (! $student->isActive() || ! $student->hasRole(UserRole::Student)) {
            return new ExamEligibilityResult(
                eligible: false,
                windowState: 'unauthorized',
                reason: 'Only active student accounts may enter an examination.',
                remainingAttempts: 0,
            );
        }

        if (! $this->isStudentAssigned($exam, $student)) {
            return new ExamEligibilityResult(
                eligible: false,
                windowState: 'unassigned',
                reason: 'You are not assigned to this examination.',
                remainingAttempts: 0,
            );
        }

        if ($exam->status !== ExamStatus::Published) {
            return new ExamEligibilityResult(
                eligible: false,
                windowState: 'unpublished',
                reason: 'This examination is not currently open for attempts.',
                remainingAttempts: 0,
            );
        }

        $nowUtc = $this->clock->nowUtc();
        $startAt = $exam->start_at?->toDateTimeImmutable();
        $endAt = $exam->end_at?->toDateTimeImmutable();

        if ($startAt !== null && $nowUtc < $startAt) {
            return new ExamEligibilityResult(
                eligible: false,
                windowState: 'upcoming',
                reason: 'This examination window has not opened yet.',
                remainingAttempts: max(0, (int) $exam->attempt_limit - $completedAttemptsCount),
            );
        }

        if ($endAt !== null && $nowUtc >= $endAt) {
            return new ExamEligibilityResult(
                eligible: false,
                windowState: 'closed',
                reason: 'The availability window for this examination has closed.',
                remainingAttempts: 0,
            );
        }

        $remainingAttempts = max(0, (int) $exam->attempt_limit - $completedAttemptsCount);

        if ($hasInProgressAttempt) {
            return new ExamEligibilityResult(
                eligible: true,
                windowState: 'open',
                reason: 'Active attempt can be resumed.',
                remainingAttempts: $remainingAttempts,
                canResumeInProgress: true,
            );
        }

        if ($completedAttemptsCount >= (int) $exam->attempt_limit) {
            return new ExamEligibilityResult(
                eligible: false,
                windowState: 'exhausted',
                reason: 'You have used all allowed attempts for this examination.',
                remainingAttempts: 0,
            );
        }

        return new ExamEligibilityResult(
            eligible: true,
            windowState: 'open',
            reason: 'Eligible to begin examination.',
            remainingAttempts: $remainingAttempts,
        );
    }
}
