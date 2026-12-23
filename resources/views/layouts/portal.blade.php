<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Portal — SafeClick')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/brand/safeclick-icon.svg') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/safeclick-tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/safeclick-ui.css') }}">
    @stack('styles')
</head>
<body>
    <div class="sc-portal-wrapper">
        <x-sc.sidebar :role="$portalRole ?? 'student'" :active="$activeNav ?? 'overview'" />

        <div class="sc-portal-main">
            <header class="sc-topbar">
                <div class="d-flex align-items-center gap-3">
                    <button id="scMobileMenuToggle" type="button" class="btn btn-sm sc-btn-ghost d-xl-none p-1" aria-label="Open navigation menu">
                        <x-sc.icon name="menu" :size="20" />
                    </button>
                    <nav aria-label="Breadcrumb">
                        <ol class="breadcrumb mb-0" style="font-size: 0.8125rem;">
                            @yield('breadcrumbs')
                        </ol>
                    </nav>
                </div>

                <div class="d-flex align-items-center gap-3">
                    @yield('topbar_actions')
                    <div class="dropdown">
                        <button class="btn btn-sm sc-btn-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <x-sc.icon name="user" :size="16" />
                            <span>{{ auth()->user()->name ?? ($portalUserLabel ?? 'SafeClick Account') }}</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" style="border-radius: 8px; border-color: var(--sc-border);">
                            @hasSection('account_menu')
                                @yield('account_menu')
                            @else
                                <li><a class="dropdown-item" href="{{ route('profile.show') }}">Profile &amp; Password</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-danger">Sign Out</button>
                                    </form>
                                </li>
                            @endif
                        </ul>
                    </div>
                </div>
            </header>

            <main class="sc-content-area flex-grow-1">
                @if(session('status'))
                    <x-sc.alert variant="success" class="mb-4">{{ session('status') }}</x-sc.alert>
                @endif
                @if(session('error'))
                    <x-sc.alert variant="danger" class="mb-4">{{ session('error') }}</x-sc.alert>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <script src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/chartjs/chart.umd.min.js') }}"></script>
    <script src="{{ asset('assets/js/safeclick-ui.js') }}"></script>
    @stack('scripts')
</body>
</html>
