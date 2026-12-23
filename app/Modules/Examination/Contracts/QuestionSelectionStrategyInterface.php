<?php

namespace App\Modules\Examination\Contracts;

use App\Models\User;
use App\Modules\Examination\Domain\SelectedQuestionItem;
use Illuminate\Support\Collection;

/**
 * Strategy boundary for resolving eligible immutable QuestionVersions for an examination.
 */
interface QuestionSelectionStrategyInterface
{
    /**
     * @param  array<string, mixed>  $criteria
     * @param  array<int, int>  $excludeQuestionIds
     * @return Collection<int, SelectedQuestionItem>
     */
    public function select(User $owner, array $criteria, array $excludeQuestionIds = []): Collection;
}
