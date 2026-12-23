@extends('layouts.portal', ['portalRole' => 'student', 'activeNav' => $filter === 'upcoming' ? 'upcoming' : 'exams'])

@section('title', ($filter === 'upcoming' ? 'Upcoming Examinations' : 'My Examinations') . ' — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('student.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Student</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">{{ $filter === 'upcoming' ? 'Upcoming Exams' : 'My Examinations' }}</li>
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
        <h1 class="h4 fw-semibold mb-1" style="color: var(--sc-navy);">{{ $filter === 'upcoming' ? 'Upcoming Examinations' : 'My Examinations' }}</h1>
        <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">Availability windows and remaining attempts are strictly enforced by the server clock (UTC).</p>
    </div>
    <div class="d-flex gap-2">
        <x-sc.button href="{{ route('student.exams.index') }}" variant="{{ $filter === 'all' ? 'primary' : 'secondary' }}" size="sm">All Assigned</x-sc.button>
        <x-sc.button href="{{ route('student.exams.index', ['filter' => 'open']) }}" variant="{{ $filter === 'open' ? 'primary' : 'secondary' }}" size="sm">Open Now</x-sc.button>
        <x-sc.button href="{{ route('student.exams.index', ['filter' => 'upcoming']) }}" variant="{{ $filter === 'upcoming' ? 'primary' : 'secondary' }}" size="sm">Upcoming</x-sc.button>
    </div>
</div>

@if($items->isEmpty())
    <x-sc.empty-state icon="file-text" title="No examinations in this view" description="Assigned examinations will appear here once published by your instructors." />
@else
    <x-sc.table :headers="['Examination', 'Instructor', 'Availability (UTC)', 'Duration & Marks', 'Attempts Used', 'Status', 'Action']">
        @foreach($items as $row)
            @php
                $exam = $row['exam'];
                $elig = $row['eligibility'];
                $badge = match ($elig->windowState) {
                    'open' => ['success', $elig->canResumeInProgress ? 'In Progress' : 'Open Now'],
                    'upcoming' => ['info', 'Upcoming'],
                    'exhausted' => ['warning', 'Attempts Exhausted'],
                    default => ['neutral', 'Closed'],
                };
            @endphp
            <tr>
                <td>
                    <div class="fw-medium">{{ $exam->title }}</div>
                    <div style="font-size: 0.75rem; color: var(--sc-text-secondary);">{{ $exam->subject?->name ?? 'General' }}</div>
                </td>
                <td>{{ $exam->creator?->name }}</td>
                <td class="sc-tabular-nums" style="font-size: 0.8125rem;">
                    <div>{{ $exam->start_at?->format('Y-m-d H:i') }}</div>
                    <div style="color: var(--sc-text-secondary);">to {{ $exam->end_at?->format('Y-m-d H:i') }}</div>
                </td>
                <td class="sc-tabular-nums">
                    <div>{{ (int) round($exam->duration_seconds / 60) }} min &bull; {{ $exam->exam_questions_count }} Qs</div>
                    <div style="font-size: 0.75rem; color: var(--sc-text-secondary);">{{ number_format((float) $exam->total_marks, 2) }} marks</div>
                </td>
                <td class="sc-tabular-nums">{{ $row['attemptsUsed'] }} / {{ $exam->attempt_limit }}</td>
                <td><x-sc.badge variant="{{ $badge[0] }}">{{ $badge[1] }}</x-sc.badge></td>
                <td>
                    @if($row['activeAttempt'])
                        <x-sc.button href="{{ route('attempts.show', $row['activeAttempt']) }}" variant="primary" size="sm">Resume Exam</x-sc.button>
                    @else
                        <x-sc.button href="{{ route('student.exams.instructions', $exam) }}" variant="{{ $elig->eligible ? 'primary' : 'secondary' }}" size="sm">View Instructions</x-sc.button>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-sc.table>
@endif
@endsection
