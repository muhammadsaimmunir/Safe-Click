@extends('layouts.portal', ['portalRole' => 'student', 'activeNav' => 'exams'])

@section('title', 'Examination Instructions: ' . $exam->title . ' — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('student.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Student</a></li>
    <li class="breadcrumb-item"><a href="{{ route('student.exams.index') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">My Examinations</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">Instructions</li>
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
<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">{{ $exam->title }}</h1>
        <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">
            Instructor: {{ $exam->creator?->name }} &bull; Subject: {{ $exam->subject?->name ?? 'General' }}
        </p>
    </div>
    <x-sc.button href="{{ route('student.exams.index') }}" variant="secondary">Back to Examinations</x-sc.button>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <x-sc.card>
            <div class="small text-secondary">Duration</div>
            <div class="h5 fw-semibold mb-0 sc-tabular-nums">{{ (int) round($exam->duration_seconds / 60) }} Minutes</div>
        </x-sc.card>
    </div>
    <div class="col-md-3">
        <x-sc.card>
            <div class="small text-secondary">Questions</div>
            <div class="h5 fw-semibold mb-0 sc-tabular-nums">{{ $questionCount }} ({{ $mcqCount }} MCQ, {{ $writtenCount }} Written)</div>
        </x-sc.card>
    </div>
    <div class="col-md-3">
        <x-sc.card>
            <div class="small text-secondary">Total Marks &amp; Pass</div>
            <div class="h5 fw-semibold mb-0 sc-tabular-nums">{{ number_format((float) $exam->total_marks, 2) }} ({{ number_format((float) $exam->pass_threshold_percent, 0) }}%)</div>
        </x-sc.card>
    </div>
    <div class="col-md-3">
        <x-sc.card>
            <div class="small text-secondary">Attempts Used</div>
            <div class="h5 fw-semibold mb-0 sc-tabular-nums">{{ $completedCount }} / {{ $exam->attempt_limit }}</div>
        </x-sc.card>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <x-sc.card title="Examination Instructions & Marking Policy" class="mb-4">
            @if($exam->instructions)
                <p class="mb-3" style="white-space: pre-line; font-size: 0.9375rem;">{{ $exam->instructions }}</p>
            @endif

            <dl class="row small mb-0">
                <dt class="col-sm-4 text-secondary">Availability Window (UTC)</dt>
                <dd class="col-sm-8 sc-tabular-nums">{{ $exam->start_at?->format('Y-m-d H:i') }} to {{ $exam->end_at?->format('Y-m-d H:i') }} (Hard Cutoff)</dd>

                <dt class="col-sm-4 text-secondary">Negative Marking</dt>
                <dd class="col-sm-8">
                    @if((float) $exam->negative_marking_ratio > 0)
                        Penalty of {{ number_format((float) $exam->negative_marking_ratio * 100, 0) }}% per wrong objective MCQ response. Unanswered questions receive 0 penalty; total score is floored at 0.00.
                    @else
                        Disabled (0 penalty for incorrect answers).
                    @endif
                </dd>

                <dt class="col-sm-4 text-secondary">Autosave &amp; Reconnection</dt>
                <dd class="col-sm-8">Responses save automatically after changes and periodically. If connectivity drops, pending answers queue locally and synchronize on reconnect while the server timer continues.</dd>

                <dt class="col-sm-4 text-secondary">Browser Environment</dt>
                <dd class="col-sm-8">Desktop Chrome, Edge, or Firefox recommended. Activity events may be logged for instructor review; automated browser controls cannot guarantee prevention of all operating-system actions.</dd>
            </dl>
        </x-sc.card>
    </div>

    <div class="col-lg-4">
        <x-sc.card title="Readiness Confirmation">
            @if(! $access->eligible)
                <x-sc.alert variant="warning" class="mb-3">{{ $access->reason }}</x-sc.alert>
                <x-sc.button href="{{ route('student.exams.index') }}" variant="secondary" class="w-100">Return to List</x-sc.button>
            @elseif($activeAttempt)
                <x-sc.alert variant="info" class="mb-3">
                    An active in-progress attempt (#{{ $activeAttempt->attempt_number }}) is open until {{ $activeAttempt->effective_end_at?->format('H:i:s') }} UTC. Resuming restores all server-saved answers.
                </x-sc.alert>
                <form method="POST" action="{{ route('student.exams.start', $exam) }}">
                    @csrf
                    <input type="hidden" name="readiness_confirmed" value="1">
                    <x-sc.button type="submit" variant="primary" class="w-100">Resume Active Attempt</x-sc.button>
                </form>
            @else
                <form method="POST" action="{{ route('student.exams.start', $exam) }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-check d-flex align-items-start gap-2">
                            <input type="checkbox" class="form-check-input mt-1" name="readiness_confirmed" value="1" required>
                            <span class="small">I confirm I have read the marking rules, server timer cutoff policy, and instructions above and am ready to begin.</span>
                        </label>
                        @error('readiness_confirmed')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                    <x-sc.button type="submit" variant="primary" class="w-100">Start Exam</x-sc.button>
                </form>
            @endif
        </x-sc.card>
    </div>
</div>
@endsection
