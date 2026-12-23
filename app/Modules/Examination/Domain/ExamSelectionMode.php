<?php

namespace App\Modules\Examination\Domain;

enum ExamSelectionMode: string
{
    case Manual = 'manual';
    case Random = 'random';
    case Mixed = 'mixed';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Manual Selection',
            self::Random => 'Random Question Pool',
            self::Mixed => 'Manual + Random Pool',
        };
    }
}
