<?php

namespace App\Modules\AttemptEngine\Policies;

use App\Models\User;
use App\Modules\AttemptEngine\Models\Attempt;
use App\Modules\Auth\Domain\UserRole;

/**
 * Enforces strict student ownership on exam attempts and released results (FR-02, FR-09, BR-05).
 */
final class AttemptPolicy
{
    public function interact(User $user, Attempt $attempt): bool
    {
        return $user->isActive()
            && $user->hasRole(UserRole::Student)
            && $attempt->student_id === $user->id;
    }

    public function viewReleasedResult(User $user, Attempt $attempt): bool
    {
        return $this->interact($user, $attempt)
            && $attempt->result?->released_at !== null;
    }
}
