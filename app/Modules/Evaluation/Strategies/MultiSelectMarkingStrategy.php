<?php

namespace App\Modules\Evaluation\Strategies;

use App\Modules\Evaluation\Contracts\ObjectiveMarkingStrategyInterface;
use App\Modules\QuestionBank\Models\QuestionVersion;

/**
 * Evaluates multi-select MCQs using strict all-or-nothing exact option-set matching.
 */
final class MultiSelectMarkingStrategy implements ObjectiveMarkingStrategyInterface
{
    public function score(
        QuestionVersion $questionVersion,
        array $selectedOptionIds,
        float $maxMarks,
        float $negativeMarkingRatio = 0.0
    ): float {
        $selected = array_values(array_unique(array_map('intval', $selectedOptionIds)));
        sort($selected);

        if ($selected === []) {
            return 0.0;
        }

        $correct = $questionVersion->options()
            ->where('is_correct', true)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
        sort($correct);

        if ($selected === $correct) {
            return round($maxMarks, 2);
        }

        if ($negativeMarkingRatio > 0) {
            return round(-1 * $maxMarks * $negativeMarkingRatio, 2);
        }

        return 0.0;
    }
}
