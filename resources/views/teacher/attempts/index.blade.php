@extends('layouts.portal', ['portalRole' => 'teacher', 'activeNav' => 'attempts'])

@section('title', 'Live Attempts & Activity Observations — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('teacher.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Teacher</a></li>
    @if($scopedExam)
        <li class="breadcrumb-item"><a href="{{ route('teacher.exams.index') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">My Examinations</a></li>
        <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">{{ $scopedExam->title }} &bull; Live Monitor</li>
    @else
        <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">Live Attempts</li>
    @endif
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
        <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">
            {{ $scopedExam ? $scopedExam->title . ' — Live Monitor' : 'Live Attempts & Activity Observations' }}
        </h1>
        <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">
            Real-time shared-hosting polling overview every <span class="sc-tabular-nums">{{ $pollIntervalSeconds }}s</span>.
        </p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <button id="scMonitorPollToggle" type="button" class="btn btn-sm sc-btn-secondary">
            <x-sc.icon name="activity" :size="15" />
            <span id="scMonitorPollLabel">Auto-Refresh: On</span>
        </button>
        @if($scopedExam)
            <x-sc.button href="{{ route('teacher.attempts.index') }}" variant="ghost">All Exams</x-sc.button>
        @endif
    </div>
</div>

<x-sc.alert variant="info" class="mb-4">
    <strong>Review Policy Notice:</strong> Recorded browser telemetry events (fullscreen exits, visibility changes, focus shifts) are observations requiring instructor review, never automatic proof of misconduct.
</x-sc.alert>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <x-sc.card>
            <div class="small text-secondary mb-1">Total Attempts</div>
            <div id="scKpiTotal" class="h4 fw-semibold mb-0 sc-tabular-nums">{{ $kpis['total'] }}</div>
        </x-sc.card>
    </div>
    <div class="col-md-3">
        <x-sc.card>
            <div class="small text-secondary mb-1">In Progress</div>
            <div id="scKpiInProgress" class="h4 fw-semibold mb-0 sc-tabular-nums" style="color: var(--sc-primary);">{{ $kpis['in_progress'] }}</div>
        </x-sc.card>
    </div>
    <div class="col-md-3">
        <x-sc.card>
            <div class="small text-secondary mb-1">Finalized / Submitted</div>
            <div id="scKpiFinalized" class="h4 fw-semibold mb-0 sc-tabular-nums">{{ $kpis['finalized'] }}</div>
        </x-sc.card>
    </div>
    <div class="col-md-3">
        <x-sc.card>
            <div class="small text-secondary mb-1">Flagged for Review</div>
            <div id="scKpiFlagged" class="h4 fw-semibold mb-0 sc-tabular-nums" style="color: #B45309;">{{ $kpis['flagged'] }}</div>
        </x-sc.card>
    </div>
</div>

<x-sc.card class="mb-4" padding="p-3">
    <form method="GET" action="{{ $scopedExam ? route('teacher.exams.attempts', $scopedExam) : route('teacher.attempts.index') }}" class="row g-2 align-items-end">
        @if(! $scopedExam)
            <div class="col-md-3">
                <label for="monExam" class="sc-label">Examination</label>
                <select id="monExam" name="exam_id" class="form-select sc-input">
                    <option value="">All My Examinations</option>
                    @foreach($exams as $ex)
                        <option value="{{ $ex->id }}" @selected((string)($filters['exam_id'] ?? '') === (string)$ex->id)>{{ $ex->title }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="col-md-3">
            <label for="monSearch" class="sc-label">Student Search</label>
            <input id="monSearch" name="search" type="text" class="form-control sc-input" value="{{ $filters['search'] ?? '' }}" placeholder="Name or email...">
        </div>
        <div class="col-md-2">
            <label for="monStatus" class="sc-label">Status</label>
            <select id="monStatus" name="status" class="form-select sc-input">
                <option value="">All Statuses</option>
                @foreach(['in_progress', 'auto_submitted', 'pending_review', 'graded', 'released'] as $st)
                    <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-check mt-4">
                <input type="checkbox" class="form-check-input" name="flagged_only" value="1" @checked(($filters['flagged_only'] ?? '') === '1')>
                <span class="small fw-medium">Flagged for review</span>
            </label>
        </div>
        <div class="col-md-2">
            <x-sc.button type="submit" variant="secondary" class="w-100">Apply</x-sc.button>
        </div>
    </form>
</x-sc.card>

@if($attempts->isEmpty())
    <x-sc.empty-state icon="activity" title="No student attempts recorded yet" description="Once assigned students start an examination, live progress and recorded browser observations will appear here." />
@else
    <div class="sc-card overflow-hidden">
        <div class="table-responsive">
            <table class="sc-table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Examination</th>
                        <th>Status</th>
                        <th>Progress</th>
                        <th>Interruptions</th>
                        <th>Review Queue</th>
                        <th>Timeline</th>
                    </tr>
                </thead>
                <tbody id="scAttemptsTableBody">
                    @foreach($attempts as $attempt)
                        <tr>
                            <td>
                                <div class="fw-medium">{{ $attempt->student?->name }}</div>
                                <div style="font-size: 0.75rem; color: var(--sc-text-secondary);">{{ $attempt->student?->email }}</div>
                            </td>
                            <td>
                                <div class="small fw-medium">{{ $attempt->exam?->title }}</div>
                                <div class="sc-tabular-nums" style="font-size: 0.75rem; color: var(--sc-text-secondary);">Started {{ $attempt->started_at?->format('Y-m-d H:i') }} UTC</div>
                            </td>
                            <td><x-sc.badge variant="{{ $attempt->status->badgeVariant() }}">{{ $attempt->status->label() }}</x-sc.badge></td>
                            <td class="sc-tabular-nums">{{ $attempt->answers_count }} / {{ $attempt->attempt_questions_count }} saved</td>
                            <td class="sc-tabular-nums">
                                <span>{{ $attempt->interruption_count }}</span>
                                <span class="text-secondary small">({{ $attempt->activity_logs_count }} events)</span>
                            </td>
                            <td>
                                @if($attempt->flagged_for_review)
                                    <x-sc.badge variant="warning">Review Suggested</x-sc.badge>
                                @else
                                    <x-sc.badge variant="neutral">Normal</x-sc.badge>
                                @endif
                            </td>
                            <td>
                                <x-sc.button href="{{ route('teacher.attempts.show', $attempt) }}" variant="secondary" size="sm">Inspect Log</x-sc.button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-top d-flex align-items-center justify-content-between" style="border-color: var(--sc-border) !important;">
            <span class="small text-secondary">Showing {{ $attempts->firstItem() }}–{{ $attempts->lastItem() }} of {{ $attempts->total() }}</span>
            {{ $attempts->links() }}
        </div>
    </div>
@endif

@php
    $pollUrl = route('teacher.attempts.poll', array_filter([
        'exam_id' => $filters['exam_id'] ?? null,
        'status' => $filters['status'] ?? null,
        'flagged_only' => $filters['flagged_only'] ?? null,
        'search' => $filters['search'] ?? null,
    ]));
@endphp
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tbody = document.getElementById('scAttemptsTableBody');
    const toggleBtn = document.getElementById('scMonitorPollToggle');
    const toggleLabel = document.getElementById('scMonitorPollLabel');
    if (!tbody || !toggleBtn) return;

    let polling = true;
    const pollIntervalMs = {{ (int) $pollIntervalSeconds * 1000 }};
    const pollUrl = @json($pollUrl);

    const allowedVariants = new Set(['success', 'warning', 'danger', 'info', 'neutral', 'primary', 'navy']);
    const esc = (val) => String(val ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    const safeVariant = (val) => allowedVariants.has(val) ? val : 'neutral';

    toggleBtn.addEventListener('click', () => {
        polling = !polling;
        toggleLabel.textContent = polling ? 'Auto-Refresh: On' : 'Auto-Refresh: Paused';
    });

    setInterval(async () => {
        if (!polling) return;
        try {
            const resp = await fetch(pollUrl, { headers: { 'Accept': 'application/json' } });
            if (!resp.ok) return;
            const data = await resp.json();

            document.getElementById('scKpiTotal').textContent = data.kpis.total;
            document.getElementById('scKpiInProgress').textContent = data.kpis.in_progress;
            document.getElementById('scKpiFinalized').textContent = data.kpis.finalized;
            document.getElementById('scKpiFlagged').textContent = data.kpis.flagged;

            tbody.innerHTML = data.rows.map((r) => `
                <tr>
                    <td>
                        <div class="fw-medium">${esc(r.student_name)}</div>
                        <div style="font-size: 0.75rem; color: var(--sc-text-secondary);">${esc(r.student_email)}</div>
                    </td>
                    <td>
                        <div class="small fw-medium">${esc(r.exam_title)}</div>
                        <div class="sc-tabular-nums" style="font-size: 0.75rem; color: var(--sc-text-secondary);">Started ${esc(r.started_at_utc)} UTC</div>
                    </td>
                    <td><span class="sc-badge sc-badge-${safeVariant(r.status_variant)}">${esc(r.status_label)}</span></td>
                    <td class="sc-tabular-nums">${r.answers_count} / ${r.questions_count} saved</td>
                    <td class="sc-tabular-nums">${r.interruption_count} <span class="text-secondary small">(${r.activity_logs_count} events)</span></td>
                    <td>${r.flagged_for_review ? '<span class="sc-badge sc-badge-warning">Review Suggested</span>' : '<span class="sc-badge sc-badge-neutral">Normal</span>'}</td>
                    <td><a href="${esc(r.detail_url)}" class="btn btn-sm sc-btn-secondary">Inspect Log</a></td>
                </tr>
            `).join('');
        } catch (err) {
            // Silent retry on transient polling failure.
        }
    }, pollIntervalMs);
});
</script>
@endpush
@endsection
