@extends('layouts.public', ['hideNavbar' => true, 'hideFooter' => true])

@section('title', ($code ?? 'Error') . ' — SafeClick')

@section('content')
<div class="min-vh-100 d-flex align-items-center justify-content-center p-4">
    <div class="sc-card p-4 p-md-5 text-center w-100" style="max-width: 460px; border-radius: var(--sc-radius-dialog);">
        <div class="mb-4">
            <img src="{{ asset('assets/brand/safeclick-logo.svg') }}" alt="SafeClick" height="30">
        </div>
        <div class="mb-3">
            <x-sc.badge variant="danger" :icon="$icon ?? 'alert-triangle'">HTTP {{ $code }} &bull; {{ $label }}</x-sc.badge>
        </div>
        <h1 class="h5 fw-semibold mb-2" style="color: var(--sc-navy);">{{ $heading }}</h1>
        <p class="mb-4" style="font-size: 0.875rem; color: var(--sc-text-secondary);">{{ $message }}</p>
        <div class="d-flex justify-content-center gap-2 flex-wrap">
            @auth
                <x-sc.button href="{{ url(auth()->user()->role->dashboardPath()) }}" variant="primary">Return to Dashboard</x-sc.button>
                <x-sc.button href="{{ url('/') }}" variant="secondary">Home</x-sc.button>
            @else
                <x-sc.button href="{{ url('/') }}" variant="primary">Return to Home</x-sc.button>
                <x-sc.button href="{{ route('login') }}" variant="secondary">Sign In</x-sc.button>
            @endauth
        </div>
    </div>
</div>
@endsection
