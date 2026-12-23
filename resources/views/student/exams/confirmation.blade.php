@extends('layouts.portal', ['portalRole' => 'student', 'activeNav' => 'history'])

@section('title', 'Submission Confirmed — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('student.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Student</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">Submission Confirmation</li>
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
<div class="mx-auto" style="max-width: 720px;">
    <x-sc.card class="mb-4">
        <div class="d-flex align-items-start gap-3">
            <div class="p-2 rounded-2" style="background: var(--sc-success-bg); color: var(--sc-success-text);">
                <x-sc.icon name="check-circle" :size="24" />
            </div>
            <div>
                <h1 class="h5 fw-semibold mb-1" style="color: var(--sc-navy);">
                    {{ $attempt->submission_reason === 'manual' ? 'Examination Submitted' : 'Examination Auto-Submitted' }}
                </h1>
                <p class="mb-0 small text-secondary">
                    Your responses for <strong>{{ $exam->title }}</strong> (Attempt #{{ $attempt->attempt_number }}) were finalized on the server at
                    <span class="sc-tabular-nums">{{ $attempt->submitted_at?->format('Y-m-d H:i:s') }} UTC</span>.
                </p>
            </div>
        </div>
    </x-sc.card>

    @if($attempt->status->value === 'pending_review')
        <x-sc.alert variant="warning" class="mb-4">
            This examination includes written questions awaiting instructor grading. Final results will appear once grading and result release are completed.
        </x-sc.alert>
    @elseif($result && $result->released_at !== null)
        <x-sc.card title="Immediate Objective Result Released" class="mb-4">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div>
                    <div class="h4 fw-semibold mb-0 sc-tabular-nums" style="color: var(--sc-primary);">
                        {{ number_format((float) $result->total_score, 2) }} / {{ number_format((float) $result->max_score, 2) }}
                        ({{ number_format((float) $result->percentage, 1) }}%)
                    </div>
                    <div class="small text-secondary mt-1">Released at {{ $result->released_at->format('Y-m-d H:i') }} UTC</div>
                </div>
                <x-sc.badge variant="{{ $result->is_passed ? 'success' : 'danger' }}">
                    {{ $result->is_passed ? 'Passed' : 'Not Passed' }}
                </x-sc.badge>
            </div>
            <div class="mt-3">
                <x-sc.button href="{{ route('student.results.show', $attempt) }}" variant="primary" size="sm">View Full Result Breakdown</x-sc.button>
            </div>
        </x-sc.card>
    @else
        <x-sc.alert variant="info" class="mb-4">
            Your submission has been recorded cleanly. Marks remain hidden until your instructor releases results.
        </x-sc.alert>
    @endif

    <div class="d-flex gap-2">
        <x-sc.button href="{{ route('student.dashboard') }}" variant="primary">Return to Dashboard</x-sc.button>
        <x-sc.button href="{{ route('student.attempts.index') }}" variant="secondary">Attempt History</x-sc.button>
    </div>
</div>
@endsection
