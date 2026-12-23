@extends('layouts.portal', [
    'portalRole' => $user->role->value,
    'activeNav' => 'profile',
])

@section('title', 'Profile & Security — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ url($user->role->dashboardPath()) }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">{{ $user->role->label() }}</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">Profile &amp; Security</li>
@endsection

@section('account_menu')
    <li><a class="dropdown-item" href="{{ route('profile.show') }}">Profile &amp; Password</a></li>
    <li><hr class="dropdown-divider"></li>
    <li>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="dropdown-item text-danger">Sign Out</button>
        </form>
    </li>
@endsection

@section('content')
<div class="mb-4">
    <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">Profile &amp; Account Security</h1>
    <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Manage your display name and update your account password.</p>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <x-sc.card title="Account Information" subtitle="Role and email are managed by your institution administrator.">
            <form method="POST" action="{{ route('profile.update') }}">
                @csrf
                @method('PUT')
                <x-sc.input name="name" label="Full Name" :value="old('name', $user->name)" :error="$errors->first('name')" required />
                <div class="mb-3">
                    <label class="sc-label" for="readonlyEmail">Institution Email</label>
                    <input id="readonlyEmail" type="email" class="form-control sc-input" value="{{ $user->email }}" disabled>
                </div>
                <div class="mb-4">
                    <span class="sc-label">Assigned Role</span>
                    <x-sc.badge variant="info" icon="shield-check">{{ $user->role->label() }}</x-sc.badge>
                </div>
                <x-sc.button type="submit" variant="primary">Save Profile</x-sc.button>
            </form>
        </x-sc.card>
    </div>

    <div class="col-lg-6">
        <x-sc.card title="Change Password" subtitle="Choose a strong password that you do not reuse elsewhere.">
            <form method="POST" action="{{ route('profile.password') }}">
                @csrf
                @method('PUT')
                <x-sc.input name="current_password" label="Current Password" type="password" :error="$errors->first('current_password')" required />
                <x-sc.input name="password" label="New Password" type="password" :error="$errors->first('password')" hint="Minimum 8 characters with uppercase, lowercase, and number." required />
                <x-sc.input name="password_confirmation" label="Confirm New Password" type="password" required />
                <x-sc.button type="submit" variant="primary">Update Password</x-sc.button>
            </form>
        </x-sc.card>
    </div>
</div>
@endsection
