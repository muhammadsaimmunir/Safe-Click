@extends('layouts.public')

@section('title', 'Technical Requirements & Help — SafeClick')

@section('content')
<section class="py-5">
    <div class="container" style="max-width: 1000px;">
        <div class="mb-4">
            <span class="sc-badge sc-badge-primary mb-2">Student &amp; Proctor Readiness</span>
            <h1 class="h3 fw-semibold mb-2" style="color: var(--sc-navy);">Technical Requirements &amp; Troubleshooting</h1>
            <p class="mb-0" style="color: var(--sc-text-secondary);">Confirm your browser environment before starting a timed Secure Exam Mode assessment.</p>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-6">
                <x-sc.card title="Supported Browsers & Hardware" class="h-100">
                    <ul class="mb-0 ps-3 d-grid gap-2" style="font-size: 0.875rem; color: var(--sc-text-secondary);">
                        <li><strong style="color: var(--sc-navy);">Desktop Recommended:</strong> Google Chrome, Microsoft Edge, or Mozilla Firefox (latest two stable desktop releases).</li>
                        <li><strong style="color: var(--sc-navy);">Fullscreen API:</strong> Required for Secure Exam Mode assessments. Safari mobile/iPadOS restricts standard Fullscreen API behavior on some views.</li>
                        <li><strong style="color: var(--sc-navy);">JavaScript &amp; Cookies:</strong> Must be enabled for CSRF session integrity, timer display, and revision-safe answer autosave.</li>
                        <li><strong style="color: var(--sc-navy);">Display Resolution:</strong> Minimum 1024px desktop viewport recommended for simultaneous question view and navigator grid.</li>
                    </ul>
                </x-sc.card>
            </div>
            <div class="col-md-6">
                <x-sc.card title="Pre-Exam Readiness Checklist" class="h-100">
                    <ul class="mb-0 ps-3 d-grid gap-2" style="font-size: 0.875rem; color: var(--sc-text-secondary);">
                        <li>Close unrelated browser tabs, messaging popups, and OS notification banners that might steal window focus.</li>
                        <li>Connect laptops to AC power and verify a stable wired or Wi-Fi connection before clicking <em>Start Exam</em>.</li>
                        <li>Check your institutional account login early—exam start windows close strictly on the server UTC clock.</li>
                        <li>No browser extensions, native desktop installers, webcam streams, or biometric software are required.</li>
                    </ul>
                </x-sc.card>
            </div>
        </div>

        <x-sc.card title="Common Troubleshooting Guidance" class="mb-4">
            <div class="row g-3" style="font-size: 0.875rem;">
                <div class="col-md-4">
                    <h3 class="h6 fw-semibold mb-1" style="color: var(--sc-navy);">Fullscreen Denied</h3>
                    <p class="mb-0" style="color: var(--sc-text-secondary);">Check browser site permissions and ensure no OS dialog intercepted the click. SafeClick logs the unsupported status cleanly and allows fallback continuation when institution policy permits.</p>
                </div>
                <div class="col-md-4">
                    <h3 class="h6 fw-semibold mb-1" style="color: var(--sc-navy);">Brief Network Drop</h3>
                    <p class="mb-0" style="color: var(--sc-text-secondary);">The header badge changes to Disconnected and queues unsaved edits. Once online, click Retry Sync or continue answering to flush pending revisions.</p>
                </div>
                <div class="col-md-4">
                    <h3 class="h6 fw-semibold mb-1" style="color: var(--sc-navy);">Session Timeout</h3>
                    <p class="mb-0" style="color: var(--sc-text-secondary);">If your session expires before submission, sign back in on the same device—any attempt still inside its server deadline resumes immediately with previously saved answers.</p>
                </div>
            </div>
        </x-sc.card>

        <div class="d-flex flex-wrap gap-2">
            @auth
                <x-sc.button href="{{ url(auth()->user()->role->dashboardPath()) }}" variant="primary">Return to Portal</x-sc.button>
            @else
                <x-sc.button href="{{ route('login') }}" variant="primary">Proceed to Sign In</x-sc.button>
            @endauth
            <x-sc.button href="{{ route('home') }}" variant="secondary">Back to Home</x-sc.button>
        </div>
    </div>
</section>
@endsection
