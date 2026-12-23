@extends('layouts.portal', ['portalRole' => 'student', 'activeNav' => 'results'])

@section('title', 'Result Detail: ' . $exam->title . ' — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('student.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Student</a></li>
    <li class="breadcrumb-item"><a href="{{ route('student.results.index') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Results</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">Detail</li>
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
@php
    $writtenItems = $attempt->attemptQuestions->filter(fn ($aq) => $aq->questionVersion->type->isWritten());
@endphp

<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">{{ $exam->title }} — Attempt #{{ $attempt->attempt_number }}</h1>
        <p class="mb-0 small text-secondary">Submitted {{ $attempt->submitted_at?->format('Y-m-d H:i:s') }} UTC &bull; Released {{ $result->released_at?->format('Y-m-d H:i:s') }} UTC</p>
    </div>
    <x-sc.button href="{{ route('student.results.index') }}" variant="secondary">Back to Results</x-sc.button>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <x-sc.card>
            <div class="small text-secondary">Total Score</div>
            <div class="h4 fw-semibold mb-0 sc-tabular-nums" style="color: var(--sc-primary);">{{ number_format((float) $result->total_score, 2) }} / {{ number_format((float) $result->max_score, 2) }}</div>
        </x-sc.card>
    </div>
    <div class="col-md-3">
        <x-sc.card>
            <div class="small text-secondary">Objective / Written</div>
            <div class="h5 fw-semibold mb-0 sc-tabular-nums">
                {{ number_format((float) $result->objective_score, 2) }} / {{ number_format((float) ($result->written_score ?? 0), 2) }}
            </div>
        </x-sc.card>
    </div>
    <div class="col-md-3">
        <x-sc.card>
            <div class="small text-secondary">Percentage</div>
            <div class="h4 fw-semibold mb-0 sc-tabular-nums">{{ number_format((float) $result->percentage, 1) }}%</div>
        </x-sc.card>
    </div>
    <div class="col-md-3">
        <x-sc.card>
            <div class="small text-secondary">Outcome</div>
            <x-sc.badge variant="{{ $result->is_passed ? 'success' : 'danger' }}">{{ $result->is_passed ? 'Passed' : 'Not Passed' }}</x-sc.badge>
        </x-sc.card>
    </div>
</div>

@if($writtenItems->isNotEmpty())
    <div class="mb-4">
        <h2 class="h6 fw-semibold mb-3" style="color: var(--sc-navy);">Written Responses &amp; Instructor Feedback</h2>
        <div class="d-flex flex-column gap-3">
            @foreach($writtenItems as $aq)
                @php
                    $ver = $aq->questionVersion;
                    $ans = $aq->answer;
                    $fb = $ans?->feedback;
                @endphp
                <x-sc.card>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold sc-tabular-nums">Question {{ $aq->order_no }} ({{ $ver->type->label() }})</span>
                        <span class="small fw-semibold sc-tabular-nums" style="color: var(--sc-primary);">
                            {{ number_format((float) ($fb?->marks ?? $ans?->awarded_marks ?? 0), 2) }} / {{ number_format((float) $aq->marks, 2) }} pts
                        </span>
                    </div>
                    <p class="fw-medium mb-2">{{ $ver->body }}</p>
                    <div class="p-3 rounded-2 border mb-2 small" style="background: var(--sc-bg); border-color: var(--sc-border) !important; white-space: pre-line;">
                        <strong>Your Response:</strong>
                        {{ filled($ans?->answer_text) ? $ans->answer_text : 'No response submitted.' }}
                    </div>
                    @if($fb?->feedback_text)
                        <div class="p-3 rounded-2 border small" style="background: #ECFDF5; border-color: #A7F3D0 !important; color: #065F46;">
                            <strong>Instructor Feedback:</strong> {{ $fb->feedback_text }}
                        </div>
                    @endif
                </x-sc.card>
            @endforeach
        </div>
    </div>
@endif

@if($showReview)
    <div class="d-flex flex-column gap-3">
        <h2 class="h6 fw-semibold mb-0" style="color: var(--sc-navy);">Detailed Answer Key Review</h2>
        @foreach($attempt->attemptQuestions as $aq)
            @php
                $ver = $aq->questionVersion;
                $ans = $aq->answer;
            @endphp
            <x-sc.card>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-semibold sc-tabular-nums">Question {{ $aq->order_no }}</span>
                    <span class="small fw-semibold sc-tabular-nums">{{ number_format((float) ($ans?->awarded_marks ?? 0), 2) }} / {{ number_format((float) $aq->marks, 2) }} pts</span>
                </div>
                <p class="fw-medium mb-2">{{ $ver->body }}</p>
                @if($ver->explanation)
                    <div class="p-2 px-3 rounded-2 border small" style="background: var(--sc-bg); border-color: var(--sc-border) !important;">
                        <strong>Explanation:</strong> {{ $ver->explanation }}
                    </div>
                @endif
            </x-sc.card>
        @endforeach
    </div>
@else
    <x-sc.alert variant="info">Detailed objective answer keys and explanations are hidden by the instructor's release policy.</x-sc.alert>
@endif
@endsection
