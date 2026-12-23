@extends('layouts.public', ['hideNavbar' => true, 'hideFooter' => true])

@section('title', 'Forgot Password — SafeClick')

@section('content')
<div class="min-vh-100 d-flex align-items-center justify-content-center p-3 p-md-4">
    <div class="sc-card w-100 p-4 p-md-5" style="max-width: 420px; border-radius: var(--sc-radius-dialog);">
        <div class="text-center mb-4">
            <a href="{{ url('/') }}" class="d-inline-block mb-3">
                <img src="{{ asset('assets/brand/safeclick-logo.svg') }}" alt="SafeClick" height="32">
            </a>
            <h1 class="h5 fw-semibold mb-1" style="color: var(--sc-navy);">Reset your password</h1>
            <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Enter your institution email to receive a time-limited reset link.</p>
        </div>

        @if(session('status'))
            <x-sc.alert variant="success" class="mb-3">{{ session('status') }}</x-sc.alert>
        @endif

        <form method="POST" action="{{ route('password.email') }}" novalidate>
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
            <x-sc.button type="submit" variant="primary" size="lg" class="w-100 mb-3">Send reset link</x-sc.button>
        </form>

        <div class="text-center">
            <a href="{{ route('login') }}" class="text-decoration-none d-inline-flex align-items-center gap-1 fw-medium" style="font-size: 0.8125rem; color: var(--sc-primary);">
                <x-sc.icon name="chevron-left" :size="14" />
                <span>Back to Sign In</span>
            </a>
        </div>
    </div>
</div>
@endsection
