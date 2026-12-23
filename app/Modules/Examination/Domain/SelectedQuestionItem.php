<?php

namespace App\Modules\Examination\Domain;

/**
 * Immutable selected question item materialized for an examination.
 */
final readonly class SelectedQuestionItem
{
    public function __construct(
        public int $questionId,
        public int $questionVersionId,
        public float $marks,
        public string $source,
        public ?int $selectionRuleId = null,
    ) {}
}
