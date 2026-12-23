<?php

namespace App\Modules\Examination\Domain;

enum ExamReleaseMode: string
{
    case Manual = 'manual';
    case ImmediateObjective = 'immediate_objective';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Manual Teacher Release',
            self::ImmediateObjective => 'Immediate Auto-Release (MCQ-Only)',
        };
    }
}
