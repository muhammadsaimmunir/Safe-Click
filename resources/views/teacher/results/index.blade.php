@extends('layouts.portal', ['portalRole' => 'teacher', 'activeNav' => 'results'])

@section('title', 'Results & Release — SafeClick')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('teacher.dashboard') }}" class="text-decoration-none" style="color: var(--sc-text-secondary);">Teacher</a></li>
    <li class="breadcrumb-item active" aria-current="page" style="color: var(--sc-text);">Results &amp; Release</li>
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
            {{ $selectedExam ? $selectedExam->title . ' — Results & Release' : 'Results & Release Management' }}
        </h1>
        <p class="mb-0" style="font-size: 0.875rem; color: var(--sc-text-secondary);">
            Verify grading completeness, recalculate scores after adjustments, preview outcomes, and release student results.
        </p>
    </div>
    @if($selectedExam)
        <div class="d-flex flex-wrap gap-2">
            <form method="POST" action="{{ route('teacher.exams.recalculate', $selectedExam) }}">
                @csrf
                <x-sc.button type="submit" variant="secondary">Recalculate Results</x-sc.button>
            </form>
            <x-sc.button href="{{ route('teacher.exams.results.preview', $selectedExam) }}" variant="secondary">Preview Before Release</x-sc.button>
            @if($stats['ready_to_release'] > 0)
                <button type="button" class="btn sc-btn sc-btn-primary" data-bs-toggle="modal" data-bs-target="#scReleaseExamModal">
                    Release Graded Results ({{ $stats['ready_to_release'] }})
                </button>
            @endif
        </div>
    @endif
</div>

@if($errors->any())
    <x-sc.alert variant="danger" class="mb-4">{{ $errors->first() }}</x-sc.alert>
@endif

