<?php

namespace App\Modules\Auth\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Requests\LoginRequest;
use App\Modules\Auth\Services\AuthenticationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Handles SafeClick authentication UI and session lifecycle (FR-01).
 */
final class LoginController extends Controller
{
    public function __construct(
        private readonly AuthenticationService $authService,
    ) {}

    public function show(): View
    {
        return view('auth.login');
    }

    public function authenticate(LoginRequest $request): RedirectResponse
    {
        $user = $this->authService->authenticate(
            request: $request,
            email: (string) $request->validated('email'),
            password: (string) $request->validated('password'),
            remember: $request->boolean('remember')
        );

        return redirect()->intended($user->role->dashboardPath());
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->authService->logout($request);

        return redirect()->route('login')->with('status', 'You have been signed out safely.');
    }
}
