<?php

namespace App\Modules\Examination\Domain;

/**
 * Authoritative server evaluation of a student's eligibility to view or start an examination.
 */
final readonly class ExamEligibilityResult
{
    public function __construct(
        public bool $eligible,
        public string $windowState,
        public string $reason,
        public int $remainingAttempts,
        public bool $canResumeInProgress = false,
    ) {}
}
