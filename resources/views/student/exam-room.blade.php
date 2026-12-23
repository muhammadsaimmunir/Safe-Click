@extends('layouts.exam-room')

@section('title', $attempt->exam->title . ' — SafeClick Examination Room')

@push('styles')
<style>
    .sc-exam-header {
        height: 58px;
        background: var(--sc-navy);
        color: #F8FAFC;
        border-bottom: 1px solid rgba(226, 232, 240, 0.14);
        position: sticky;
        top: 0;
        z-index: 40;
    }
    .sc-exam-shell {
        max-width: 1280px;
        margin: 0 auto;
        padding: 24px 16px 48px;
        display: grid;
        grid-template-columns: minmax(0, 1fr) 290px;
        gap: 24px;
        align-items: start;
    }
    @media (max-width: 991.98px) {
        .sc-exam-shell {
            grid-template-columns: 1fr;
        }
    }
    .sc-nav-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 8px;
    }
    .sc-qnav-btn {
        position: relative;
        height: 40px;
        border-radius: 8px;
        font-size: 0.8125rem;
        font-weight: 600;
        border: 1px solid var(--sc-border-strong);
        background: #FFFFFF;
        color: var(--sc-text);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.12s ease;
    }
    .sc-qnav-btn.is-answered {
        background: var(--sc-primary);
        border-color: var(--sc-primary);
        color: #FFFFFF;
    }
    .sc-qnav-btn.is-review {
        border: 2px solid #D97706;
    }
    .sc-qnav-btn.is-current {
        outline: 2px solid var(--sc-navy);
        outline-offset: 2px;
    }
    .sc-qnav-review-dot {
        position: absolute;
        top: -4px;
        right: -4px;
        width: 10px;
        height: 10px;
        border-radius: 999px;
        background: #F59E0B;
        border: 2px solid #FFFFFF;
    }
    .sc-option-card {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 12px 14px;
        border: 1px solid var(--sc-border-strong);
        border-radius: 8px;
        background: #FFFFFF;
        cursor: pointer;
        transition: border-color 0.12s ease, background-color 0.12s ease;
    }
    .sc-option-card:hover {
        border-color: var(--sc-primary);
        background: #F8FAFC;
    }
    .sc-option-card.is-selected {
        border-color: var(--sc-primary);
        background: rgba(15, 118, 110, 0.06);
    }
    .sc-stem-protected {
        user-select: none;
        -webkit-user-select: none;
    }
</style>
@endpush

@section('content')
<header class="sc-exam-header d-flex align-items-center justify-content-between px-3 px-lg-4 gap-3">
    <div class="d-flex align-items-center gap-3 min-w-0">
        <img src="{{ asset('assets/brand/safeclick-logo-dark.svg') }}" alt="SafeClick" height="24" class="d-none d-sm-inline">
        <img src="{{ asset('assets/brand/safeclick-icon.svg') }}" alt="SafeClick" width="24" height="24" class="d-inline d-sm-none">
        <span style="color: rgba(248,250,252,0.3);">|</span>
        <span class="fw-medium text-truncate" style="font-size: 0.875rem; color: #F8FAFC;">{{ $attempt->exam->title }}</span>
    </div>

    <div class="d-flex align-items-center gap-2 gap-md-3 flex-shrink-0">
        <div id="scTimerBox" class="px-2 px-md-3 py-1 rounded-2 d-flex align-items-center gap-2 sc-tabular-nums fw-semibold"
             style="background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.16); color: #2DD4BF; font-size: 0.9375rem;">
            <x-sc.icon name="clock" :size="15" />
            <span id="scTimerDisplay">--:--:--</span>
        </div>

        <span id="scAutosaveStatus" class="sc-badge sc-badge-success d-none d-md-inline-flex">Saved</span>
        <span id="scNetworkStatus" class="sc-badge sc-badge-info d-none d-lg-inline-flex">Online</span>

        <button id="scOpenSubmitModalBtn" type="button" class="btn btn-sm sc-btn-primary">
            Submit Exam
        </button>
    </div>
</header>

