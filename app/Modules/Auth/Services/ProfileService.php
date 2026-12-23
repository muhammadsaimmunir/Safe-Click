<?php

namespace App\Modules\Auth\Services;

use App\Models\User;
use App\Modules\Governance\Contracts\AuditLoggerInterface;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Self-service profile and password updates restricted strictly to the authenticated user.
 */
final class ProfileService
{
    public function __construct(
        private readonly AuditLoggerInterface $auditLogger,
    ) {}

    public function updateProfile(User $user, string $name, ?string $ipAddress = null): User
    {
        $previousName = $user->name;
        $user->forceFill(['name' => trim($name)])->save();

        $this->auditLogger->log(
            actorId: $user->id,
            action: 'profile_updated',
            entityType: 'user',
            entityId: $user->id,
            metadata: ['name' => ['before' => $previousName, 'after' => $user->name]],
            ipAddress: $ipAddress
        );

        return $user;
    }

    public function updatePassword(User $user, string $currentPassword, string $newPassword, ?string $ipAddress = null): void
    {
        if (! Hash::check($currentPassword, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Your current password does not match our records.'],
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($newPassword),
        ])->save();

        $this->auditLogger->log(
            actorId: $user->id,
            action: 'password_changed',
            entityType: 'user',
            entityId: $user->id,
            ipAddress: $ipAddress
        );
    }
}
