<?php

namespace App\Modules\Auth\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Requests\ResetPasswordRequest;
use App\Modules\Auth\Services\PasswordResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Handles password reset requests and token verification (FR-01).
 */
final class PasswordResetController extends Controller
{
    public function __construct(
        private readonly PasswordResetService $resetService,
    ) {}

    public function requestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:191'],
        ]);

        $this->resetService->requestReset((string) $validated['email'], $request->ip());

        return back()->with('status', 'If an active account exists for this email, a reset link has been sent.');
    }

    public function resetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reset(ResetPasswordRequest $request): RedirectResponse
    {
        $this->resetService->resetPassword(
            email: (string) $request->validated('email'),
            token: (string) $request->validated('token'),
            newPassword: (string) $request->validated('password'),
            ipAddress: $request->ip()
        );

        return redirect()->route('login')->with('status', 'Your password has been updated. Please sign in.');
    }
}
