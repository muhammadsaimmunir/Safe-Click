<?php

namespace App\Modules\Auth\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Requests\UpdatePasswordRequest;
use App\Modules\Auth\Services\ProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Handles self-service profile and password updates for authenticated users.
 */
final class ProfileController extends Controller
{
    public function __construct(
        private readonly ProfileService $profileService,
    ) {}

    public function show(Request $request): View
    {
        $user = $request->user();
        $user->load(['enrolledClasses', 'studentGroups', 'taughtClasses']);

        return view('auth.profile', [
            'user' => $user,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
        ]);

        $this->profileService->updateProfile(
            $request->user(),
            (string) $validated['name'],
            $request->ip()
        );

        return back()->with('status', 'Profile details updated.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $this->profileService->updatePassword(
            user: $request->user(),
            currentPassword: (string) $request->validated('current_password'),
            newPassword: (string) $request->validated('password'),
            ipAddress: $request->ip()
        );

        return back()->with('status', 'Password updated successfully.');
    }
}
