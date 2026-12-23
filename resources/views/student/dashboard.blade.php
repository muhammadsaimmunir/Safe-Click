@extends('layouts.portal', ['portalRole' => 'student', 'activeNav' => 'overview'])

@section('title', 'Student Overview — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">Student / Overview</li>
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
    $openCount = $assignedExams->filter(fn ($i) => $i['eligibility']->windowState === 'open')->count();
    $upcomingCount = $assignedExams->filter(fn ($i) => $i['eligibility']->windowState === 'upcoming')->count();
@endphp

<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">Student Overview</h1>
        <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Welcome, {{ $student->name }}. Review assigned examinations, schedules, and released results.</p>
    </div>
    <x-sc.button href="{{ route('student.exams.index') }}" variant="primary">
        <x-sc.icon name="file-text" :size="16" />
        <span>My Examinations</span>
    </x-sc.button>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <x-sc.card>
            <div class="text-secondary mb-1" style="font-size: 0.8125rem;">Open Now</div>
            <div class="h4 fw-semibold mb-0 sc-tabular-nums" style="color: var(--sc-primary);">{{ $openCount }}</div>
        </x-sc.card>
    </div>
    <div class="col-md-3">
        <x-sc.card>
            <div class="text-secondary mb-1" style="font-size: 0.8125rem;">Upcoming Scheduled</div>
            <div class="h4 fw-semibold mb-0 sc-tabular-nums">{{ $upcomingCount }}</div>
        </x-sc.card>
    </div>
    <div class="col-md-3">
        <x-sc.card>
            <div class="text-secondary mb-1" style="font-size: 0.8125rem;">Released Results</div>
            <div class="h4 fw-semibold mb-1 sc-tabular-nums">{{ $releasedResults->total() }}</div>
            @if(($performance['average_percent'] ?? null) !== null)
                <div style="font-size: 0.75rem; color: var(--sc-primary);">Avg: {{ number_format($performance['average_percent'], 1) }}%</div>
            @endif
        </x-sc.card>
    </div>
    <div class="col-md-3">
        <x-sc.card>
            <div class="text-secondary mb-1" style="font-size: 0.8125rem;">Enrolled Classes</div>
            <div class="h4 fw-semibold mb-0 sc-tabular-nums">{{ $enrolledClasses->count() }}</div>
        </x-sc.card>
    </div>
</div>

<div class="mb-4">
    <h2 class="h6 fw-semibold mb-3" style="color: var(--sc-navy);">Assigned Examinations</h2>
    @if($assignedExams->isEmpty())
        <x-sc.empty-state icon="file-text" title="No examinations assigned" description="Published examinations assigned to your classes, groups, or account will appear here." />
    @else
        <x-sc.table :headers="['Examination', 'Instructor', 'Window (UTC)', 'Duration', 'Attempts', 'Availability', 'Action']">
            @foreach($assignedExams->take(6) as $row)
                @php
                    $exam = $row['exam'];
                    $elig = $row['eligibility'];
                    $badge = match ($elig->windowState) {
                        'open' => ['success', $elig->canResumeInProgress ? 'Resume Open' : 'Open Now'],
                        'upcoming' => ['info', 'Upcoming'],
                        'exhausted' => ['warning', 'Limit Reached'],
                        default => ['neutral', 'Closed'],
                    };
                @endphp
                <tr>
                    <td>
                        <div class="fw-medium">{{ $exam->title }}</div>
                        <div style="font-size: 0.75rem; color: var(--sc-text-secondary);">{{ $exam->subject?->name ?? 'General' }} &bull; {{ $exam->exam_questions_count }} Qs</div>
                    </td>
                    <td>{{ $exam->creator?->name }}</td>
                    <td class="sc-tabular-nums" style="font-size: 0.8125rem;">{{ $exam->start_at?->format('Y-m-d H:i') }} &ndash; {{ $exam->end_at?->format('Y-m-d H:i') }}</td>
                    <td class="sc-tabular-nums">{{ (int) round($exam->duration_seconds / 60) }} min</td>
                    <td class="sc-tabular-nums">{{ $row['attemptsUsed'] }} / {{ $exam->attempt_limit }}</td>
                    <td><x-sc.badge variant="{{ $badge[0] }}">{{ $badge[1] }}</x-sc.badge></td>
                    <td>
                        @if($row['activeAttempt'])
                            <x-sc.button href="{{ route('attempts.show', $row['activeAttempt']) }}" variant="primary" size="sm">Resume</x-sc.button>
                        @else
                            <x-sc.button href="{{ route('student.exams.instructions', $exam) }}" variant="{{ $elig->eligible ? 'primary' : 'secondary' }}" size="sm">Instructions</x-sc.button>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-sc.table>
    @endif
</div>

@if($releasedResults->isNotEmpty())
    <div class="mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h6 fw-semibold mb-0" style="color: var(--sc-navy);">Recent Released Results</h2>
            <a href="{{ route('student.results.index') }}" class="small text-decoration-none" style="color: var(--sc-primary);">View all results</a>
        </div>
        <x-sc.table :headers="['Examination', 'Attempt', 'Score', 'Percentage', 'Status', 'Action']">
            @foreach($releasedResults as $attempt)
                <tr>
                    <td class="fw-medium">{{ $attempt->exam?->title }}</td>
                    <td class="sc-tabular-nums">#{{ $attempt->attempt_number }}</td>
                    <td class="sc-tabular-nums">{{ number_format((float) $attempt->result?->total_score, 2) }} / {{ number_format((float) $attempt->result?->max_score, 2) }}</td>
                    <td class="sc-tabular-nums">{{ number_format((float) $attempt->result?->percentage, 1) }}%</td>
                    <td>
                        <x-sc.badge variant="{{ $attempt->result?->is_passed ? 'success' : 'danger' }}">
                            {{ $attempt->result?->is_passed ? 'Passed' : 'Not Passed' }}
                        </x-sc.badge>
                    </td>
                    <td><x-sc.button href="{{ route('student.results.show', $attempt) }}" variant="ghost" size="sm">View Detail</x-sc.button></td>
                </tr>
            @endforeach
        </x-sc.table>
    </div>
@endif

<div>
    <h2 class="h6 fw-semibold mb-3" style="color: var(--sc-navy);">Enrolled Classes</h2>
    @if($enrolledClasses->isEmpty())
        <x-sc.empty-state title="No enrolled classes yet" description="Your institution administrator will enroll you into your academic cohorts." />
    @else
        <x-sc.table :headers="['Class Name', 'Instructor', 'Status']">
            @foreach($enrolledClasses as $class)
                <tr>
                    <td class="fw-medium">{{ $class->name }}</td>
                    <td>{{ $class->teacher?->name ?? 'Unassigned' }}</td>
                    <td><x-sc.badge variant="success">{{ ucfirst($class->status) }}</x-sc.badge></td>
                </tr>
            @endforeach
        </x-sc.table>
    @endif
</div>
@endsection