<main class="sc-exam-shell">
    {{-- Primary Question Area --}}
    <section class="sc-card p-4" aria-live="polite">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pb-3 mb-3 border-bottom" style="border-color: var(--sc-border) !important;">
            <div class="d-flex align-items-center gap-2">
                <span id="scQuestionIndexLabel" class="fw-semibold sc-tabular-nums" style="color: var(--sc-navy);">Question 1</span>
                <span id="scQuestionTypeBadge" class="sc-badge sc-badge-info">MCQ</span>
            </div>
            <span id="scQuestionMarksBadge" class="fw-semibold sc-tabular-nums small" style="color: var(--sc-primary);">1.00 Marks</span>
        </div>

        <div id="scQuestionStem" class="fw-medium mb-4 {{ ($payload['restrict_copy_paste'] ?? true) ? 'sc-stem-protected' : '' }}" style="font-size: 1rem; line-height: 1.6; color: var(--sc-text);">
            Loading question...
        </div>

        <div id="scResponseContainer" class="mb-4"></div>

        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pt-3 border-top" style="border-color: var(--sc-border) !important;">
            <button id="scMarkReviewBtn" type="button" class="btn btn-sm sc-btn-secondary">
                <x-sc.icon name="bookmark" :size="15" />
                <span id="scMarkReviewLabel">Mark for Review</span>
            </button>

            <div class="d-flex gap-2">
                <button id="scPrevBtn" type="button" class="btn btn-sm sc-btn-secondary">
                    <x-sc.icon name="chevron-left" :size="15" />
                    <span>Previous</span>
                </button>
                <button id="scNextBtn" type="button" class="btn btn-sm sc-btn-primary">
                    <span>Next</span>
                    <x-sc.icon name="chevron-right" :size="15" />
                </button>
            </div>
        </div>
    </section>

    {{-- Question Navigator Sidebar --}}
    <aside class="sc-card p-4" aria-label="Question Navigator">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="h6 fw-semibold mb-0" style="color: var(--sc-navy);">Question Navigator</h2>
            <span id="scProgressCounter" class="small fw-semibold sc-tabular-nums" style="color: var(--sc-primary);">0 / 0</span>
        </div>

        <div class="progress mb-3" style="height: 6px; background: var(--sc-surface-muted);">
            <div id="scProgressBar" class="progress-bar" role="progressbar" style="width: 0%; background-color: var(--sc-primary);" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
        </div>

        <div id="scQuestionGrid" class="sc-nav-grid mb-3"></div>

        <div class="d-flex flex-column gap-1 pt-2 border-top small" style="border-color: var(--sc-border) !important; color: var(--sc-text-secondary);">
            <div><span class="d-inline-block rounded-1 me-2" style="width: 10px; height: 10px; background: var(--sc-primary);"></span>Answered</div>
            <div><span class="d-inline-block rounded-1 me-2" style="width: 10px; height: 10px; border: 2px solid #D97706;"></span>Marked for Review</div>
            <div><span class="d-inline-block rounded-1 me-2" style="width: 10px; height: 10px; border: 1px solid var(--sc-border-strong); background: #FFFFFF;"></span>Unanswered</div>
        </div>
    </aside>
</main>

{{-- Submission Confirmation Modal --}}
<x-sc.modal id="scSubmitConfirmModal" title="Confirm Final Submission">
    <p class="small text-secondary mb-3">Once submitted, answers become final and cannot be changed.</p>
    <div class="row g-2 text-center mb-3">
        <div class="col-4">
            <div class="p-2 rounded-2 border" style="border-color: var(--sc-border) !important;">
                <div class="small text-secondary">Answered</div>
                <div id="scConfirmAnswered" class="h5 fw-semibold mb-0 sc-tabular-nums" style="color: var(--sc-primary);">0</div>
            </div>
        </div>
        <div class="col-4">
            <div class="p-2 rounded-2 border" style="border-color: var(--sc-border) !important;">
                <div class="small text-secondary">Unanswered</div>
                <div id="scConfirmUnanswered" class="h5 fw-semibold mb-0 sc-tabular-nums">0</div>
            </div>
        </div>
        <div class="col-4">
            <div class="p-2 rounded-2 border" style="border-color: var(--sc-border) !important;">
                <div class="small text-secondary">For Review</div>
                <div id="scConfirmReview" class="h5 fw-semibold mb-0 sc-tabular-nums" style="color: #B45309;">0</div>
            </div>
        </div>
    </div>
    <x-slot:footer>
        <button type="button" class="btn btn-sm sc-btn-secondary" data-bs-dismiss="modal">Return to Exam</button>
        <form id="scFinalSubmitForm" method="POST" action="{{ route('attempts.submit', $attempt) }}">
            @csrf
            <input type="hidden" name="reason" value="manual">
            <button id="scConfirmSubmitBtn" type="submit" class="btn btn-sm sc-btn-primary">Confirm &amp; Submit Exam</button>
        </form>
    </x-slot:footer>
</x-sc.modal>

{{-- Time Expired Auto-Submit Modal --}}
<div class="modal fade" id="scExpiredModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content sc-modal-content p-4 text-center">
            <h2 class="h5 fw-semibold mb-2" style="color: var(--sc-navy);">Time Expired</h2>
            <p class="small text-secondary mb-3">Your authoritative server examination window has ended. Finalizing your saved responses cleanly...</p>
            <div class="spinner-border text-secondary mx-auto" role="status"><span class="visually-hidden">Submitting...</span></div>
        </div>
    </div>
</div>

{{-- Session Expiry / Re-authentication Modal --}}
<div class="modal fade" id="scSessionExpiredModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content sc-modal-content p-4">
            <h2 class="h5 fw-semibold mb-2" style="color: var(--sc-navy);">Session Expired</h2>
            <p class="small text-secondary mb-3">Your session expired or CSRF token rotated. All previously synced answers remain safely stored on the server, and local unsaved edits are queued in your browser.</p>
            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('login') }}" target="_blank" rel="noopener" class="btn btn-sm sc-btn-secondary">Open Sign-In Tab</a>
                <button type="button" onclick="window.location.reload()" class="btn btn-sm sc-btn-primary">Reload &amp; Resume</button>
            </div>
        </div>
    </div>
