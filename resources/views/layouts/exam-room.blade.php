<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Examination Room — SafeClick')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/brand/safeclick-icon.svg') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/safeclick-tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/safeclick-ui.css') }}">
    @stack('styles')
</head>
<body style="background-color: var(--sc-bg); color: var(--sc-text); min-height: 100vh;">
    @yield('content')

    <script src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    @stack('scripts')
</body>
</html>
