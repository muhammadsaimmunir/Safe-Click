<?php

namespace App\Modules\Auth\Services;

use App\Models\User;
use App\Modules\Auth\Domain\AccountStatus;
use App\Modules\Auth\Domain\UserRole;
use App\Modules\Governance\Contracts\AuditLoggerInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Admin user provisioning, filtering, role assignment, and final-admin protection (FR-03).
 */
final class UserManagementService
{
    public function __construct(
        private readonly AuditLoggerInterface $auditLogger,
    ) {}

    public function listUsers(?string $search, ?string $role, ?string $status, int $perPage = 15): LengthAwarePaginator
    {
        return User::query()
            ->when(filled($search), function ($query) use ($search): void {
                $term = '%'.trim((string) $search).'%';
                $query->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->when(filled($role), fn ($q) => $q->where('role', $role))
            ->when(filled($status), fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function createUser(User $actor, array $data, ?string $ipAddress = null): User
    {
        $user = User::create([
            'name' => trim($data['name']),
            'email' => Str::lower(trim($data['email'])),
            'password' => Hash::make($data['password']),
            'role' => UserRole::from($data['role']),
            'status' => AccountStatus::from($data['status'] ?? 'active'),
            'email_verified_at' => now(),
        ]);

        $this->auditLogger->log(
            actorId: $actor->id,
            action: 'user_created',
            entityType: 'user',
            entityId: $user->id,
            metadata: ['role' => $user->role->value, 'status' => $user->status->value],
            ipAddress: $ipAddress
        );

        return $user;
    }

    public function updateUser(User $actor, User $target, array $data, ?string $ipAddress = null): User
    {
        $newRole = UserRole::from($data['role']);
        $newStatus = AccountStatus::from($data['status']);

        $this->guardLastActiveAdmin($target, $newRole, $newStatus);

        $oldRole = $target->role;
        $oldStatus = $target->status;

        $payload = [
            'name' => trim($data['name']),
            'email' => Str::lower(trim($data['email'])),
            'role' => $newRole,
            'status' => $newStatus,
        ];

        if (filled($data['password'] ?? null)) {
            $payload['password'] = Hash::make($data['password']);
        }

        $target->forceFill($payload)->save();

        if ($oldRole !== $newRole) {
            $this->auditLogger->log(
                actorId: $actor->id,
                action: 'user_role_changed',
                entityType: 'user',
                entityId: $target->id,
                metadata: ['role' => ['before' => $oldRole->value, 'after' => $newRole->value]],
                ipAddress: $ipAddress
            );
        }

        if ($oldStatus !== $newStatus) {
            $this->auditLogger->log(
                actorId: $actor->id,
                action: $newStatus === AccountStatus::Inactive ? 'user_deactivated' : 'user_reactivated',
                entityType: 'user',
                entityId: $target->id,
                metadata: ['status' => ['before' => $oldStatus->value, 'after' => $newStatus->value]],
                ipAddress: $ipAddress
            );
        }

        if ($oldRole === $newRole && $oldStatus === $newStatus) {
            $this->auditLogger->log(
                actorId: $actor->id,
                action: 'user_updated',
                entityType: 'user',
                entityId: $target->id,
                ipAddress: $ipAddress
            );
        }

        return $target;
    }

    public function toggleStatus(User $actor, User $target, ?string $ipAddress = null): User
    {
        $nextStatus = $target->isActive() ? AccountStatus::Inactive : AccountStatus::Active;

        $this->guardLastActiveAdmin($target, $target->role, $nextStatus);

        $target->forceFill(['status' => $nextStatus])->save();

        $this->auditLogger->log(
            actorId: $actor->id,
            action: $nextStatus === AccountStatus::Inactive ? 'user_deactivated' : 'user_reactivated',
            entityType: 'user',
            entityId: $target->id,
            ipAddress: $ipAddress
        );

        return $target;
    }

    private function guardLastActiveAdmin(User $target, UserRole $nextRole, AccountStatus $nextStatus): void
    {
        $isCurrentlyActiveAdmin = $target->hasRole(UserRole::Admin) && $target->isActive();
        $willRemainActiveAdmin = $nextRole === UserRole::Admin && $nextStatus === AccountStatus::Active;

        if ($isCurrentlyActiveAdmin && ! $willRemainActiveAdmin) {
            $activeAdminCount = User::query()
                ->where('role', UserRole::Admin->value)
                ->where('status', AccountStatus::Active->value)
                ->count();

            if ($activeAdminCount <= 1) {
                throw ValidationException::withMessages([
                    'status' => ['Cannot deactivate or demote the final active administrator account.'],
                ]);
            }
        }
    }
}
