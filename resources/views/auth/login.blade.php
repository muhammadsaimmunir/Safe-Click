@extends('layouts.public', ['hideNavbar' => true, 'hideFooter' => true])

@section('title', 'Sign In — SafeClick')

@section('content')
<div class="min-vh-100 d-flex align-items-center justify-content-center p-3 p-md-4">
    <div class="sc-card w-100 p-4 p-md-5" style="max-width: 420px; border-radius: var(--sc-radius-dialog);">
        <div class="text-center mb-4">
            <a href="{{ url('/') }}" class="d-inline-block mb-3">
                <img src="{{ asset('assets/brand/safeclick-logo.svg') }}" alt="SafeClick" height="32">
            </a>
            <h1 class="h5 fw-semibold mb-1" style="color: var(--sc-navy);">Institution Sign In</h1>
            <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Sign in to your institution account</p>
        </div>

        @if(session('status'))
            <x-sc.alert variant="success" class="mb-3">{{ session('status') }}</x-sc.alert>
        @endif

        @if($errors->any())
            <x-sc.alert variant="danger" class="mb-3">{{ $errors->first() }}</x-sc.alert>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" novalidate>
            @csrf

            <x-sc.input
                name="email"
                label="Email address"
                type="email"
                :value="old('email')"
                :error="$errors->first('email')"
                placeholder="name@institution.edu"
                autocomplete="email"
                required
                autofocus
            />

            <div class="mb-3">
                <label for="password" class="sc-label">Password</label>
                <div class="input-group">
                    <input
                        id="password"
                        name="password"
                        type="password"
                        class="form-control sc-input @error('password') is-invalid @enderror"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >
                    <button
                        class="btn sc-btn-secondary px-3"
                        type="button"
                        id="togglePasswordBtn"
                        aria-label="Show password"
                        aria-pressed="false"
                        style="border-top-left-radius: 0; border-bottom-left-radius: 0;"
                    >
                        <span id="eyeOpenIcon"><x-sc.icon name="eye" :size="16" /></span>
                        <span id="eyeOffIcon" class="d-none"><x-sc.icon name="eye-off" :size="16" /></span>
                    </button>
                </div>
            </div>

            <div class="d-flex align-items-center justify-content-between mb-4" style="font-size: 0.8125rem;">
                <div class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" value="1" id="remember" name="remember" {{ old('remember') ? 'checked' : '' }}>
                    <label class="form-check-label" for="remember" style="color: var(--sc-text);">Remember me</label>
                </div>
                <a href="{{ route('password.request') }}" class="text-decoration-none fw-medium" style="color: var(--sc-primary);">Forgot password?</a>
            </div>

            <x-sc.button type="submit" variant="primary" size="lg" class="w-100 mb-4">
                <span>Sign in</span>
            </x-sc.button>
        </form>

        <div class="p-3 rounded-2 border" style="background: var(--sc-bg); border-color: var(--sc-border) !important; font-size: 0.75rem; color: var(--sc-text-secondary);">
            Accounts are provisioned by your institution administrator.
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('togglePasswordBtn')?.addEventListener('click', function () {
    const input = document.getElementById('password');
    const eyeOpen = document.getElementById('eyeOpenIcon');
    const eyeOff = document.getElementById('eyeOffIcon');
    const isPassword = input.type === 'password';
    input.type = isPassword ? 'text' : 'password';
    eyeOpen.classList.toggle('d-none', isPassword);
    eyeOff.classList.toggle('d-none', !isPassword);
    this.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
    this.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
});
</script>
@endpush
