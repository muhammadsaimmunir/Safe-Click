<?php

namespace App\Modules\QuestionBank\Policies;

use App\Models\User;
use App\Modules\Auth\Domain\UserRole;
use App\Modules\QuestionBank\Models\Question;

/**
 * Enforces strict teacher ownership over Question Bank items (FR-02, FR-05).
 */
final class QuestionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive() && ($user->hasRole(UserRole::Teacher) || $user->hasRole(UserRole::Admin));
    }

    public function view(User $user, Question $question): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        return $user->hasRole(UserRole::Admin) || $question->created_by === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isActive() && ($user->hasRole(UserRole::Teacher) || $user->hasRole(UserRole::Admin));
    }

    public function update(User $user, Question $question): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        return $user->hasRole(UserRole::Admin) || $question->created_by === $user->id;
    }

    public function archive(User $user, Question $question): bool
    {
        return $this->update($user, $question);
    }
}