</div>

{{-- Secure Exam Mode Entry Gate (User-Gesture Fullscreen Request + Transparent Unsupported/Denied Handling) --}}
<div id="scFullscreenGateOverlay" class="d-none position-fixed top-0 start-0 w-100 h-100 align-items-center justify-content-center p-3"
     style="background: rgba(16, 24, 40, 0.96); z-index: 9998;" role="dialog" aria-modal="true" aria-labelledby="scGateTitle">
    <div class="sc-card p-4" style="max-width: 500px; width: 100%; background: #FFFFFF;">
        <div class="d-flex align-items-center gap-3 mb-3">
            <div class="p-2 rounded-2" style="background: rgba(15, 118, 110, 0.1); color: var(--sc-primary);">
                <x-sc.icon name="maximize-2" :size="22" />
            </div>
            <div>
                <h2 id="scGateTitle" class="h5 fw-semibold mb-0" style="color: var(--sc-navy);">Secure Exam Mode Required</h2>
                <div class="small text-secondary">Browser Fullscreen &amp; Activity Monitoring</div>
            </div>
        </div>
        <p id="scGateDescription" class="small text-secondary mb-3">
            Click below to enter browser fullscreen mode before interacting with questions. SafeClick monitors focus/visibility events within this tab as instructor review evidence; browser controls do not override your operating system.
        </p>
        <div id="scGateWarning" class="d-none alert alert-warning small py-2 px-3 mb-3"></div>
        <div class="d-flex flex-wrap gap-2 justify-content-end">
            <button id="scGateContinueFallbackBtn" type="button" class="btn btn-sm sc-btn-secondary d-none">Continue With Telemetry Logged</button>
            <button id="scGateEnterFullscreenBtn" type="button" class="btn btn-sm sc-btn-primary">Enter Fullscreen &amp; Begin</button>
        </div>
    </div>
</div>

{{-- Mandatory Fullscreen Interruption Overlay (FR-13: Locked 10s Countdown + User-Triggered Return) --}}
<div id="scInterruptionOverlay" class="d-none position-fixed top-0 start-0 w-100 h-100 align-items-center justify-content-center p-3"
     style="background: rgba(16, 24, 40, 0.97); z-index: 9999;" role="dialog" aria-modal="true" aria-labelledby="scInterruptTitle">
    <div class="sc-card p-4 text-center" style="max-width: 480px; width: 100%; background: #FFFFFF;">
        <div class="d-inline-flex p-3 rounded-circle mb-3" style="background: var(--sc-warning-bg); color: var(--sc-warning-text);">
            <x-sc.icon name="shield-alert" :size="28" />
        </div>
        <h2 id="scInterruptTitle" class="h5 fw-semibold mb-2" style="color: var(--sc-navy);">Fullscreen Mode Exited</h2>
        <p class="small text-secondary mb-3">
            Exiting fullscreen pauses question interaction and logs a <strong>fullscreen_exited</strong> observation for instructor review. Any previously answered responses continue saving cleanly.
        </p>

        <div class="p-3 rounded-2 border mb-3" style="border-color: var(--sc-border) !important; background: var(--sc-bg);">
            <div class="small text-secondary mb-1">Return available in</div>
            <div id="scInterruptCountdown" class="h2 fw-bold mb-0 sc-tabular-nums" style="color: var(--sc-navy);">00:10</div>
        </div>

        <p id="scInterruptPolicyNote" class="small text-secondary mb-3">
            {{ ($payload['timer_continues_during_interruption'] ?? true)
                ? 'Your authoritative server examination timer continues running during this interruption per exam policy.'
                : 'Per exam policy, elapsed interruption time will be reconciled against your attempt timer upon returning to fullscreen (subject to exam window closing time).' }}
        </p>

        <div id="scInterruptError" class="d-none alert alert-warning small py-2 px-3 mb-3 text-start"></div>

        <button id="scReturnFullscreenBtn" type="button" class="btn sc-btn-primary w-100" disabled>
            Return to Fullscreen
        </button>
    </div>
</div>

@php
    $bootstrapConfig = [
        'payload' => $payload,
        'endpoints' => [
            'saveAnswer' => route('attempts.answers.save', $attempt),
            'toggleReviewTemplate' => url('/attempts/' . $attempt->id . '/questions/__AQ__/review'),
            'events' => route('attempts.events.store', $attempt),
            'submit' => route('attempts.submit', $attempt),
            'questions' => route('attempts.questions', $attempt),
        ],
    ];
@endphp
<script type="application/json" id="scExamBootstrap">
@json($bootstrapConfig)
</script>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/exam-room.js') }}"></script>
@endpush
