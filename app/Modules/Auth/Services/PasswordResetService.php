<?php

namespace App\Modules\Auth\Services;

use App\Models\User;
use App\Modules\Governance\Contracts\AuditLoggerInterface;
use App\Modules\Shared\Contracts\ServerClockInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Manages secure, non-enumerating password reset token generation and verification (FR-01).
 */
final class PasswordResetService
{
    private const TOKEN_TTL_MINUTES = 60;

    public function __construct(
        private readonly AuditLoggerInterface $auditLogger,
        private readonly ServerClockInterface $clock,
    ) {}

    /**
     * Generates a single-use hashed token if an active account matches.
     * Never exposes account existence to the HTTP caller.
     */
    public function requestReset(string $email, ?string $ipAddress = null): ?string
    {
        $normalizedEmail = Str::lower(trim($email));
        $user = User::query()->where('email', $normalizedEmail)->first();

        if ($user === null || ! $user->isActive()) {
            return null;
        }

        $plainToken = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $normalizedEmail],
            [
                'token' => Hash::make($plainToken),
                'created_at' => $this->clock->nowUtc()->format('Y-m-d H:i:s'),
            ]
        );

        // Logged in local/log mailer channels for academic evaluation without leaking to HTTP output.
        if (app()->environment('local', 'testing')) {
            Log::info('SafeClick password reset link issued', [
                'email' => $normalizedEmail,
                'reset_url' => url("/reset-password/{$plainToken}?email=".urlencode($normalizedEmail)),
            ]);
        }

        $this->auditLogger->log(
            actorId: $user->id,
            action: 'password_reset_requested',
            entityType: 'user',
            entityId: $user->id,
            ipAddress: $ipAddress
        );

        return $plainToken;
    }

    public function resetPassword(string $email, string $token, string $newPassword, ?string $ipAddress = null): void
    {
        $normalizedEmail = Str::lower(trim($email));
        $record = DB::table('password_reset_tokens')->where('email', $normalizedEmail)->first();

        if ($record === null || ! Hash::check($token, (string) $record->token)) {
            throw ValidationException::withMessages([
                'email' => ['This password reset token is invalid or has expired.'],
            ]);
        }

        $createdAt = \DateTimeImmutable::createFromFormat(
            'Y-m-d H:i:s',
            (string) $record->created_at,
            new \DateTimeZone('UTC')
        );

        if ($createdAt === false || $createdAt->modify('+'.self::TOKEN_TTL_MINUTES.' minutes') < $this->clock->nowUtc()) {
            DB::table('password_reset_tokens')->where('email', $normalizedEmail)->delete();

            throw ValidationException::withMessages([
                'email' => ['This password reset token is invalid or has expired.'],
            ]);
        }

        $user = User::query()->where('email', $normalizedEmail)->first();

        if ($user === null || ! $user->isActive()) {
            throw ValidationException::withMessages([
                'email' => ['This account is unavailable for password reset.'],
            ]);
        }

        DB::transaction(function () use ($user, $newPassword, $normalizedEmail): void {
            $user->forceFill([
                'password' => Hash::make($newPassword),
                'remember_token' => Str::random(60),
            ])->save();

            DB::table('password_reset_tokens')->where('email', $normalizedEmail)->delete();
        });

        $this->auditLogger->log(
            actorId: $user->id,
            action: 'password_reset_completed',
            entityType: 'user',
            entityId: $user->id,
            ipAddress: $ipAddress
        );
    }
}