<x-sc.card class="mb-4" padding="p-3">
    <form method="GET" action="{{ route('teacher.results.index') }}" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label for="resExam" class="sc-label">Examination</label>
            <select id="resExam" name="exam_id" class="form-select sc-input">
                @foreach($exams as $ex)
                    <option value="{{ $ex->id }}" @selected($selectedExam?->id === $ex->id)>{{ $ex->title }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-5">
            <label for="resSearch" class="sc-label">Student Search</label>
            <input id="resSearch" name="search" type="text" class="form-control sc-input" value="{{ $filters['search'] ?? '' }}" placeholder="Search student name or email...">
        </div>
        <div class="col-md-2">
            <x-sc.button type="submit" variant="secondary" class="w-100">Load Exam</x-sc.button>
        </div>
    </form>
</x-sc.card>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <x-sc.card>
            <div class="small text-secondary mb-1">Grading Status</div>
            <x-sc.badge variant="{{ $stats['pending_review'] > 0 ? 'warning' : 'success' }}">{{ $stats['grading_state'] }}</x-sc.badge>
        </x-sc.card>
    </div>
    <div class="col-md-3">
        <x-sc.card>
            <div class="small text-secondary mb-1">Average Graded Score</div>
            <div class="h4 fw-semibold mb-0 sc-tabular-nums">{{ number_format($stats['average_percent'], 1) }}%</div>
        </x-sc.card>
    </div>
    <div class="col-md-3">
        <x-sc.card>
            <div class="small text-secondary mb-1">Pending Written Review</div>
            <div class="h4 fw-semibold mb-0 sc-tabular-nums" style="color: #B45309;">{{ $stats['pending_review'] }}</div>
        </x-sc.card>
    </div>
    <div class="col-md-3">
        <x-sc.card>
            <div class="small text-secondary mb-1">Released to Students</div>
            <div class="h4 fw-semibold mb-0 sc-tabular-nums" style="color: var(--sc-primary);">{{ $stats['released'] }} / {{ $stats['total_finalized'] }}</div>
        </x-sc.card>
    </div>
</div>

@if($attempts->isEmpty())
    <x-sc.empty-state icon="bar-chart-3" title="No finalized attempts yet" description="Submitted student attempts for this examination will appear here for evaluation and release." />
@else
    <x-sc.table :headers="['Student', 'Attempt', 'Objective', 'Written', 'Total / Max', 'Percent & Outcome', 'Release Status', 'Action']">
        @foreach($attempts as $attempt)
            @php $res = $attempt->result; @endphp
            <tr>
                <td>
                    <div class="fw-medium">{{ $attempt->student?->name }}</div>
                    <div style="font-size: 0.75rem; color: var(--sc-text-secondary);">{{ $attempt->student?->email }}</div>
                </td>
                <td class="sc-tabular-nums">#{{ $attempt->attempt_number }}</td>
                <td class="sc-tabular-nums">{{ number_format((float) ($res?->objective_score ?? 0), 2) }}</td>
                <td class="sc-tabular-nums">
                    @if($res?->written_score === null)
                        <x-sc.badge variant="warning">Pending</x-sc.badge>
                    @else
                        {{ number_format((float) $res->written_score, 2) }}
                    @endif
                </td>
                <td class="sc-tabular-nums fw-semibold">
                    {{ number_format((float) ($res?->total_score ?? 0), 2) }} / {{ number_format((float) ($res?->max_score ?? 0), 2) }}
                </td>
                <td class="sc-tabular-nums">
                    @if($res?->is_passed === null)
                        <span class="text-secondary small">Awaiting Grading</span>
                    @else
                        <span class="me-1">{{ number_format((float) $res->percentage, 1) }}%</span>
                        <x-sc.badge variant="{{ $res->is_passed ? 'success' : 'danger' }}">{{ $res->is_passed ? 'Passed' : 'Not Passed' }}</x-sc.badge>
                    @endif
                </td>
                <td>
                    @if($res?->released_at !== null)
                        <x-sc.badge variant="success">Released</x-sc.badge>
                    @elseif($res?->graded_at !== null)
                        <x-sc.badge variant="info">Ready</x-sc.badge>
                    @else
                        <x-sc.badge variant="warning">Locked (Pending)</x-sc.badge>
                    @endif
                </td>
                <td>
                    @if($res?->graded_at !== null && $res?->released_at === null)
                        <form method="POST" action="{{ route('teacher.attempts.release', $attempt) }}">
                            @csrf
                            <x-sc.button type="submit" variant="secondary" size="sm">Release</x-sc.button>
                        </form>
                    @elseif($attempt->status->value === 'pending_review')
                        <x-sc.button href="{{ route('teacher.evaluation.index', ['exam_id' => $attempt->exam_id]) }}" variant="ghost" size="sm">Grade</x-sc.button>
                    @else
                        <x-sc.button href="{{ route('teacher.attempts.show', $attempt) }}" variant="ghost" size="sm">Inspect</x-sc.button>
                    @endif
                </td>
            </tr>
        @endforeach
        <x-slot:footer>
            {{ $attempts->links() }}
        </x-slot:footer>
    </x-sc.table>
@endif

@if($selectedExam && $stats['ready_to_release'] > 0)
    <x-sc.modal id="scReleaseExamModal" title="Confirm Result Release">
        <p class="small text-secondary mb-2">
            Releasing results will publish final scores and written feedback to <strong>{{ $stats['ready_to_release'] }}</strong> graded attempt(s) for <strong>{{ $selectedExam->title }}</strong>.
        </p>
        @if($stats['pending_review'] > 0)
            <x-sc.alert variant="warning" class="mb-0">
                {{ $stats['pending_review'] }} attempt(s) still awaiting written evaluation will remain hidden until grading finishes.
            </x-sc.alert>
        @endif
        <x-slot:footer>
            <button type="button" class="btn btn-sm sc-btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <form method="POST" action="{{ route('teacher.exams.release', $selectedExam) }}">
                @csrf
                <x-sc.button type="submit" variant="primary" size="sm">Confirm &amp; Release</x-sc.button>
            </form>
        </x-slot:footer>
    </x-sc.modal>
@endif
@endsection
