<?php

namespace App\Modules\Auth\Policies;

use App\Models\User;
use App\Modules\Auth\Domain\AccountStatus;
use App\Modules\Auth\Domain\UserRole;

/**
 * Enforces Admin-only user governance and protects the final active administrator (FR-02, FR-03).
 */
final class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasRole(UserRole::Admin) && $actor->isActive();
    }

    public function create(User $actor): bool
    {
        return $actor->hasRole(UserRole::Admin) && $actor->isActive();
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->hasRole(UserRole::Admin) && $actor->isActive();
    }

    public function deactivate(User $actor, User $target): bool
    {
        if (! $actor->hasRole(UserRole::Admin) || ! $actor->isActive()) {
            return false;
        }

        if ($target->hasRole(UserRole::Admin) && $target->isActive()) {
            $activeAdminCount = User::query()
                ->where('role', UserRole::Admin->value)
                ->where('status', AccountStatus::Active->value)
                ->count();

            if ($activeAdminCount <= 1) {
                return false;
            }
        }

        return true;
    }
}
