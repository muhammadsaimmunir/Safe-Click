<?php

namespace App\Modules\AttemptEngine\Domain;

/**
 * Lifecycle states for a student exam attempt (DATABASE_DESIGN.md §3.5).
 */
enum AttemptStatus: string
{
    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case AutoSubmitted = 'auto_submitted';
    case PendingReview = 'pending_review';
    case Graded = 'graded';
    case Released = 'released';

    public function label(): string
    {
        return match ($this) {
            self::InProgress => 'In Progress',
            self::Submitted => 'Submitted',
            self::AutoSubmitted => 'Auto-Submitted',
            self::PendingReview => 'Pending Review',
            self::Graded => 'Graded',
            self::Released => 'Released',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::InProgress => 'info',
            self::Submitted, self::AutoSubmitted, self::PendingReview => 'warning',
            self::Graded, self::Released => 'success',
        };
    }

    public function isFinalized(): bool
    {
        return $this !== self::InProgress;
    }
}
