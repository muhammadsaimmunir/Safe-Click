@extends('layouts.portal', ['portalRole' => 'teacher', 'activeNav' => 'attempts'])

@section('title', 'Attempt Activity Log — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('teacher.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Teacher</a></li>
    <li class="breadcrumb-item"><a href="{{ route('teacher.attempts.index') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Live Attempts</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">Attempt #{{ $attempt->attempt_number }}</li>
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
        <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">{{ $attempt->student?->name }} — {{ $attempt->exam?->title }}</h1>
        <p class="mb-0 small text-secondary">Attempt #{{ $attempt->attempt_number }} &bull; Started {{ $attempt->started_at?->format('Y-m-d H:i:s') }} UTC &bull; Effective End {{ $attempt->effective_end_at?->format('Y-m-d H:i:s') }} UTC</p>
    </div>
    <x-sc.button href="{{ route('teacher.exams.attempts', $attempt->exam) }}" variant="secondary">Back to Exam Monitor</x-sc.button>
</div>

<x-sc.alert variant="info" class="mb-4">
    <strong>Instructor Interpretation Guideline:</strong> Browser telemetry reflects focus, visibility, or fullscreen events captured by the student's browser. Network drops, OS notifications, or assistive technologies can trigger focus changes; treat observations strictly as contextual cues for human review.
</x-sc.alert>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <x-sc.card>
            <div class="small text-secondary mb-1">Attempt Status</div>
            <x-sc.badge variant="{{ $attempt->status->badgeVariant() }}">{{ $attempt->status->label() }}</x-sc.badge>
        </x-sc.card>
    </div>
    <div class="col-md-3">
        <x-sc.card>
            <div class="small text-secondary mb-1">Saved Progress</div>
            <div class="h5 fw-semibold mb-0 sc-tabular-nums">{{ $attempt->answers_count }} / {{ $attempt->attempt_questions_count }}</div>
        </x-sc.card>
    </div>
    <div class="col-md-3">
        <x-sc.card>
            <div class="small text-secondary mb-1">Fullscreen Interruptions</div>
            <div class="h5 fw-semibold mb-0 sc-tabular-nums">{{ $attempt->interruption_count }}</div>
        </x-sc.card>
    </div>
    <div class="col-md-3">
        <x-sc.card>
            <div class="small text-secondary mb-1">Review Cue</div>
            <x-sc.badge variant="{{ $attempt->flagged_for_review ? 'warning' : 'neutral' }}">
                {{ $attempt->flagged_for_review ? 'Review Suggested' : 'Normal' }}
            </x-sc.badge>
        </x-sc.card>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <x-sc.card title="Chronological Browser Activity Timeline ({{ $logs->count() }} events)">
            @if($logs->isEmpty())
                <x-sc.empty-state icon="activity" title="No browser interruption events logged" description="No fullscreen exits, focus changes, or shortcut blocks were reported for this attempt." />
            @else
                <div class="table-responsive">
                    <table class="sc-table mb-0">
                        <thead>
                            <tr>
                                <th>Server Time (UTC)</th>
                                <th>Event Observation</th>
                                <th>Context Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($logs as $log)
                                <tr>
                                    <td class="sc-tabular-nums small">{{ $log->event_time?->format('Y-m-d H:i:s') }}</td>
                                    <td><x-sc.badge variant="{{ $log->event_type->badgeVariant() }}">{{ $log->event_type->label() }}</x-sc.badge></td>
                                    <td class="small text-secondary">
                                        @if($log->details_json)
                                            @foreach($log->details_json as $k => $v)
                                                <span class="me-2"><strong>{{ $k }}:</strong> {{ is_bool($v) ? ($v ? 'true' : 'false') : $v }}</span>
                                            @endforeach
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-sc.card>
    </div>

    <div class="col-lg-4">
        <x-sc.card title="Instructor Review Notes" class="mb-4">
            <form method="POST" action="{{ route('teacher.attempts.review-note', $attempt) }}">
                @csrf
                <div class="mb-3">
                    <label for="reviewNotes" class="sc-label">Observation Notes</label>
                    <textarea id="reviewNotes" name="review_notes" rows="5" class="form-control sc-input" placeholder="Record technical context, student explanation, or follow-up observations...">{{ old('review_notes', $attempt->review_notes) }}</textarea>
                </div>
                <x-sc.button type="submit" variant="primary" class="w-100">Save Review Note</x-sc.button>
            </form>
        </x-sc.card>

        @if($eventSummary !== [])
            <x-sc.card title="Event Breakdown">
                <div class="d-flex flex-column gap-2 small">
                    @foreach($eventSummary as $eventKey => $count)
                        <div class="d-flex justify-content-between">
                            <span class="text-secondary">{{ ucwords(str_replace('_', ' ', $eventKey)) }}</span>
                            <span class="fw-semibold sc-tabular-nums">{{ $count }}</span>
                        </div>
                    @endforeach
                </div>
            </x-sc.card>
        @endif
    </div>
</div>
@endsection
