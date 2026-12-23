@extends('layouts.portal', ['portalRole' => 'admin', 'activeNav' => 'settings'])

@section('title', 'System Settings — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Admin</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">System Settings</li>
@endsection

@section('account_menu')
    @include('admin.partials.account-menu')
@endsection

@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}">
    @csrf
    @method('PUT')

    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
        <div>
            <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">System Settings</h1>
            <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Institutional preferences, examination defaults, interruption policies, and retention rules.</p>
        </div>
        <x-sc.button type="submit" variant="primary">Save Changes</x-sc.button>
    </div>

    @if($errors->any())
        <x-sc.alert variant="danger" class="mb-4">{{ $errors->first() }}</x-sc.alert>
    @endif

    <div class="row g-4">
        <div class="col-lg-6">
            <x-sc.card title="Institutional Preferences" class="h-100">
                <x-sc.input name="institution_name" label="Institution Name" :value="old('institution_name', $values['institution_name'])" required />
                <div class="mb-3">
                    <label for="display_timezone" class="sc-label">Display Timezone</label>
                    <select id="display_timezone" name="display_timezone" class="form-select sc-input">
                        @foreach($timezones as $tz)
                            <option value="{{ $tz }}" @selected(old('display_timezone', $values['display_timezone']) === $tz)>{{ $tz }}</option>
                        @endforeach
                    </select>
                    <div class="mt-1" style="font-size: 0.75rem; color: var(--sc-text-secondary);">All database timestamps remain stored authoritatively in UTC.</div>
                </div>
                <x-sc.input name="academic_term" label="Academic Term" :value="old('academic_term', $values['academic_term'])" required />
            </x-sc.card>
        </div>

        <div class="col-lg-6">
            <x-sc.card title="Examination Defaults" class="h-100">
                <x-sc.input name="default_pass_threshold_percent" label="Default Pass Threshold (%)" type="number" min="0" max="100" :value="old('default_pass_threshold_percent', $values['default_pass_threshold_percent'])" required />
                <x-sc.input name="default_attempt_limit" label="Default Attempt Limit" type="number" min="1" max="20" :value="old('default_attempt_limit', $values['default_attempt_limit'])" required />
                <div class="mb-3">
                    <label for="default_release_mode" class="sc-label">Default Result Release Mode</label>
                    <select id="default_release_mode" name="default_release_mode" class="form-select sc-input">
                        <option value="manual" @selected(old('default_release_mode', $values['default_release_mode']) === 'manual')>Manual Teacher Release</option>
                        <option value="immediate_objective" @selected(old('default_release_mode', $values['default_release_mode']) === 'immediate_objective')>Immediate Objective Auto-Release</option>
                    </select>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="default_negative_marking_enabled" name="default_negative_marking_enabled" value="1" @checked(old('default_negative_marking_enabled', $values['default_negative_marking_enabled']))>
                    <label class="form-check-label" for="default_negative_marking_enabled">Enable Negative Marking by Default</label>
                </div>
            </x-sc.card>
        </div>

        <div class="col-lg-6">
            <x-sc.card title="Secure Exam & Interruption Policies" class="h-100">
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="secure_mode_default" name="secure_mode_default" value="1" @checked(old('secure_mode_default', $values['secure_mode_default']))>
                    <label class="form-check-label" for="secure_mode_default">Enable Secure Exam Mode by Default</label>
                </div>
                <div class="mb-3">
                    <label for="interruption_countdown_seconds" class="sc-label">Interruption Overlay Countdown (Seconds)</label>
                    <input id="interruption_countdown_seconds" type="number" class="form-control sc-input" value="{{ $values['interruption_countdown_seconds'] }}" disabled>
                    <div class="mt-1" style="font-size: 0.75rem; color: var(--sc-text-secondary);">Locked to 10 seconds per specification (FR-13).</div>
                </div>
                <x-sc.input name="interruption_flag_threshold" label="Teacher Review Flag Threshold (Fullscreen Exits)" type="number" min="1" max="50" :value="old('interruption_flag_threshold', $values['interruption_flag_threshold'])" required />
            </x-sc.card>
        </div>

        <div class="col-lg-6">
            <x-sc.card title="Data Retention & Privacy Rules" class="h-100">
                <x-sc.input name="activity_log_retention_days" label="Exam Activity Log Retention (Days)" type="number" min="30" max="3650" :value="old('activity_log_retention_days', $values['activity_log_retention_days'])" required />
                <x-sc.input name="audit_log_retention_days" label="System Audit Log Retention (Days)" type="number" min="90" max="3650" :value="old('audit_log_retention_days', $values['audit_log_retention_days'])" required />
                <x-sc.alert variant="info" icon="shield-check">
                    Webcam, microphone, and biometric proctoring remain disabled by institutional privacy policy.
                </x-sc.alert>
            </x-sc.card>
        </div>
    </div>
</form>

<x-sc.card title="Manual Retention Maintenance" subtitle="Enforce configured activity_logs and audit_logs retention windows immediately (scheduled daily via cron)" class="mt-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
        <p class="small text-secondary mb-0">
            Deletes only activity events older than <strong>{{ $values['activity_log_retention_days'] }} days</strong> and audit records older than <strong>{{ $values['audit_log_retention_days'] }} days</strong>, recording a summary cleanup audit event.
        </p>
        <form method="POST" action="{{ route('admin.settings.prune-logs') }}">
            @csrf
            <x-sc.button type="submit" variant="secondary">Run Retention Cleanup Now</x-sc.button>
        </form>
    </div>
</x-sc.card>
@endsection
