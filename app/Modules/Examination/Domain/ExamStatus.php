<?php

namespace App\Modules\Examination\Domain;

/**
 * Examination lifecycle states matching DATABASE_DESIGN.md §3.4.
 */
enum ExamStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Closed = 'closed';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Published => 'Published',
            self::Closed => 'Closed',
            self::Archived => 'Archived',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Draft => 'warning',
            self::Published => 'success',
            self::Closed => 'info',
            self::Archived => 'neutral',
        };
    }

    public function isEditableDraft(): bool
    {
        return $this === self::Draft;
    }
}
