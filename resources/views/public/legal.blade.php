@extends('layouts.public')

@section('title', ($activeTab === 'terms' ? 'Terms & Acceptable Use' : 'Privacy Policy') . ' — SafeClick')

@section('content')
<section class="py-5">
    <div class="container" style="max-width: 900px;">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h3 fw-semibold mb-1" style="color: var(--sc-navy);">
                    {{ $activeTab === 'terms' ? 'Terms & Institutional Acceptable Use' : 'Privacy & Data Protection Policy' }}
                </h1>
                <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Minimalist governance commitments for academic assessments conducted on SafeClick.</p>
            </div>
            <div class="d-flex gap-2">
                <x-sc.button href="{{ route('legal.privacy') }}" variant="{{ $activeTab === 'privacy' ? 'primary' : 'secondary' }}" size="sm">Privacy Policy</x-sc.button>
                <x-sc.button href="{{ route('legal.terms') }}" variant="{{ $activeTab === 'terms' ? 'primary' : 'secondary' }}" size="sm">Terms &amp; Acceptable Use</x-sc.button>
            </div>
        </div>

        @if($activeTab === 'privacy')
            <x-sc.card class="mb-4" padding="p-4">
                <h2 class="h5 fw-semibold mb-3" style="color: var(--sc-navy);">1. Minimal Data Collection</h2>
                <p style="font-size: 0.9375rem; color: var(--sc-text-secondary);">SafeClick collects only the institutional identity fields (name, email, role, class/group membership), examination responses, scores, feedback, and browser-focus telemetry strictly required to administer and audit assigned assessments.</p>

                <h2 class="h5 fw-semibold mt-4 mb-3" style="color: var(--sc-navy);">2. No Invasive Biometric Capture</h2>
                <p style="font-size: 0.9375rem; color: var(--sc-text-secondary);">SafeClick does not capture webcam video, microphone audio, desktop screenshots, or keystroke biometrics. Browser interruption events are recorded solely as timestamped signals during active examination attempts.</p>

                <h2 class="h5 fw-semibold mt-4 mb-3" style="color: var(--sc-navy);">3. Retention &amp; Security Hygiene</h2>
                <p class="mb-0" style="font-size: 0.9375rem; color: var(--sc-text-secondary);">Passwords are stored using cryptographic one-way hashing, answer keys remain excluded from student payloads prior to authorized release, and audit log retention follows institutional administrator settings.</p>
            </x-sc.card>
        @else
            <x-sc.card class="mb-4" padding="p-4">
                <h2 class="h5 fw-semibold mb-3" style="color: var(--sc-navy);">1. Authorized Institutional Access</h2>
                <p style="font-size: 0.9375rem; color: var(--sc-text-secondary);">Accounts are provisioned exclusively by authorized institution administrators. Users must safeguard credentials and refrain from attempting to access exams, cohorts, or answer data outside assigned permissions.</p>

                <h2 class="h5 fw-semibold mt-4 mb-3" style="color: var(--sc-navy);">2. Examination Conduct &amp; Evidence Review</h2>
                <p style="font-size: 0.9375rem; color: var(--sc-text-secondary);">Students agree to abide by their institution's academic integrity code during Secure Exam Mode sessions. Logged fullscreen exits or visibility changes serve as factual context for instructor review rather than automated misconduct verdicts.</p>

                <h2 class="h5 fw-semibold mt-4 mb-3" style="color: var(--sc-navy);">3. Fair Question Sourcing</h2>
                <p class="mb-0" style="font-size: 0.9375rem; color: var(--sc-text-secondary);">Instructors must import or author only question bank material they are authorized to distribute academically.</p>
            </x-sc.card>
        @endif

        <x-sc.button href="{{ route('home') }}" variant="secondary">Return to Home</x-sc.button>
    </div>
</section>
@endsection
