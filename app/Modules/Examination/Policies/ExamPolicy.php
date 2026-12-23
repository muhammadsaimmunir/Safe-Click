<?php

namespace App\Modules\Examination\Policies;

use App\Models\User;
use App\Modules\Auth\Domain\UserRole;
use App\Modules\Examination\Domain\ExamStatus;
use App\Modules\Examination\Models\Exam;

/**
 * Enforces strict teacher ownership and lifecycle boundaries for Examinations (FR-02, FR-07, FR-08).
 */
final class ExamPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive() && ($user->hasRole(UserRole::Teacher) || $user->hasRole(UserRole::Admin));
    }

    public function view(User $user, Exam $exam): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        return $user->hasRole(UserRole::Admin) || $exam->created_by === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isActive() && ($user->hasRole(UserRole::Teacher) || $user->hasRole(UserRole::Admin));
    }

    public function update(User $user, Exam $exam): bool
    {
        return $this->view($user, $exam) && $exam->isEditableDraft();
    }

    public function assign(User $user, Exam $exam): bool
    {
        return $this->view($user, $exam) && $exam->status !== ExamStatus::Archived && $exam->status !== ExamStatus::Closed;
    }

    public function publish(User $user, Exam $exam): bool
    {
        return $this->view($user, $exam) && $exam->status === ExamStatus::Draft;
    }

    public function close(User $user, Exam $exam): bool
    {
        return $this->view($user, $exam) && $exam->status === ExamStatus::Published;
    }

    public function archive(User $user, Exam $exam): bool
    {
        return $this->view($user, $exam) && in_array($exam->status, [ExamStatus::Draft, ExamStatus::Closed], true);
    }
}
