<?php

namespace App\Modules\Auth\Services;

use App\Models\User;
use App\Modules\Governance\Contracts\AuditLoggerInterface;
use App\Modules\Shared\Contracts\ServerClockInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

/**
 * Handles secure authentication, throttling, active-account gating, and session regeneration (FR-01).
 */
final class AuthenticationService
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    public function __construct(
        private readonly AuditLoggerInterface $auditLogger,
        private readonly ServerClockInterface $clock,
    ) {}

    public function throttleKey(string $email, string $ip): string
    {
        return 'safeclick-login:'.Str::lower(trim($email)).'|'.$ip;
    }

    public function authenticate(Request $request, string $email, string $password, bool $remember): User
    {
        $normalizedEmail = Str::lower(trim($email));
        $key = $this->throttleKey($normalizedEmail, (string) $request->ip());

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);
            $this->auditLogger->log(
                actorId: null,
                action: 'login_failed_lockout',
                entityType: 'user',
                metadata: ['email' => $normalizedEmail, 'retry_after' => $seconds],
                ipAddress: $request->ip()
            );

            throw new TooManyRequestsHttpException(
                $seconds,
                "Too many login attempts. Please try again in {$seconds} seconds."
            );
        }

        /** @var User|null $user */
        $user = User::query()->where('email', $normalizedEmail)->first();

        if ($user === null || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($key, self::DECAY_SECONDS);

            if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
                $this->auditLogger->log(
                    actorId: $user?->id,
                    action: 'login_failed_lockout',
                    entityType: 'user',
                    entityId: $user?->id,
                    metadata: ['email' => $normalizedEmail],
                    ipAddress: $request->ip()
                );
            }

            throw ValidationException::withMessages([
                'email' => ['The provided credentials do not match an active account.'],
            ]);
        }

        if (! $user->isActive()) {
            RateLimiter::hit($key, self::DECAY_SECONDS);
            $this->auditLogger->log(
                actorId: $user->id,
                action: 'login_blocked_inactive',
                entityType: 'user',
                entityId: $user->id,
                metadata: ['email' => $normalizedEmail],
                ipAddress: $request->ip()
            );

            throw ValidationException::withMessages([
                'email' => ['The provided credentials do not match an active account.'],
            ]);
        }

        RateLimiter::clear($key);
        Auth::login($user, $remember);
        $request->session()->regenerate();

        $user->forceFill([
            'last_login_at' => $this->clock->nowUtc()->format('Y-m-d H:i:s'),
        ])->save();

        $this->auditLogger->log(
            actorId: $user->id,
            action: 'user_logged_in',
            entityType: 'user',
            entityId: $user->id,
            metadata: ['role' => $user->role->value],
            ipAddress: $request->ip()
        );

        return $user;
    }

    public function logout(Request $request): void
    {
        $user = $request->user();

        if ($user !== null) {
            $this->auditLogger->log(
                actorId: $user->id,
                action: 'user_logged_out',
                entityType: 'user',
                entityId: $user->id,
                ipAddress: $request->ip()
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
