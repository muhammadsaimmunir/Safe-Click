<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SafeClick — Secure Online Examination Platform')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/brand/safeclick-icon.svg') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/safeclick-tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/safeclick-ui.css') }}">
    @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100">
    @unless($hideNavbar ?? false)
        <header class="bg-white border-bottom sticky-top" style="border-color: var(--sc-border) !important; z-index: 40;">
            <div class="container py-2 d-flex align-items-center justify-content-between gap-3" style="max-width: 1200px; min-height: 62px;">
                <a href="{{ url('/') }}" class="d-flex align-items-center text-decoration-none">
                    <img src="{{ asset('assets/brand/safeclick-logo.svg') }}" alt="SafeClick" height="30">
                </a>

                <nav class="d-flex align-items-center gap-1 gap-md-2" aria-label="Primary Navigation">
                    @hasSection('navbar_links')
                        @yield('navbar_links')
                    @else
                        <a href="{{ url('/') }}#features" class="sc-public-nav-link d-none d-lg-inline-block">Features</a>
                        <a href="{{ url('/') }}#how-it-works" class="sc-public-nav-link d-none d-lg-inline-block">How It Works</a>
                        <a href="{{ url('/') }}#security" class="sc-public-nav-link d-none d-md-inline-block">Security</a>
                        <a href="{{ route('help.technical') }}" class="sc-public-nav-link">Requirements &amp; Help</a>
                        @auth
                            <x-sc.button href="{{ url(auth()->user()->role->dashboardPath()) }}" variant="primary" size="sm">Open Portal</x-sc.button>
                        @else
                            <x-sc.button href="{{ route('login') }}" variant="primary" size="sm">Sign In</x-sc.button>
                        @endauth
                    @endif
                </nav>
            </div>
        </header>
    @endunless

    <main class="flex-grow-1">
        @yield('content')
    </main>

    @unless($hideFooter ?? false)
        <footer class="bg-white border-top py-4 mt-auto" style="border-color: var(--sc-border) !important;">
            <div class="container d-flex flex-wrap align-items-center justify-content-between gap-3" style="max-width: 1200px; font-size: 0.8125rem; color: var(--sc-text-secondary);">
                <div class="d-flex align-items-center gap-2">
                    <img src="{{ asset('assets/brand/safeclick-icon.svg') }}" alt="SafeClick" width="20" height="20">
                    <span>&copy; {{ date('Y') }} SafeClick. Secure Online Examination &amp; Assessment Platform.</span>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <a href="{{ route('help.technical') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Technical Help</a>
                    <a href="{{ route('legal.privacy') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Privacy Policy</a>
                    <a href="{{ route('legal.terms') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Terms of Use</a>
                    <a href="{{ route('health') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">System Health</a>
                </div>
            </div>
        </footer>
    @endunless

    <script src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/safeclick-ui.js') }}"></script>
    @stack('scripts')
</body>
</html>
