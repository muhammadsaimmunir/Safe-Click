<?php

namespace App\Modules\Auth\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Auth\Domain\AccountStatus;
use App\Modules\Auth\Domain\UserRole;
use App\Modules\Auth\Requests\StoreUserRequest;
use App\Modules\Auth\Requests\UpdateUserRequest;
use App\Modules\Auth\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Thin Admin controller for user lifecycle management (FR-03).
 */
final class AdminUserController extends Controller
{
    public function __construct(
        private readonly UserManagementService $userService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $users = $this->userService->listUsers(
            search: $request->query('search'),
            role: $request->query('role'),
            status: $request->query('status')
        );

        return view('admin.users', [
            'users' => $users,
            'roles' => UserRole::cases(),
            'statuses' => AccountStatus::cases(),
            'filters' => $request->only(['search', 'role', 'status']),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $this->userService->createUser($request->user(), $request->validated(), $request->ip());

        return redirect()->route('admin.users.index')->with('status', 'User account created successfully.');
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $this->userService->updateUser($request->user(), $user, $request->validated(), $request->ip());

        return redirect()->route('admin.users.index')->with('status', 'User account updated successfully.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('deactivate', $user);

        $updated = $this->userService->toggleStatus($request->user(), $user, $request->ip());
        $label = $updated->isActive() ? 'reactivated' : 'deactivated';

        return redirect()->route('admin.users.index')->with('status', "User account {$label}.");
    }
}
